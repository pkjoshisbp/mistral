<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\User;
use App\Notifications\NewChatRequestNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NewChatPushNotificationService
{
    public function notify(ChatConversation $conversation): int
    {
        $source = data_get($conversation->metadata, 'source');
        if ($source && $source !== 'widget') {
            return 0;
        }

        $organization = $conversation->organization;
        if (! $organization || ! (bool) data_get($organization->settings, 'notify_new_chat_enabled', false)) {
            return 0;
        }

        try {
            $recipients = User::query()
                ->where('role', 'customer')
                ->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization->id)
                        ->orWhereHas('organizations', fn ($organizations) => $organizations->whereKey($organization->id));
                })
                ->whereHas('pushSubscriptions')
                ->get();

            if ($recipients->isEmpty()) {
                Log::info('New chat web push skipped because no subscribed customer was found', [
                    'conversation_id' => $conversation->id,
                    'organization_id' => $organization->id,
                ]);

                return 0;
            }

            // Minishlink can use its pure-PHP calculator when GMP/BCMath is not
            // loaded by the web FPM runtime. Its advisory E_USER_NOTICE would
            // otherwise be promoted to an exception by Laravel's error handler.
            $errorReporting = error_reporting();
            error_reporting($errorReporting & ~E_USER_NOTICE);

            try {
                Notification::sendNow($recipients, new NewChatRequestNotification($conversation));
            } finally {
                error_reporting($errorReporting);
            }

            Log::info('New chat web push dispatched', [
                'conversation_id' => $conversation->id,
                'organization_id' => $organization->id,
                'recipient_count' => $recipients->count(),
            ]);

            return $recipients->count();
        } catch (\Throwable $exception) {
            Log::warning('New chat web push notification failed', [
                'conversation_id' => $conversation->id,
                'organization_id' => $organization->id,
                'error' => $exception->getMessage(),
            ]);

            return 0;
        }
    }
}
