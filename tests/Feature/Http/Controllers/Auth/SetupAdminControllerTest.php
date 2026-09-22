<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupAdminControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_page_is_not_found_without_a_configured_token(): void
    {
        config()->set('datahort.setup_token', '');

        $this->get('/setup')->assertNotFound();
    }

    public function test_valid_setup_creates_the_only_administrator_and_redirects_to_login(): void
    {
        config()->set('datahort.setup_token', 'setup-secret');

        $response = $this->post('/setup', [
            'setup_token' => 'setup-secret',
            'username' => ' Jonas ',
            'password' => 'correct horse battery staple',
            'password_confirmation' => 'correct horse battery staple',
        ]);

        $response->assertRedirectToRoute('login');
        $user = User::query()->sole();
        $this->assertSame('jonas', $user->username);
        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('correct horse battery staple', $user->password));
    }

    public function test_returns_403_for_an_invalid_setup_token(): void
    {
        config()->set('datahort.setup_token', 'setup-secret');

        $this->post('/setup', [
            'setup_token' => 'wrong-secret',
            'username' => 'jonas',
            'password' => 'correct horse battery staple',
            'password_confirmation' => 'correct horse battery staple',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_route_disappears_after_the_administrator_exists(): void
    {
        config()->set('datahort.setup_token', 'setup-secret');
        User::factory()->admin()->create();

        $this->get('/setup')->assertNotFound();
        $this->post('/setup', [
            'setup_token' => 'setup-secret',
            'username' => 'another-admin',
            'password' => 'correct horse battery staple',
            'password_confirmation' => 'correct horse battery staple',
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }
}
