<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ConversationOwnershipChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $organizationId,
        public int $conversationId,
        public string $agentStatus,
        public ?int $assignedAgentId,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('organizations.' . $this->organizationId . '.conversations'),
            new PrivateChannel('admin.all-conversations'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'conversation.ownership.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'organization_id' => $this->organizationId,
            'agent_status' => $this->agentStatus,
            'assigned_agent_id' => $this->assignedAgentId,
        ];
    }
}
