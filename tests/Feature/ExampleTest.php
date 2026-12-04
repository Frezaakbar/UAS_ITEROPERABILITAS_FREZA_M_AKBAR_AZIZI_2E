<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test dasar API Event.
     */
    public function test_api_event_endpoint(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['events:read']);

        $response = $this->getJson('/api/events');

        $response->assertStatus(200);
    }
}
