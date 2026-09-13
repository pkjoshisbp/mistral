<?php

namespace App\Notifications;

use App\Models\ChatConversation;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewChatRequestNotification extends Notification
{
    public function __construct(public ChatConversation $conversation) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $visitor = $this->conversation->visitor_name ?: 'Anonymous visitor';
        $organization = $this->conversation->organization;
        $url = route('customer.live-chats', [
            'activeTab' => 'ai',
            'conversation' => $this->conversation->id,
        ]);

        return (new WebPushMessage)
            ->title('New AI chat request')
            ->body($visitor.' started a chat with '.($organization?->name ?: 'your organization').'.')
            ->icon(asset('favicon.ico'))
            ->badge(asset('favicon.ico'))
            ->tag('new-ai-chat-'.$this->conversation->id)
            ->renotify()
            ->requireInteraction()
            ->action('Open live chat', 'open_chat')
            ->data([
                'url' => $url,
                'conversation_id' => $this->conversation->id,
                'organization_id' => $this->conversation->organization_id,
            ])
            ->options(['TTL' => 900]);
    }
}
