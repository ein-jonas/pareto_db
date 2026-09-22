<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_administrator_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->admin()->create([
            'username' => 'jonas',
            'password' => 'correct horse battery staple',
        ]);

        $loginResponse = $this->post('/auth/login', [
            'username' => ' JONAS ',
            'password' => 'correct horse battery staple',
        ]);

        $loginResponse->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/auth/logout');

        $logoutResponse->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_invalid_password_returns_validation_error_and_keeps_user_signed_out(): void
    {
        User::factory()->admin()->create([
            'username' => 'jonas',
            'password' => 'correct horse battery staple',
        ]);

        $response = $this->from('/auth/login')->post('/auth/login', [
            'username' => 'jonas',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/auth/login');
        $response->assertSessionHasErrors([
            'username' => 'The provided credentials are invalid.',
        ]);
        $this->assertGuest();
    }

    public function test_inactive_administrator_cannot_sign_in(): void
    {
        User::factory()->admin()->inactive()->create([
            'username' => 'jonas',
            'password' => 'correct horse battery staple',
        ]);

        $response = $this->from('/auth/login')->post('/auth/login', [
            'username' => 'jonas',
            'password' => 'correct horse battery staple',
        ]);

        $response->assertRedirect('/auth/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
