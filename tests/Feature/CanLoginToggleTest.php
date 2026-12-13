<?php

namespace Tests\Feature;

use App\Models\Inspection;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleRelation;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanLoginToggleTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    /** A Surveyor plus an inspection to open on a role-gated route. */
    private function surveyorWithInspection(string $email): array
    {
        $user = $this->userWithRole('Surveyor', $email);
        $work = Work::factory()->create(['assignee_surveyor' => $user->id, 'status' => 'Surveying']);
        $inspection = Inspection::create([
            'work_id' => $work->id,
            'created_by' => $user->id,
            'bank_branch' => 'SBI',
            'phone_no' => '9876543210',
            'representative' => 'Rep',
            'applicant_name' => 'Applicant',
            'address' => 'Addr',
            'property_type' => 'Flat',
            'nature_property' => 'Residential',
            'lift_available' => 'No',
            'garage_available' => 'No',
            'occupied_by' => 'Owner',
            'flooring_type' => 'Tiles',
            'wiring_type' => 'Concealed',
            'plot_demarcated' => 'Yes',
        ]);
        return [$user, $inspection];
    }

    private function setCanLogin(User $user, bool $canLogin)
    {
        UserRoleRelation::where('user_id', $user->id)->update(['can_login' => $canLogin]);
    }

    public function test_user_with_can_login_false_is_blocked_from_role_routes()
    {
        [$user, $inspection] = $this->surveyorWithInspection('cl1@example.com');
        $this->setCanLogin($user, false);

        $this->actingAs($user)
            ->get(route('inspections.show', $inspection->id))
            ->assertForbidden();
    }

    public function test_default_user_can_login_and_reaches_the_route()
    {
        [$user, $inspection] = $this->surveyorWithInspection('cl2@example.com');
        // can_login defaults to true on the pivot — untouched.

        $this->actingAs($user)
            ->get(route('inspections.show', $inspection->id))
            ->assertOk();
    }

    public function test_flipping_can_login_back_to_true_restores_access()
    {
        [$user, $inspection] = $this->surveyorWithInspection('cl3@example.com');
        $this->setCanLogin($user, false);
        $this->setCanLogin($user, true);

        $this->actingAs($user)
            ->get(route('inspections.show', $inspection->id))
            ->assertOk();
    }

    public function test_multi_role_user_blocked_when_no_role_allows_login()
    {
        [$user, $inspection] = $this->surveyorWithInspection('cl4@example.com');
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Checker'])->id);
        $this->setCanLogin($user, false);

        // Two roles, none of which allows login — the block must hold.
        $this->actingAs($user)
            ->get(route('inspections.show', $inspection->id))
            ->assertForbidden();
    }
}
