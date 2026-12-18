<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomIdGenerationTest extends TestCase
{
    use RefreshDatabase;

    /** Create N works for one valuer with sequential custom_ids (month-prefixed). */
    private function seedWorks(string $valuer, int $count): void
    {
        $prefix = strtoupper(now()->format('M'));
        for ($i = 1; $i <= $count; $i++) {
            Work::factory()->create([
                'valuer' => $valuer,
                'custom_id' => $prefix . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function test_next_id_continues_past_20_works()
    {
        // 22 works: the old 20-row window missed #21/#22 and regenerated DEC-01.
        $this->seedWorks('a', 22);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-23',
            Work::generateNextCustomId('a')
        );
    }

    public function test_next_id_is_unique_per_valuer()
    {
        $this->seedWorks('a', 3);
        $this->seedWorks('b', 1);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-04',
            Work::generateNextCustomId('a')
        );
        $this->assertSame(
            strtoupper(now()->format('M')) . '-02',
            Work::generateNextCustomId('b')
        );
    }

    public function test_new_work_gets_generated_custom_id_on_create()
    {
        $this->seedWorks('a', 2);

        $work = Work::factory()->create(['valuer' => 'a']);

        $this->assertSame(
            strtoupper(now()->format('M')) . '-03',
            $work->custom_id
        );
    }

    public function test_duplicate_custom_id_per_valuer_is_rejected_by_constraint()
    {
        $this->seedWorks('a', 1);

        $prefix = strtoupper(now()->format('M'));
        $this->expectException(\Illuminate\Database\QueryException::class);
        // Same valuer + same custom_id must now fail at the DB level.
        Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-01']);
    }

    public function test_same_custom_id_is_allowed_across_valuers()
    {
        $prefix = strtoupper(now()->format('M'));
        Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-01']);

        // The constraint is composite: valuer b may reuse the number.
        $work = Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-01']);

        $this->assertSame($prefix . '-01', $work->custom_id);
    }

    public function test_sequence_continues_across_months_and_resets_in_new_financial_year()
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 12, 0, 0));
        Work::factory()->create(['valuer' => 'b', 'custom_id' => 'NOV-238']);

        Carbon::setTestNow(Carbon::create(2026, 12, 1, 12, 0, 0));
        $decWork = Work::factory()->create(['valuer' => 'b']);
        $this->assertSame('DEC-239', $decWork->custom_id);

        Carbon::setTestNow(Carbon::create(2027, 1, 5, 12, 0, 0));
        $janWork = Work::factory()->create(['valuer' => 'b']);
        $this->assertSame('JAN-240', $janWork->custom_id);

        // New financial year starts April 1 -> sequence resets to APR-01
        Carbon::setTestNow(Carbon::create(2027, 4, 1, 10, 0, 0));
        $aprWork = Work::factory()->create(['valuer' => 'b']);
        $this->assertSame('APR-01', $aprWork->custom_id);

        Carbon::setTestNow();
    }

    public function test_non_numeric_suffixes_do_not_break_sequence()
    {
        $prefix = strtoupper(now()->format('M'));
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-14.1']);
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-185A']);
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-10']);

        $this->assertSame($prefix . '-11', Work::generateNextCustomId('b'));
    }

    public function test_model_update_changing_valuer_assigns_next_custom_id_of_target_valuer()
    {
        $prefix = strtoupper(now()->format('M'));
        Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-2078']);
        $work = Work::factory()->create(['valuer' => 'a']); // gets 2079
        $this->assertSame($prefix . '-2079', $work->custom_id);

        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-238']);

        $work->update(['valuer' => 'b']);

        $this->assertSame('b', $work->fresh()->valuer);
        $this->assertSame($prefix . '-239', $work->fresh()->custom_id);
    }

    public function test_http_update_changing_valuer_regenerates_custom_id_even_if_old_custom_id_submitted()
    {
        $prefix = strtoupper(now()->format('M'));
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);

        // Target valuer 'b' already owns -01 and -02; work on 'a' also owns -01
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-01']);
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-02']);
        $work = Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-01']);

        $response = $this->actingAs($admin)->put(route('works.update', $work->id), [
            'name_of_applicant' => $work->name_of_applicant,
            'number_of_applicants' => '1',
            'valuer' => 'b',
            'custom_id' => $prefix . '-01', // stale custom_id that already exists on 'b'
        ]);

        $response->assertRedirect(route('works.myWorks'));
        $response->assertSessionHasNoErrors();
        $this->assertSame('b', $work->fresh()->valuer);
        $this->assertSame($prefix . '-03', $work->fresh()->custom_id);
    }

    public function test_http_update_without_valuer_change_preserves_custom_id()
    {
        $prefix = strtoupper(now()->format('M'));
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);

        $work = Work::factory()->create(['valuer' => 'a', 'custom_id' => $prefix . '-10']);

        $response = $this->actingAs($admin)->put(route('works.update', $work->id), [
            'name_of_applicant' => 'Updated Applicant',
            'number_of_applicants' => '2',
            'valuer' => 'a',
            'custom_id' => $prefix . '-999',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame($prefix . '-10', $work->fresh()->custom_id);
    }

    public function test_next_custom_id_endpoint_returns_available_id_for_authorized_user_only()
    {
        $prefix = strtoupper(now()->format('M'));
        Work::factory()->create(['valuer' => 'b', 'custom_id' => $prefix . '-253']);

        $inCharge = User::factory()->create();
        $inCharge->roles()->attach(Role::firstOrCreate(['name' => 'In-Charge'])->id);

        $this->actingAs($inCharge)
            ->getJson(route('works.nextCustomId', ['valuer' => 'b']))
            ->assertOk()
            ->assertJson(['custom_id' => $prefix . '-254']);

        $bankUser = User::factory()->create();
        $bankUser->roles()->attach(Role::firstOrCreate(['name' => 'Bank Branch'])->id);

        $this->actingAs($bankUser)
            ->getJson(route('works.nextCustomId', ['valuer' => 'b']))
            ->assertStatus(403);
    }
}
