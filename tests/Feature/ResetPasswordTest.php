<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['name' => 'Super Admin'])->id);
        return $user;
    }

    public function test_admin_can_reset_user_password()
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('users.reset-password', $target->id), [
                'new_password' => 'SecretPass123',
                'confirm_password' => 'SecretPass123',
            ])
            ->assertRedirect(route('users.edit', $target->id));

        $this->assertTrue(Hash::check('SecretPass123', $target->fresh()->password));
    }

    public function test_plain_password_is_never_written_to_the_log()
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        Log::spy();
        Log::shouldReceive('info')
            ->withArgs(function ($message, $context = null) {
                $blob = $message . ' ' . json_encode($context ?? []);
                return ! str_contains($blob, 'SecretPass123');
            })
            ->atLeast()->once();

        $this->actingAs($admin)
            ->post(route('users.reset-password', $target->id), [
                'new_password' => 'SecretPass123',
                'confirm_password' => 'SecretPass123',
            ])
            ->assertRedirect(route('users.edit', $target->id));
    }

    public function test_mismatched_confirmation_is_rejected()
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('users.reset-password', $target->id), [
                'new_password' => 'SecretPass123',
                'confirm_password' => 'Different',
            ]);

        $this->assertFalse(Hash::check('SecretPass123', $target->fresh()->password));
    }
}
