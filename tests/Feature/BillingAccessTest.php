<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Issue 16: markBillingDone / updateBilling are gated to Super Admin, KKDA
 * Admin and Accountant (the route group AND a repeated check in the
 * controller), but nothing tested that a non-billing role is actually blocked.
 * These tests pin the block and confirm a billing role can succeed.
 */
class BillingAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);
        return $user;
    }

    /** markBillingDone: a non-billing role is blocked (403) and nothing is written. */
    public function test_non_billing_role_cannot_mark_billing_done()
    {
        $reporter = $this->userWithRole('Reporter', 'bill-reporter@example.com');
        $work = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => false,
            'billing_done_by' => null,
        ]);

        $response = $this->actingAs($reporter)->postJson(
            route('works.markBillingDone', $work->id),
            ['payment_status' => 'Paid']
        );

        $response->assertStatus(403);
        // The blocked call must not have flipped any billing field.
        $this->assertFalse((bool) $work->fresh()->is_billing_done);
        $this->assertNull($work->fresh()->billing_done_by);
    }

    /** markBillingDone: an Accountant (a billing role) succeeds. */
    public function test_accountant_can_mark_billing_done()
    {
        $accountant = $this->userWithRole('Accountant', 'bill-accountant@example.com');
        $work = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => false,
            'billing_done_by' => null,
        ]);

        $response = $this->actingAs($accountant)->postJson(
            route('works.markBillingDone', $work->id),
            ['payment_status' => 'Paid']
        );

        $response->assertStatus(200)->assertJson(['success' => true]);
        $fresh = $work->fresh();
        $this->assertTrue((bool) $fresh->is_billing_done);
        $this->assertSame($accountant->id, $fresh->billing_done_by);
        $this->assertSame('Paid', $fresh->payment_status);
    }

    /** updateBilling: a non-billing role is blocked even when the work is already billed. */
    public function test_non_billing_role_cannot_update_billing()
    {
        $inCharge = $this->userWithRole('In-Charge', 'bill-incharge@example.com');
        $accountant = $this->userWithRole('Accountant', 'bill-upd-accountant@example.com');
        $work = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => false,
            'billing_done_by' => null,
        ]);

        // A billing role marks it done first, so updateBilling's own guard is
        // satisfiable.
        $this->actingAs($accountant)
            ->postJson(route('works.markBillingDone', $work->id), ['payment_status' => 'Payment Due'])
            ->assertStatus(200);

        $response = $this->actingAs($inCharge)->patchJson(
            route('works.updateBilling', $work->id),
            ['invoice_amount' => 100]
        );

        $response->assertStatus(403);
        // Nothing was written by the blocked update.
        $this->assertNull($work->fresh()->invoice_amount);
    }

    /** updateBilling: an Accountant can update a work that is already billed. */
    public function test_accountant_can_update_billing()
    {
        $accountant = $this->userWithRole('Accountant', 'bill-upd-accountant2@example.com');
        $work = Work::factory()->create([
            'result' => 'Positive',
            'is_billing_done' => false,
            'billing_done_by' => null,
        ]);

        $this->actingAs($accountant)
            ->postJson(route('works.markBillingDone', $work->id), ['payment_status' => 'Payment Due'])
            ->assertStatus(200);

        $response = $this->actingAs($accountant)->patchJson(
            route('works.updateBilling', $work->id),
            ['invoice_amount' => 250.5, 'invoice_number' => 'INV-1']
        );

        $response->assertStatus(200);
        $fresh = $work->fresh();
        $this->assertSame(250.5, (float) $fresh->invoice_amount);
        $this->assertSame('INV-1', $fresh->invoice_number);
    }
}
