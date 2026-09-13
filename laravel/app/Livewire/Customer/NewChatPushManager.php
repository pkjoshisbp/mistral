<?php

namespace App\Livewire\Customer;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NewChatPushManager extends Component
{
    public bool $enabled = false;

    public ?int $organizationId = null;

    public string $vapidPublicKey = '';

    public function mount(): void
    {
        $organization = Auth::user()?->primaryOrganization();
        $this->organizationId = $organization?->id;
        $this->enabled = (bool) data_get($organization?->settings, 'notify_new_chat_enabled', false);
        $this->vapidPublicKey = (string) config('webpush.vapid.public_key', '');
    }

    public function render()
    {
        return view('livewire.customer.new-chat-push-manager');
    }
}
