<?php

namespace Tests\Feature;

use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationWidgetConfigAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_widget_config_cannot_be_modified_without_organization_token(): void
    {
        $org = Organization::create([
            'name' => 'Plugin Configuration', 'slug' => 'plugin-config-test',
            'website' => 'https://example.org', 'is_active' => true,
            'api_token' => 'integration-test-secret-token',
        ]);

        $this->postJson('/api/integrations/widget-config/'.$org->id, ['welcome_message' => 'Untrusted change'])
            ->assertUnauthorized();
        $this->postJson('/api/integrations/widget-config/'.$org->id, ['welcome_message' => 'Untrusted change'], [
            'X-Api-Token' => 'incorrect',
        ])->assertUnauthorized();
        $this->assertNotSame('Untrusted change', data_get($org->fresh()->settings, 'welcome_message'));
        $this->getJson('/api/integrations/widget-config/'.$org->id)->assertOk();
        $this->postJson('/api/integrations/widget-config/'.$org->id, ['welcome_message' => 'Authorized change'], [
            'X-Api-Token' => 'integration-test-secret-token',
        ])->assertOk();
        $this->assertSame('Authorized change', data_get($org->fresh()->settings, 'welcome_message'));
    }
}
