<?php

namespace App\Services;

use App\Models\ChatConversation;

class ConversationOwnershipService
{
    /**
     * The conditional UPDATE is atomic in MySQL: only the first agent wins.
     * A repeated request by the current owner is idempotent.
     */
    public function claim(ChatConversation $conversation, int $agentId): bool
    {
        $changed = ChatConversation::query()
            ->whereKey($conversation->id)
            ->where('organization_id', $conversation->organization_id)
            ->whereNotIn('status', ['closed', 'archived'])
            ->where(function ($query) use ($agentId) {
                $query->where(function ($unassigned) {
                    $unassigned->whereNull('assigned_agent_id')
                        ->whereIn('agent_status', ['ai_active', 'escalation_requested', 'agent_assigned', 'agent_active']);
                })->orWhere(function ($owned) use ($agentId) {
                    $owned->where('assigned_agent_id', $agentId)
                        ->whereIn('agent_status', ['agent_assigned', 'agent_active']);
                });
            })
            ->update([
                'agent_status' => 'agent_active',
                'assigned_agent_id' => $agentId,
                'agent_assigned_at' => now(),
                'agent_last_active_at' => now(),
                'last_activity_at' => now(),
            ]);

        $conversation->refresh();
        if ($changed > 0) {
            $this->broadcastState($conversation);
        }

        return $changed > 0;
    }

    public function release(ChatConversation $conversation, int $agentId): bool
    {
        $changed = ChatConversation::query()
            ->whereKey($conversation->id)
            ->where('organization_id', $conversation->organization_id)
            ->where('assigned_agent_id', $agentId)
            ->whereIn('agent_status', ['agent_active', 'agent_assigned'])
            ->update([
                'agent_status' => 'ai_active',
                'assigned_agent_id' => null,
                'agent_last_active_at' => now(),
                'last_activity_at' => now(),
            ]);

        $conversation->refresh();
        if ($changed > 0) {
            $this->broadcastState($conversation);
        }

        return $changed > 0;
    }
    public function broadcastState(ChatConversation $conversation): void
    {
        try {
            event(new \App\Events\ConversationOwnershipChanged(
                (int) $conversation->organization_id,
                (int) $conversation->id,
                (string) $conversation->agent_status,
                $conversation->assigned_agent_id === null ? null : (int) $conversation->assigned_agent_id,
            ));
        } catch (\Throwable $exception) {
            // Ownership remains authoritative even during a temporary broadcast outage.
            \Illuminate\Support\Facades\Log::warning('Conversation ownership broadcast failed', [
                'conversation_id' => $conversation->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
