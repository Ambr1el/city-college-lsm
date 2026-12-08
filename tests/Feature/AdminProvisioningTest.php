<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisioned_administrator_can_sign_in(): void
    {
        $this->artisan('admin:create', ['username' => 'lms-admin', 'email' => 'admin@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'SecureAdmin123')
            ->expectsQuestion('Confirm password', 'SecureAdmin123')
            ->assertSuccessful();

        $this->post(route('login.store'), [
            'login_id' => 'lms-admin',
            'password' => 'SecureAdmin123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_provisioning_rejects_an_existing_email(): void
    {
        $user = User::factory()->create(['role' => 'teacher']);

        $this->artisan('admin:create', ['username' => 'lms-admin', 'email' => $user->email])
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('teacher', $user->fresh()->role);
    }
}
