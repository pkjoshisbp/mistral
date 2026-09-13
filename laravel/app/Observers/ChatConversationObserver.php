<?php

namespace App\Observers;

use App\Models\ChatConversation;
use App\Services\NewChatPushNotificationService;

class ChatConversationObserver
{
    public function __construct(private NewChatPushNotificationService $notifications) {}

    public function created(ChatConversation $conversation): void
    {
        $this->notifications->notify($conversation);
    }
}
