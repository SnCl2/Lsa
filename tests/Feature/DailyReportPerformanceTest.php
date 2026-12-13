<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Issue 13: the daily-report averages and the Work CSV exports used to load
 * whole row collections (and ran a query per active staff user). They now
 * select only the columns they need and stream the exports. These tests pin
 * the outputs so the rewrites stay value-for-value identical.
 *
 * Note: reporting/checking_duration_minutes are computed accessors (Work.php),
 * so "average in SQL" was not a literal option — the fix keeps the accessor
 * math but narrows the selected columns and collapses the N+1 loop.
 */
class DailyReportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);
        return $user;
    }

    /**
     * A reporter's per-user average reporting time, and a checker's per-user
     * average checking time, are still computed after the N+1 loop was
     * replaced by two grouped queries.
     */
    public function test_daily_report_per_user_averages_unchanged()
    {
        $admin = $this->admin('perf-avg@example.com');
        $reporter = $this->admin('perf-reporter@example.com');
        $checker = $this->admin('perf-checker@example.com');

        $now = Carbon::now();

        // Reporter: two works, 10 and 20 minutes -> avg 15.
        Work::factory()->create([
            'assignee_reporter' => $reporter->id,
            'reporting_started_at' => $now->copy()->subMinutes(10),
            'reporting_ended_at' => $now,
        ]);
        Work::factory()->create([
            'assignee_reporter' => $reporter->id,
            'reporting_started_at' => $now->copy()->subMinutes(20),
            'reporting_ended_at' => $now,
        ]);

        // Checker: two works, 10 and 30 minutes -> avg 20.
        Work::factory()->create([
            'assignee_checker' => $checker->id,
            'checking_started_at' => $now->copy()->subMinutes(10),
            'checking_ended_at' => $now,
        ]);
        Work::factory()->create([
            'assignee_checker' => $checker->id,
            'checking_started_at' => $now->copy()->subMinutes(30),
            'checking_ended_at' => $now,
        ]);

        $response = $this->actingAs($admin)->get(
            route('works.daily-report', ['date' => $now->toDateString()])
        );

        $response->assertStatus(200);
        $activity = $response->viewData('userActivity');

        $this->assertSame(15.0, $activity[$reporter->id]['avg_reporting_time']);
        $this->assertSame(20.0, $activity[$checker->id]['avg_checking_time']);

        // The top-level averages (now selecting only the timestamp columns)
        // are still present and numeric.
        $this->assertIsNumeric($response->viewData('avgReporting'));
        $this->assertIsNumeric($response->viewData('avgChecking'));
    }

    /** A CSV export still streams with its header after the get() -> cursor() change. */
    public function test_work_export_streams_a_csv()
    {
        $admin = $this->admin('perf-export@example.com');
        $work = Work::factory()->create(['name_of_applicant' => 'Perf Export Customer']);

        $response = $this->actingAs($admin)->get(route('works.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('SL. NO.', $content);
        $this->assertStringContainsString('Perf Export Customer', $content);
    }

    /** The two incomplete-work exports still stream a CSV after the cursor change. */
    public function test_incomplete_exports_stream_a_csv()
    {
        $admin = $this->admin('perf-incomplete@example.com');
        Work::factory()->create(['status' => 'New File']);

        $this->actingAs($admin)
            ->get(route('works.incomplete.export'))
            ->assertStatus(200);
        $this->assertStringContainsString(
            'SL. NO.',
            $this->actingAs($admin)->get(route('works.incomplete.export'))->streamedContent()
        );

        $this->actingAs($admin)
            ->get(route('works.user-incomplete.export'))
            ->assertStatus(200);
        $this->assertStringContainsString(
            'SL. NO.',
            $this->actingAs($admin)->get(route('works.user-incomplete.export'))->streamedContent()
        );
    }
}
