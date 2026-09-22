<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\AccessMode;
use App\CredentialType;
use App\Models\App;
use App\Models\AppGrant;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrantControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_page_shows_connection_settings_without_manual_create_forms(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $this->grant($owner, $app);

        $this->actingAs($owner)
            ->get(route('admin.apps.show', $app))
            ->assertOk()
            ->assertSee('Erlaubte Origin')
            ->assertSee('http://localhost:5173')
            ->assertSee('Daten lesen')
            ->assertDontSee('Neue Collection')
            ->assertDontSee('Hochladen');
    }

    public function test_app_page_shows_total_storage_usage_and_limit(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $grant = $this->grant($owner, $app);
        $grant->update(['max_storage_bytes' => 1048576]);
        StoredFile::factory()->forApp($app)->create(['size_bytes' => 262144]);
        StoredFile::factory()->forApp($app)->create(['size_bytes' => 131072]);
        StoredFile::factory()->create(['size_bytes' => 2097152]);

        $this->actingAs($owner)
            ->get(route('admin.apps.show', $app))
            ->assertOk()
            ->assertViewHas('storageUsedBytes', 393216)
            ->assertSee('Speicherverbrauch')
            ->assertSee('value="393216" max="1048576"', false);
    }

    public function test_owner_can_update_origin_scopes_and_storage_limit(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $grant = $this->grant($owner, $app);

        $this->actingAs($owner)
            ->patch(route('admin.grants.update', [$app, $grant]), [
                'origin' => 'https://EXAMPLE.test:443/',
                'scopes' => ['db:write', 'db:read'],
                'max_storage_mb' => '12.5',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $grant->refresh();
        $this->assertSame(['db:read', 'db:write'], $grant->scopes);
        $this->assertSame(13107200, $grant->max_storage_bytes);
        $this->assertSame('https://example.test', $grant->origins()->sole()->origin);
        $this->assertSame(['db:read', 'db:write'], $grant->origins()->sole()->scopes);
    }

    public function test_update_rejects_insecure_remote_origin_and_origin_paths(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $grant = $this->grant($owner, $app);

        $this->actingAs($owner)
            ->from(route('admin.apps.show', $app))
            ->patch(route('admin.grants.update', [$app, $grant]), [
                'origin' => 'http://example.test/path',
                'scopes' => ['db:read'],
            ])
            ->assertRedirect(route('admin.apps.show', $app))
            ->assertSessionHasErrors('origin');

        $this->assertSame('http://localhost:5173', $grant->origins()->sole()->origin);
    }

    public function test_owner_can_revoke_connection_and_credentials(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $grant = $this->grant($owner, $app);
        $credential = $grant->credentials()->create([
            'credential_type' => CredentialType::AppToken,
            'token_hash' => hash('sha256', 'secret-token'),
        ]);

        $this->actingAs($owner)
            ->delete(route('admin.grants.destroy', [$app, $grant]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertNotNull($grant->fresh()->revoked_at);
        $this->assertNotNull($credential->fresh()->revoked_at);
    }

    public function test_user_cannot_manage_another_users_grant(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $app = App::factory()->for($owner, 'owner')->create();
        $grant = $this->grant($owner, $app);

        $this->actingAs($otherUser)
            ->patch(route('admin.grants.update', [$app, $grant]), [
                'origin' => 'https://example.test',
                'scopes' => ['db:read'],
            ])
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->delete(route('admin.grants.destroy', [$app, $grant]))
            ->assertNotFound();
    }

    private function grant(User $owner, App $app): AppGrant
    {
        $grant = new AppGrant([
            'app_name' => 'Notebook',
            'app_url' => 'http://localhost:5173/',
            'callback_url' => 'http://localhost:5173/datahort/callback',
            'access_mode' => AccessMode::AppToken,
            'scopes' => ['db:read', 'db:write'],
        ]);
        $grant->owner()->associate($owner);
        $grant->app()->associate($app);
        $grant->save();
        $grant->origins()->create([
            'origin' => 'http://localhost:5173',
            'scopes' => ['db:read', 'db:write'],
        ]);

        return $grant;
    }
}
