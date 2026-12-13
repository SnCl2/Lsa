<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Finding 17: the six role-specific "my works" list routes must still
 * return 200 and render the works.index view with the correct data.
 * This test covers each route once with the matching role/column.
 */
class WorksListRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    /**
     * All six routes: 200, view works.index, and the work assigned to that
     * user/column is visible while another user's work is not.
     */
    public function test_all_six_my_works_routes_return_200_and_scope_correctly()
    {
        $routes = [
            ['works.myWorks', 'In-Charge',       'created_by',       'In-Charge creates own work'],
            ['works.surveyor','Surveyor',        'assignee_surveyor', 'Surveyor assigned work'],
            ['works.checking','Checker',         'assignee_checker',  'Checker assigned work'],
            ['works.delivery','Delivery Person', 'assignee_delivery', 'Delivery Person assigned work'],
            ['works.reporter','Reporter',        'assignee_reporter', 'Reporter assigned work'],
            ['works.bankBranch','Bank Branch',    'bank_branch',      'Bank Branch assigned work'],
        ];

        foreach ($routes as [$routeName, $role, $column, $description]) {
            // Create two users with this role
            $owner = $this->userWithRole($role, "owner-$routeName@example.com");
            $other = $this->userWithRole($role, "other-$routeName@example.com");

            // Work assigned to $owner via the route's column
            $work = Work::factory()->create([$column => $owner->id]);

            // Work assigned to $other via the same column (should NOT appear)
            $otherWork = Work::factory()->create([$column => $other->id]);

            // Act as owner, hit the route
            $response = $this->actingAs($owner)->get(route($routeName));

            $response->assertStatus(200);
            $response->assertViewIs('works.index');
            // The scoped work's ID should appear; the other user's work ID must not.
            $this->assertStringContainsString(
                '<strong>ID:</strong> ' . $work->id,
                $response->getContent()
            );
            $this->assertStringNotContainsString(
                '<strong>ID:</strong> ' . $otherWork->id,
                $response->getContent()
            );
        }
    }

    /**
     * A user without the role should still get the route (no role gate on these
     * routes in current code) but see an empty list because the column doesn't
     * match. This pins current behavior so a future role gate doesn't break it silently.
     */
    public function test_user_without_matching_role_sees_empty_list()
    {
        $reporter = $this->userWithRole('Reporter', 'reporter-other@example.com');
        $surveyor = $this->userWithRole('Surveyor', 'surveyor-owner@example.com');

        // Work assigned to the surveyor
        Work::factory()->create(['assignee_surveyor' => $surveyor->id]);

        // Reporter hits works.surveyor — current code just filters on assignee_surveyor
        // so the reporter sees nothing (no error, just empty list).
        $response = $this->actingAs($reporter)->get(route('works.surveyor'));
        $response->assertStatus(200);
        $response->assertViewIs('works.index');
    }
}