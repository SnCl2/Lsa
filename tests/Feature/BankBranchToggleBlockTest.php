<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Issue 12: the four toggle endpoints used two different Bank-Branch blocks
 * (has-role vs sole-role). They now share one rule: anyone who HAS the
 * Bank Branch role is blocked, even when they also hold an admin role.
 */
class BankBranchToggleBlockTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRoles(array $roles, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        foreach ($roles as $role) {
            $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        }
        return $user;
    }

    /** Bank Branch only (or Bank Branch + other) must get 403 on every toggle. */
    public function test_bank_branch_plus_admin_is_blocked_from_every_toggle()
    {
        $user = $this->userWithRoles(['Bank Branch', 'Super Admin'], 'bb1@example.com');
        $work = Work::factory()->create(['result' => null, 'is_hold' => false]);

        $this->actingAs($user)->postJson(route('works.toggleResult', $work->id), [
            'result' => 'Positive',
        ])->assertStatus(403);

        $this->actingAs($user)->postJson(route('works.toggleHold', $work->id), [
            'is_hold' => true,
        ])->assertStatus(403);

        $this->actingAs($user)->postJson(route('works.togglePrinted', $work->id), [
            'is_printed' => true,
        ])->assertStatus(403);

        $this->actingAs($user)->postJson(route('works.toggleVdn', $work->id), [
            'is_vdn' => true,
        ])->assertStatus(403);

        // Nothing was written by the blocked calls.
        $this->assertSame(null, $work->fresh()->result);
        $this->assertFalse((bool) $work->fresh()->is_hold);
        $this->assertFalse((bool) $work->fresh()->is_printed);
        $this->assertFalse((bool) $work->fresh()->is_vdn);
    }

    /** Sole-role Bank Branch (the old toggleResult/toggleHold case) stays blocked. */
    public function test_sole_bank_branch_user_is_blocked_from_every_toggle()
    {
        $user = $this->userWithRoles(['Bank Branch'], 'bb2@example.com');
        $work = Work::factory()->create();

        $this->actingAs($user)->postJson(route('works.toggleResult', $work->id), [
            'result' => 'Positive',
        ])->assertStatus(403);
        $this->actingAs($user)->postJson(route('works.toggleHold', $work->id), [
            'is_hold' => true,
        ])->assertStatus(403);
        $this->actingAs($user)->postJson(route('works.togglePrinted', $work->id), [
            'is_printed' => true,
        ])->assertStatus(403);
        $this->actingAs($user)->postJson(route('works.toggleVdn', $work->id), [
            'is_vdn' => true,
        ])->assertStatus(403);
    }

    /** A non-Bank-Branch role keeps full toggle access (no over-block). */
    public function test_in_charge_user_can_use_all_toggles()
    {
        $user = $this->userWithRoles(['In-Charge'], 'bb3@example.com');
        $work = Work::factory()->create(['result' => null, 'is_hold' => false]);

        $this->actingAs($user)->postJson(route('works.toggleResult', $work->id), [
            'result' => 'Positive',
        ])->assertStatus(200);

        $this->actingAs($user)->postJson(route('works.toggleHold', $work->id), [
            'is_hold' => true,
        ])->assertStatus(200);

        $this->actingAs($user)->postJson(route('works.togglePrinted', $work->id), [
            'is_printed' => true,
        ])->assertStatus(200);

        $this->actingAs($user)->postJson(route('works.toggleVdn', $work->id), [
            'is_vdn' => true,
        ])->assertStatus(200);

        $fresh = $work->fresh();
        $this->assertSame('Positive', $fresh->result);
        $this->assertTrue((bool) $fresh->is_hold);
        $this->assertTrue((bool) $fresh->is_printed);
        $this->assertTrue((bool) $fresh->is_vdn);
    }

    /** Super Admin alone (no Bank Branch role) is unaffected by the new rule. */
    public function test_super_admin_without_bank_branch_role_can_toggle()
    {
        $user = $this->userWithRoles(['Super Admin'], 'bb4@example.com');
        $work = Work::factory()->create();

        $this->actingAs($user)->postJson(route('works.toggleResult', $work->id), [
            'result' => 'Negative',
        ])->assertStatus(200);

        $this->actingAs($user)->postJson(route('works.toggleHold', $work->id), [
            'is_hold' => true,
        ])->assertStatus(200);
    }
}
