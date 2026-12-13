<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Issue 15: stopImpersonating logged the session back in as the user stored in
 * "impersonating_from" without re-checking that user still holds an admin role.
 * A demoted admin (or a forged key) could regain admin access. These tests pin
 * the normal stop path and the new re-check.
 */
class ImpersonationStopTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    /** A normal stop returns to the admin account and drops the session keys. */
    public function test_stopping_returns_to_admin_and_clears_keys()
    {
        $admin = $this->userWithRole('Super Admin', 'stop-admin@example.com');
        $target = $this->userWithRole('Reporter', 'stop-target@example.com');

        // Simulate the impersonate() state machine: session keys set, logged in
        // as the target.
        session()->put('impersonating_from', $admin->id);
        session()->put('impersonating_as', $target->id);
        $this->actingAs($target);

        $response = $this->post(route('impersonate.stop'));

        // Returned to the admin's index, not the login page.
        $response->assertRedirect(route('users.index'));
        $this->assertSame(null, session('impersonating_from'));
        $this->assertSame(null, session('impersonating_as'));
        $this->assertTrue(Auth::check());
        $this->assertTrue(auth()->id() === $admin->id);
    }

    /** A demoted admin (no longer holding an admin role) must be signed out,
         not given admin access back. */
    public function test_demoted_admin_is_signed_out_not_promoted()
    {
        $admin = $this->userWithRole('Super Admin', 'stop-demotion@example.com');
        $target = $this->userWithRole('Reporter', 'stop-demotion-target@example.com');

        session()->put('impersonating_from', $admin->id);
        session()->put('impersonating_as', $target->id);

        // The admin's role was removed while they were impersonating.
        $admin->roles()->detach();

        $this->actingAs($target);

        $response = $this->post(route('impersonate.stop'));

        // Signed out to the login page, and no admin is logged in.
        $response->assertRedirect(route('login'));
        $this->assertFalse(Auth::check());
        $this->assertSame(null, session('impersonating_from'));
        $this->assertSame(null, session('impersonating_as'));
    }

    /** No active impersonation: the keys are empty, so it bails early. */
    public function test_no_active_impersonation_bails()
    {
        $target = $this->userWithRole('Reporter', 'stop-none@example.com');

        $response = $this->actingAs($target)->post(route('impersonate.stop'));

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertSame($target->id, auth()->id());
    }
}
