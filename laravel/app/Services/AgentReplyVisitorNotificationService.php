<?php

namespace App\Services;

use App\Mail\VisitorAgentReplyNotification;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AgentReplyVisitorNotificationService
{
    /**
     * @return array{status:string,email:?string,inactive_minutes:?int}
     */
    public function notify(ChatConversation $conversation, ChatMessage $agentMessage): array
    {
        $conversation->loadMissing('organization');
        $organization = $conversation->organization;
        $settings = is_array($organization?->settings ?? null) ? $organization->settings : [];
        $email = trim((string) $conversation->visitor_email);

        if (!(bool) ($settings['notify_visitor_on_agent_reply'] ?? false)) {
            return $this->result('disabled', $email);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->result('missing_email', $email);
        }

        if ($agentMessage->is_internal) {
            return $this->result('internal_message', $email);
        }

        $messageMetadata = is_array($agentMessage->metadata) ? $agentMessage->metadata : [];
        if (!empty($messageMetadata['visitor_email_notified_at'])) {
            return $this->result('already_sent', $email);
        }

        $lastVisitorMessage = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_type', 'user')
            ->when($agentMessage->exists, fn ($query) => $query->where('id', '<', $agentMessage->id))
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->first();

        $inactiveMinutes = null;
        if ($lastVisitorMessage) {
            $visitorSentAt = $lastVisitorMessage->sent_at ?? $lastVisitorMessage->created_at;
            $agentSentAt = $agentMessage->sent_at ?? $agentMessage->created_at ?? now();
            if ($visitorSentAt) {
                $inactiveMinutes = max(0, (int) floor($visitorSentAt->diffInMinutes($agentSentAt, true)));
            }
        }

        $minimumInactiveMinutes = max(0, min(
            10080,
            (int) ($settings['agent_reply_visitor_email_inactive_minutes'] ?? 30)
        ));
        if ($minimumInactiveMinutes > 0
            && ($inactiveMinutes === null || $inactiveMinutes < $minimumInactiveMinutes)) {
            return $this->result('visitor_recently_active', $email, $inactiveMinutes);
        }

        try {
            Mail::to($email)->send(new VisitorAgentReplyNotification([
                'organization' => $organization,
                'conversation' => $conversation,
                'agent_message' => $agentMessage,
                'last_visitor_message' => $lastVisitorMessage,
            ]));

            $messageMetadata['visitor_email_notified_at'] = now()->toIso8601String();
            $messageMetadata['visitor_email_notified_to'] = $email;
            $agentMessage->metadata = $messageMetadata;
            $agentMessage->save();

            Log::info('Visitor notified of agent reply by email', [
                'organization_id' => $organization?->id,
                'conversation_id' => $conversation->conversation_id,
                'agent_message_id' => $agentMessage->id,
                'inactive_minutes' => $inactiveMinutes,
            ]);

            return $this->result('sent', $email, $inactiveMinutes);
        } catch (\Throwable $exception) {
            Log::warning('Visitor agent-reply email failed', [
                'organization_id' => $organization?->id,
                'conversation_id' => $conversation->conversation_id,
                'agent_message_id' => $agentMessage->id,
                'error' => $exception->getMessage(),
            ]);

            return $this->result('failed', $email, $inactiveMinutes);
        }
    }

    public function successMessage(array $result, string $base = 'Agent reply sent.'): string
    {
        return match ($result['status'] ?? '') {
            'sent' => $base . ' The visitor was also notified by email.',
            'missing_email' => $base . ' No valid visitor email was captured.',
            'failed' => $base . ' The visitor email could not be sent.',
            default => $base,
        };
    }

    private function result(string $status, ?string $email, ?int $inactiveMinutes = null): array
    {
        return [
            'status' => $status,
            'email' => $email !== '' ? $email : null,
            'inactive_minutes' => $inactiveMinutes,
        ];
    }
}
