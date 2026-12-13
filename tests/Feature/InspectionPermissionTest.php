<?php

namespace Tests\Feature;

use App\Models\Inspection;
use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    private function validInspectionPayload(): array
    {
        return [
            'bank_branch' => 'SBI Main Branch',
            'phone_no' => '9876543210',
            'representative' => 'Ravi',
            'applicant_name' => 'Ramesh Kumar',
            'address' => '42 Lake Road',
            'property_type' => 'Flat',
            'nature_property' => 'Residential',
            'lift_available' => 'Yes',
            'garage_available' => 'No',
            'occupied_by' => 'Owner',
            'flooring_type' => 'Tiles',
            'wiring_type' => 'Concealed',
            'plot_demarcated' => 'Yes',
        ];
    }

    public function test_assigned_surveyor_can_create_inspection_and_work_moves_to_reporting()
    {
        $surveyor = $this->userWithRole('Surveyor', 'surv-a1@example.com');
        $work = Work::factory()->create([
            'status' => 'Surveying',
            'assignee_surveyor' => $surveyor->id,
        ]);

        $this->actingAs($surveyor)
            ->post(route('inspections.store', $work->id), $this->validInspectionPayload())
            ->assertRedirect(route('inspections.show', Inspection::first()->id));

        $this->assertDatabaseHas('inspections', ['work_id' => $work->id]);
        $this->assertSame('Reporting', $work->fresh()->status);
    }

    public function test_unassigned_surveyor_cannot_create_inspection()
    {
        $surveyor = $this->userWithRole('Surveyor', 'surv-a2@example.com');
        $work = Work::factory()->create(['status' => 'Surveying']);

        $this->actingAs($surveyor)
            ->post(route('inspections.store', $work->id), $this->validInspectionPayload());

        $this->assertDatabaseCount('inspections', 0);
        // Status must not have been touched by the blocked request
        $this->assertSame('Surveying', $work->fresh()->status);
    }

    public function test_status_never_moves_backwards()
    {
        $reporter = $this->userWithRole('Reporter', 'rep-a3@example.com');
        $work = Work::factory()->create([
            'status' => 'Checking',
            'assignee_reporter' => $reporter->id,
        ]);

        $this->actingAs($reporter)
            ->post(route('inspections.store', $work->id), $this->validInspectionPayload())
            ->assertRedirect();

        $this->assertSame('Checking', $work->fresh()->status);
    }

    public function test_super_admin_can_create_inspection()
    {
        $admin = $this->userWithRole('Super Admin', 'admin-a4@example.com');
        $work = Work::factory()->create(['status' => 'Surveying']);

        $this->actingAs($admin)
            ->post(route('inspections.store', $work->id), $this->validInspectionPayload())
            ->assertRedirect();

        $this->assertDatabaseCount('inspections', 1);
    }

    public function test_assigned_checker_can_update_inspection()
    {
        $checker = $this->userWithRole('Checker', 'chk-a5@example.com');
        $work = Work::factory()->create(['assignee_checker' => $checker->id]);
        $inspection = Inspection::create(array_merge(
            $this->validInspectionPayload(),
            ['work_id' => $work->id, 'created_by' => $checker->id]
        ));

        $payload = $this->validInspectionPayload();
        $payload['representative'] = 'Updated Rep';

        $this->actingAs($checker)
            ->put(route('inspections.update', $inspection->id), $payload)
            ->assertRedirect(route('inspections.show', $inspection->id));

        $this->assertSame('Updated Rep', $inspection->fresh()->representative);
    }

    public function test_unassigned_checker_cannot_update_inspection()
    {
        $checker = $this->userWithRole('Checker', 'chk-a6@example.com');
        $work = Work::factory()->create();
        $inspection = Inspection::create(array_merge(
            $this->validInspectionPayload(),
            ['work_id' => $work->id, 'created_by' => $checker->id]
        ));

        $payload = $this->validInspectionPayload();
        $payload['representative'] = 'Hacked Rep';

        $this->actingAs($checker)
            ->put(route('inspections.update', $inspection->id), $payload);

        $this->assertSame('Ravi', $inspection->fresh()->representative);
    }
}
