<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectTokenControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_authorization_code_is_rejected(): void
    {
        $this->postJson(route('api.v1.connect.token'), [
            'code' => 'dhc_unknown',
            'code_verifier' => str_repeat('v', 43),
            'callback_url' => 'http://localhost:5173/datahort/callback',
        ])->assertStatus(400)->assertJsonPath('detail', 'Invalid authorization code');
    }

    public function test_token_endpoint_supports_browser_preflight(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ])->options(route('api.v1.connect.token'))
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }
}
