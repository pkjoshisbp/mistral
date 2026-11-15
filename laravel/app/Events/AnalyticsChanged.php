<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class AnalyticsChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $organizationId) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('organizations.' . $this->organizationId . '.analytics'),
            new PrivateChannel('admin.analytics'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'analytics.changed';
    }

    public function broadcastWith(): array
    {
        return ['organization_id' => $this->organizationId];
    }
}
