<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WidgetFeedbackConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_policy_and_fields_are_exposed_to_native_widget(): void
    {
        $fields = [
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'required' => true],
        ];
        $organization = $this->organization([
            'require_contact_for_guests' => true,
            'widget_contact_fields' => $fields,
        ]);

        $this->get("/widget/{$organization->slug}/config")
            ->assertOk()
            ->assertJsonPath('requireContactForGuests', true)
            ->assertJsonPath('contactFields', $fields);

        $organization->settings = ['require_contact_for_guests' => false];
        $organization->save();

        $this->get("/widget/{$organization->slug}/config")
            ->assertOk()
            ->assertJsonPath('requireContactForGuests', false)
            ->assertJsonPath('contactFields', []);
    }

    public function test_feedback_is_enabled_by_default_for_existing_organizations(): void
    {
        $organization = $this->organization([]);

        $this->get("/widget/{$organization->slug}/config")
            ->assertOk()
            ->assertJsonPath('feedbackEnabled', true);
    }

    public function test_feedback_can_be_disabled_per_organization(): void
    {
        $organization = $this->organization(['widget_feedback_enabled' => false]);

        $this->get("/widget/{$organization->slug}/config")
            ->assertOk()
            ->assertJsonPath('feedbackEnabled', false);

        $script = $this->withHeaders([
            'Origin' => 'https://example.com',
            'Referer' => 'https://example.com/',
        ])->get("/widget/{$organization->slug}/script.js");

        $script->assertOk();
        $script->assertSee('"feedbackEnabled":false', false);
        $script->assertSee('this.config.feedbackEnabled === false', false);
    }

    public function test_widget_attribution_carries_the_originating_organization_slug(): void
    {
        $organization = $this->organization([]);

        $script = $this->withHeaders([
            'Origin' => 'https://example.com',
            'Referer' => 'https://example.com/',
        ])->get("/widget/{$organization->slug}/script.js");

        $script->assertOk();
        $script->assertSee('widget_source='.$organization->slug, false);
        $script->assertSee('widget_source_expires=', false);
        $script->assertSee('widget_source_signature=', false);
        $script->assertSee("this.config.attributionUrl || 'https://ai-chat.support'", false);
    }

    public function test_disabled_organization_cannot_submit_stale_feedback_prompt(): void
    {
        $organization = $this->organization(['widget_feedback_enabled' => false]);

        $this->postJson("/widget/{$organization->slug}/feedback", [
            'session_id' => 'old-widget-session',
            'helpful' => true,
        ])->assertForbidden()
            ->assertJsonPath('error', 'Widget feedback is disabled');
    }

    public function test_repeated_feedback_submission_is_stored_once_and_not_added_to_transcript(): void
    {
        $organization = $this->organization([]);
        $conversation = ChatConversation::create([
            'conversation_id' => 'feedback-session',
            'organization_id' => $organization->id,
            'visitor_id' => 'feedback-session',
            'visitor_name' => 'Test Visitor',
            'status' => 'active',
            'agent_status' => 'ai_active',
            'last_activity_at' => now(),
        ]);
        $payload = [
            'session_id' => 'feedback-session',
            'feedback_id' => 'feedback-request-123',
            'helpful' => false,
            'feedback' => 'I still need help with this question.',
            'page_url' => 'https://example.com/contact',
            'message' => 'How can we help you today?',
        ];
        $headers = [
            'Origin' => 'https://example.com',
            'Referer' => 'https://example.com/contact',
        ];

        $this->withHeaders($headers)
            ->postJson("/widget/{$organization->slug}/feedback", $payload)
            ->assertOk()
            ->assertJsonPath('duplicate', false);

        $this->withHeaders($headers)
            ->postJson("/widget/{$organization->slug}/feedback", $payload)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->withHeaders($headers)
            ->postJson("/widget/{$organization->slug}/feedback", array_merge($payload, [
                'feedback_id' => 'feedback-request-from-another-retry',
            ]))
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $conversation->refresh();

        $this->assertCount(1, $conversation->metadata['widget_feedback']);
        $this->assertSame('feedback-request-123', $conversation->metadata['widget_feedback'][0]['feedback_id']);
        $this->assertSame(0, ChatMessage::where('conversation_id', $conversation->id)->count());
    }

    private function organization(array $settings): Organization
    {
        return Organization::create([
            'name' => 'Feedback Test Organization',
            'slug' => 'feedback-test-' . uniqid(),
            'website' => 'https://example.com',
            'is_active' => true,
            'settings' => $settings,
        ]);
    }
}
