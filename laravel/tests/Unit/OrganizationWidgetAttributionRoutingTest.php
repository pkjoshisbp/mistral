<?php

namespace Tests\Unit;

use App\Models\ChatConversation;
use App\Models\Organization;
use App\Services\Widget\Behaviors\IndianArtZoneWidgetBehavior;
use App\Services\Widget\OrganizationWidgetBehaviorRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationWidgetAttributionRoutingTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationWidgetBehaviorRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = new OrganizationWidgetBehaviorRegistry(new IndianArtZoneWidgetBehavior);
    }

    public function test_relevant_queries_route_to_any_attributed_active_organization(): void
    {
        $platform = $this->organization('AI Chat Support Platform', 'ai-chat-support');
        $art = $this->organization('Indian Art Zone', 'indian-art-zone');
        $college = $this->organization('Future College', 'future-college');

        $artRoute = $this->registry->routeIncomingOrganization(
            $platform,
            'How can I sell my painting?',
            'art-session',
            $art->slug
        );
        $collegeRoute = $this->registry->routeIncomingOrganization(
            $platform,
            'How do I apply for admission?',
            'college-session',
            $college->slug
        );

        $this->assertTrue($artRoute?->is($art));
        $this->assertTrue($collegeRoute?->is($college));
    }

    public function test_platform_product_questions_and_unverified_sources_are_not_routed(): void
    {
        $platform = $this->organization('AI Chat Support Platform', 'ai-chat-support');
        $art = $this->organization('Indian Art Zone', 'indian-art-zone');

        $this->assertNull($this->registry->routeIncomingOrganization(
            $platform,
            'How do I install your chat widget?',
            'platform-question',
            $art->slug
        ));
        $this->assertNull($this->registry->routeIncomingOrganization(
            $platform,
            'How can I sell my painting?',
            'unverified-source'
        ));
        $this->assertNull($this->registry->routeIncomingOrganization(
            $platform,
            'Hello',
            'greeting',
            $art->slug
        ));
    }

    public function test_routed_session_continues_with_the_source_organization(): void
    {
        $platform = $this->organization('AI Chat Support Platform', 'ai-chat-support');
        $art = $this->organization('Indian Art Zone', 'indian-art-zone');
        ChatConversation::query()->create([
            'conversation_id' => 'routed-session',
            'organization_id' => $art->id,
            'visitor_id' => 'routed-session',
            'status' => 'active',
            'agent_status' => 'ai_active',
        ]);

        $routed = $this->registry->routeIncomingOrganization(
            $platform,
            'What should I do next?',
            'routed-session',
            $art->slug
        );

        $this->assertTrue($routed?->is($art));
    }

    private function organization(string $name, string $slug): Organization
    {
        return Organization::query()->create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'settings' => [],
        ]);
    }
}
