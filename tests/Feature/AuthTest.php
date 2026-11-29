<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@hris.local',
            'password' => Hash::make('Password123!'),
            'role' => 'system_admin',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin.test@hris.local',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $logout = $this->post('/logout');
        $logout->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_login_fails(): void
    {
        User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@hris.local',
            'password' => Hash::make('Password123!'),
            'role' => 'system_admin',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin.test@hris.local',
            'password' => 'WrongPass!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_login(): void
    {
        User::create([
            'name' => 'Disabled User',
            'email' => 'disabled@hris.local',
            'password' => Hash::make('Password123!'),
            'role' => 'employee',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'disabled@hris.local',
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
