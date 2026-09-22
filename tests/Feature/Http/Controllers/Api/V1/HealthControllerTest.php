<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use Tests\TestCase;

class HealthControllerTest extends TestCase
{
    public function test_health_endpoint_is_public_and_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }
}
