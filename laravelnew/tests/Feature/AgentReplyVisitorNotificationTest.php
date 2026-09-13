<?php

namespace Tests\Feature;

use App\Mail\VisitorAgentReplyNotification;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Organization;
use App\Services\AgentReplyVisitorNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AgentReplyVisitorNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_visitor_with_captured_email_is_notified_of_agent_reply(): void
    {
        Mail::fake();
        [$conversation, $agentMessage] = $this->conversationWithReply(
            [
                'notify_visitor_on_agent_reply' => true,
                'agent_reply_visitor_email_inactive_minutes' => 30,
                'agent_reply_visitor_email_bcc' => 'observer@example.com',
            ],
            now()->subHours(2)
        );

        $result = app(AgentReplyVisitorNotificationService::class)->notify($conversation, $agentMessage);

        $this->assertSame('sent', $result['status']);
        Mail::assertSent(VisitorAgentReplyNotification::class, function ($mail) {
            $mail->build();

            return $mail->hasTo('visitor@example.com')
                && $mail->hasBcc('observer@example.com')
                && $mail->payload['agent_message']->message === 'We have confirmed your requested item.';
        });
        $this->assertNotEmpty($agentMessage->refresh()->metadata['visitor_email_notified_at'] ?? null);
    }

    public function test_recently_active_visitor_is_not_emailed_until_threshold_is_reached(): void
    {
        Mail::fake();
        [$conversation, $agentMessage] = $this->conversationWithReply(
            ['notify_visitor_on_agent_reply' => true, 'agent_reply_visitor_email_inactive_minutes' => 30],
            now()->subMinutes(5)
        );

        $result = app(AgentReplyVisitorNotificationService::class)->notify($conversation, $agentMessage);

        $this->assertSame('visitor_recently_active', $result['status']);
        Mail::assertNothingSent();
    }

    public function test_setting_zero_emails_on_every_agent_reply(): void
    {
        Mail::fake();
        [$conversation, $agentMessage] = $this->conversationWithReply(
            ['notify_visitor_on_agent_reply' => true, 'agent_reply_visitor_email_inactive_minutes' => 0],
            now()
        );

        $result = app(AgentReplyVisitorNotificationService::class)->notify($conversation, $agentMessage);

        $this->assertSame('sent', $result['status']);
        Mail::assertSent(VisitorAgentReplyNotification::class, 1);
    }

    public function test_missing_visitor_email_does_not_attempt_delivery(): void
    {
        Mail::fake();
        [$conversation, $agentMessage] = $this->conversationWithReply(
            ['notify_visitor_on_agent_reply' => true, 'agent_reply_visitor_email_inactive_minutes' => 0],
            now()->subHours(2),
            null
        );

        $result = app(AgentReplyVisitorNotificationService::class)->notify($conversation, $agentMessage);

        $this->assertSame('missing_email', $result['status']);
        Mail::assertNothingSent();
    }

    private function conversationWithReply(array $settings, $visitorSentAt, ?string $visitorEmail = 'visitor@example.com'): array
    {
        $organization = Organization::create([
            'name' => 'Example Store',
            'slug' => 'example-store-' . uniqid(),
            'website' => 'https://example.com',
            'contact_email' => 'support@example.com',
            'is_active' => true,
            'settings' => $settings,
        ]);
        $conversation = ChatConversation::create([
            'conversation_id' => 'test-agent-reply-' . uniqid(),
            'organization_id' => $organization->id,
            'visitor_name' => 'Visitor',
            'visitor_email' => $visitorEmail,
            'status' => 'active',
        ]);
        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'message' => 'Can you confirm the item?',
            'sent_at' => $visitorSentAt,
        ]);
        $agentMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'sender_name' => 'Support Agent',
            'message' => 'We have confirmed your requested item.',
            'sent_at' => now(),
        ]);

        return [$conversation->load('organization'), $agentMessage];
    }
}
