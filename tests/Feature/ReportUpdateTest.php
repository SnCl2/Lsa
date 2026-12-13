<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    public function test_model_can_fill_the_real_data_column()
    {
        $work = Work::factory()->create();
        $json = json_encode(['key' => 'value']);

        $report = Report::create(['work_id' => $work->id, 'data' => $json]);

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'data' => $json,
        ]);
    }

    public function test_lnb_update_edits_the_existing_row_and_creates_no_duplicate()
    {
        $reporter = $this->userWithRole('Reporter', 'rep-b1@example.com');
        $work = Work::factory()->create();

        $report = Report::create([
            'work_id' => $work->id,
            'data' => json_encode(['old' => 'payload']),
        ]);

        $newData = json_encode(['new' => 'payload']);

        $this->actingAs($reporter)
            ->put(route('report_lnb.update', $report->id), [
                'work_id' => $work->id,
                'report_data' => $newData,
            ]);

        // The row the user opened is the one that was edited.
        $this->assertSame($newData, $report->fresh()->data);
        // No second report for this work may have been inserted.
        $this->assertSame(1, Report::where('work_id', $work->id)->count());
    }

    public function test_lnb_update_on_a_missing_report_creates_no_orphan_row()
    {
        $reporter = $this->userWithRole('Reporter', 'rep-b2@example.com');
        $work = Work::factory()->create();

        // The controller's catch-all swallows the findOrFail miss and redirects
        // with a generic error (pre-existing behaviour). The on-scope fact: no
        // stray report row is created for a missing id.
        $this->actingAs($reporter)
            ->put(route('report_lnb.update', 999999), [
                'work_id' => $work->id,
                'report_data' => json_encode(['x' => 'y']),
            ]);

        $this->assertSame(0, Report::where('work_id', $work->id)->count());
    }
}
