<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPendingDeliverablesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);
        return $user;
    }

    public function test_pending_deliverables_counts_outstanding_deliverables()
    {
        $admin = $this->admin('admin-d1@example.com');

        // Outstanding: delivery still due, even though printed.
        Work::factory()->create(['delivery_status' => 'Delivery Due', 'is_printed' => true]);
        // Outstanding: delivery done, but the report has not been printed.
        Work::factory()->create(['delivery_status' => 'Delivery Done', 'is_printed' => false]);
        // Not outstanding: delivered and printed — must NOT be counted.
        Work::factory()->create(['delivery_status' => 'Delivery Done', 'is_printed' => true]);

        $this->actingAs($admin)
            ->get(route('works.dashboard'))
            ->assertOk()
            ->assertViewHas('pendingDeliverables', 2);
    }

    public function test_pending_deliverables_ignores_the_dead_pending_literal()
    {
        $admin = $this->admin('admin-d2@example.com');

        // A work that is fully delivered + printed contributes nothing.
        Work::factory()->create(['delivery_status' => 'Delivery Done', 'is_printed' => true]);

        $this->actingAs($admin)
            ->get(route('works.dashboard'))
            ->assertOk()
            ->assertViewHas('pendingDeliverables', 0);
    }
}
