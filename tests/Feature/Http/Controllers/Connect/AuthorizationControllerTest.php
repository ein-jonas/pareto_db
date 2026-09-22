<?php

namespace Tests\Feature\Http\Controllers\Connect;

use App\Models\ConnectRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationControllerTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK_URL = 'http://localhost:5173/datahort/callback';

    private const VERIFIER = 'vvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvv';

    public function test_connect_start_validates_origin_and_redirects_to_login_for_approval(): void
    {
        $response = $this->get(route('connect.start', $this->connectParameters()));

        $connectRequest = ConnectRequest::query()->whereNull('consumed_at')->sole();
        $response->assertRedirect(route('connect.show', $connectRequest));
        $this->get(route('connect.show', $connectRequest))->assertRedirect(route('login'));
    }

    public function test_rejects_callback_from_a_different_origin(): void
    {
        $parameters = $this->connectParameters();
        $parameters['callback_url'] = 'http://127.0.0.1:5173/datahort/callback';

        $this->get(route('connect.start', $parameters))
            ->assertSessionHasErrors('callback_url');

        $this->assertDatabaseCount('connect_requests', 0);
    }

    public function test_approval_page_escapes_app_name(): void
    {
        $owner = User::factory()->create();
        $parameters = $this->connectParameters();
        $parameters['app_name'] = '<script>alert(1)</script>';
        $this->get(route('connect.start', $parameters));
        $connectRequest = ConnectRequest::query()->sole();

        $this->actingAs($owner)
            ->get(route('connect.show', $connectRequest))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_owner_can_approve_and_exchange_a_one_time_code(): void
    {
        $owner = User::factory()->create();
        [$code, $grantId] = $this->approve($owner);

        $exchange = $this->postJson(route('api.v1.connect.token'), [
            'code' => $code,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ]);

        $exchange->assertOk()
            ->assertJsonPath('access_mode', 'app_token')
            ->assertJsonPath('grant_id', $grantId)
            ->assertJsonPath('scopes.0', 'db:read');
        $credential = $exchange->json('credential');
        $this->assertIsString($credential);
        $this->assertStringStartsWith('dhat_', $credential);
        $this->withHeaders([
            'Authorization' => 'Bearer '.$credential,
            'Origin' => 'http://localhost:5173',
        ])->postJson(route('api.v1.collections.store', $exchange->json('app_id')), [
            'slug' => 'boards',
            'type' => 'board',
            'attributes' => ['title' => 'Notebook boards'],
        ])->assertCreated();

        $this->postJson(route('api.v1.connect.token'), [
            'code' => $code,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ])->assertStatus(400)->assertJsonPath('detail', 'Invalid authorization code');
    }

    public function test_bearer_token_is_limited_to_grant_app_scope_and_origin(): void
    {
        $owner = User::factory()->create();
        [$code] = $this->approve($owner, ['db:read']);
        $exchange = $this->postJson(route('api.v1.connect.token'), [
            'code' => $code,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ]);
        $token = $exchange->json('credential');
        $appId = $exchange->json('app_id');
        $headers = [
            'Authorization' => 'Bearer '.$token,
            'Origin' => 'http://localhost:5173',
        ];

        $this->withHeaders($headers)
            ->getJson(route('api.v1.apps.show', $appId))
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');
        $this->withHeaders($headers)
            ->postJson(route('api.v1.collections.store', $appId), [
                'slug' => 'boards',
                'type' => 'board',
                'attributes' => [],
            ])
            ->assertForbidden();
        $this->withHeaders([...$headers, 'Origin' => 'https://evil.test'])
            ->getJson(route('api.v1.apps.show', $appId))
            ->assertForbidden();

        $otherApp = $owner->apps()->create(['slug' => 'other', 'name' => 'Other']);
        $this->withHeaders($headers)
            ->getJson(route('api.v1.apps.show', $otherApp))
            ->assertNotFound();
    }

    public function test_reconnect_reuses_app_and_revokes_previous_token(): void
    {
        $owner = User::factory()->create();
        [$firstCode] = $this->approve($owner);
        $first = $this->postJson(route('api.v1.connect.token'), [
            'code' => $firstCode,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ]);

        [$secondCode] = $this->approve($owner);
        $second = $this->postJson(route('api.v1.connect.token'), [
            'code' => $secondCode,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ]);

        $this->assertSame($first->json('app_id'), $second->json('app_id'));
        $this->assertSame($first->json('grant_id'), $second->json('grant_id'));
        $this->withToken($first->json('credential'))
            ->getJson(route('api.v1.apps.show', $first->json('app_id')))
            ->assertUnauthorized();
        $this->withToken($second->json('credential'))
            ->getJson(route('api.v1.apps.show', $second->json('app_id')))
            ->assertOk();
    }

    public function test_grant_storage_limit_applies_to_total_app_files(): void
    {
        Storage::fake('local');
        config()->set('datahort.file_disk', 'local');
        $owner = User::factory()->create();
        [$code] = $this->approve($owner, ['files:write'], '0.1');
        $exchange = $this->postJson(route('api.v1.connect.token'), [
            'code' => $code,
            'code_verifier' => self::VERIFIER,
            'callback_url' => self::CALLBACK_URL,
        ]);
        $headers = [
            'Authorization' => 'Bearer '.$exchange->json('credential'),
            'Origin' => 'http://localhost:5173',
        ];

        $this->withHeaders($headers)->post(route('api.v1.files.store', $exchange->json('app_id')), [
            'upload' => UploadedFile::fake()->create('first.bin', 80),
        ])->assertCreated();
        $this->withHeaders($headers)->post(route('api.v1.files.store', $exchange->json('app_id')), [
            'upload' => UploadedFile::fake()->create('second.bin', 30),
        ])->assertStatus(413);
    }

    /** @param  list<string>  $scopes
     * @return array{string, string}
     */
    private function approve(
        User $owner,
        array $scopes = ['db:read', 'db:write', 'files:read', 'files:write'],
        ?string $maxStorageMb = null,
    ): array {
        $this->get(route('connect.start', $this->connectParameters()));
        $connectRequest = ConnectRequest::query()->whereNull('consumed_at')->sole();
        $response = $this->actingAs($owner)->post(route('connect.approve', $connectRequest), [
            'decision' => 'approve',
            'access_mode' => 'app_token',
            'scopes' => $scopes,
            'max_storage_mb' => $maxStorageMb,
        ]);
        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame(self::CALLBACK_URL, strtok($location, '?'));
        $this->assertSame('random-state-1234', $query['state'] ?? null);
        $this->assertArrayHasKey('code', $query);
        $this->assertArrayHasKey('grant_id', $query);
        Auth::logout();

        return [$query['code'], $query['grant_id']];
    }

    /** @return array<string, string> */
    private function connectParameters(): array
    {
        return [
            'app_name' => 'Notebook',
            'app_url' => 'http://localhost:5173/',
            'callback_url' => self::CALLBACK_URL,
            'state' => 'random-state-1234',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', self::VERIFIER, true)), '+/', '-_'), '='),
            'scopes' => 'db:read,db:write,files:read,files:write',
        ];
    }
}
