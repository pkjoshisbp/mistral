<?php

namespace App\Services;

use App\Models\ChatMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiQualityReviewService
{
    // A screening signal, NOT a verdict. Only a reviewer can establish whether
    // the organization's capabilities authorize the promised action.
    public function scan(int $hours = 24): array
    {
        if (!Schema::hasTable('ai_quality_findings')) {
            return ['messages' => 0, 'flagged' => 0, 'error' => 'Missing quality findings table'];
        }
        $messages = 0;
        $flagged = 0;
        ChatMessage::query()
            ->where('sender_type', 'ai')
            ->where('sent_at', '>=', now()->subHours($hours))
            ->with('conversation:id,organization_id')
            ->orderBy('id')
            ->chunkById(250, function ($batch) use (&$messages, &$flagged) {
                foreach ($batch as $message) {
                    $messages++;
                    $text = trim(strip_tags((string) $message->message));
                    if (!$message->conversation || $text === '') continue;
                    $signals = [];
                    if (preg_match('/\b(?:we can|we will|we\x27ll|i can|i will|i\x27ll)\s+(?:send|share|email|forward|arrange|schedule|book|call|deliver|provide)\b/i', $text)) {
                        $signals['action_commitment'] = 'Potential promise to perform an action; confirm organization authorization and a working fulfillment mechanism.';
                    }
                    if (preg_match('/\b(?:photos?|pictures?|images?)\b/i', $text) &&
                        preg_match('/\b(?:send|share|receive|whatsapp|email)\b/i', $text)) {
                        $signals['media_fulfillment'] = 'Possible offer to supply media; verify actual availability and sending capability.';
                    }
                    if (preg_match('/\b(?:guarantee|guaranteed|definitely|100% sure)\b/i', $text)) {
                        $signals['strong_assurance'] = 'Strong assurance; check that it is supported by verified context.';
                    }
                    foreach ($signals as $category => $reason) {
                        $inserted = DB::table('ai_quality_findings')->insertOrIgnore([
                            'organization_id' => $message->conversation->organization_id,
                            'conversation_id' => $message->conversation_id,
                            'message_id' => $message->id,
                            'category' => $category,
                            'reason' => $reason,
                            'severity' => 'review',
                            'status' => 'open',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $flagged += (int) $inserted;
                    }
                }
            });
        return compact('messages', 'flagged');
    }
}
