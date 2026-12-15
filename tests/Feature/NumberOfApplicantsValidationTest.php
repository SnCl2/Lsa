<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NumberOfApplicantsValidationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    private function basePayload(string $numberOfApplicants): array
    {
        return [
            'name_of_applicant' => 'Alice Applicant',
            'number_of_applicants' => $numberOfApplicants,
        ];
    }

    public function test_create_rejects_a_non_numeric_applicant_count()
    {
        $admin = $this->userWithRole('Super Admin', 'naa1@example.com');
        $this->assertSame(0, Work::count());

        $this->actingAs($admin)->post(route('works.store'), $this->basePayload('three'));

        $this->assertStringContainsString(
            'number of applicants',
            session('errors')->first('error')
        );
        $this->assertSame(0, Work::count());
    }

    public function test_create_rejects_a_negative_number()
    {
        $admin = $this->userWithRole('Super Admin', 'naa2@example.com');

        $this->actingAs($admin)->post(route('works.store'), $this->basePayload('-1'));

        $this->assertStringContainsString(
            'number of applicants',
            session('errors')->first('error')
        );
        $this->assertSame(0, Work::count());
    }

    public function test_create_accepts_zero_contact_number()
    {
        $admin = $this->userWithRole('Super Admin', 'naa2z@example.com');

        $this->actingAs($admin)->post(route('works.store'), $this->basePayload('0'));

        $work = Work::where('name_of_applicant', 'Alice Applicant')->first();
        $this->assertNotNull($work);
        $this->assertSame(0.0, (float) $work->number_of_applicants);
    }

    public function test_create_accepts_a_valid_count()
    {
        $admin = $this->userWithRole('Super Admin', 'naa3@example.com');

        $this->actingAs($admin)->post(route('works.store'), $this->basePayload('2'));

        $work = Work::where('name_of_applicant', 'Alice Applicant')->first();
        $this->assertNotNull($work);
        $this->assertSame(2.0, (float) $work->number_of_applicants);
    }

    public function test_edit_rejects_an_empty_applicant_count()
    {
        $admin = $this->userWithRole('Super Admin', 'naa4@example.com');
        $work = Work::factory()->create(['number_of_applicants' => 1]);

        $payload = $this->basePayload('');
        $payload['name_of_applicant'] = $work->name_of_applicant;

        $this->actingAs($admin)->put(route('works.update', $work->id), $payload);

        $this->assertStringContainsString(
            'number of applicants',
            session('errors')->first('error')
        );
        // The rejected edit must not have cleared the stored value.
        $this->assertSame(1.0, (float) $work->fresh()->number_of_applicants);
    }

    public function test_edit_accepts_a_valid_count()
    {
        $admin = $this->userWithRole('Super Admin', 'naa5@example.com');
        $work = Work::factory()->create(['number_of_applicants' => 1]);

        $payload = $this->basePayload('3');
        $payload['name_of_applicant'] = $work->name_of_applicant;

        $this->actingAs($admin)->put(route('works.update', $work->id), $payload);

        $this->assertSame(3.0, (float) $work->fresh()->number_of_applicants);
    }

    public function test_edit_accepts_zero_contact_number_when_changing_reporter()
    {
        $admin = $this->userWithRole('Super Admin', 'naa6@example.com');
        $reporter = $this->userWithRole('Reporter', 'rep6@example.com');
        $work = Work::factory()->create(['number_of_applicants' => 0]);

        $payload = $this->basePayload('0');
        $payload['name_of_applicant'] = $work->name_of_applicant;
        $payload['assignee_reporter'] = $reporter->id;

        $response = $this->actingAs($admin)->put(route('works.update', $work->id), $payload);

        $response->assertSessionHasNoErrors();
        $fresh = $work->fresh();
        $this->assertSame(0.0, (float) $fresh->number_of_applicants);
        $this->assertSame($reporter->id, $fresh->assignee_reporter);
    }
}
