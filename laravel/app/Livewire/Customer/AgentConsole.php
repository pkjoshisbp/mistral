<?php

namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Auth;

class AgentConsole extends Component
{
    use WithPagination;

    public $search = '';
    public $activeTab = 'escalated';
    public $showDetails = [];
    public $replyMessage = [];
    public $conversation = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'activeTab' => ['except' => 'escalated'],
        'conversation' => ['except' => null],
    ];

    #[\Livewire\Attributes\On('conversation-ownership-updated')]
    public function refreshOwnership(): void
    {
        // Re-render in response to a private Reverb notification.
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingActiveTab() { $this->resetPage(); }

    public function mount()
    {
        $org = Auth::user()->primaryOrganization();
        if (! $org || ! $this->conversation) {
            return;
        }

        $selected = ChatConversation::where('organization_id', $org->id)
            ->find((int) $this->conversation);
        if (! $selected) {
            return;
        }

        $this->activeTab = match ($selected->agent_status) {
            'escalation_requested' => 'escalated',
            'agent_active' => 'active',
            'closed' => 'closed',
            default => 'ai',
        };
        $this->showDetails[$selected->id] = true;
    }

    public function toggleDetails($id)
    {
        if (isset($this->showDetails[$id])) {
            unset($this->showDetails[$id]);
        } else {
            $this->showDetails[$id] = true;
        }
    }

    public function assignToMe($conversationId)
    {
        $org = Auth::user()->primaryOrganization();
        if (!$org) {
            session()->flash('error', 'No organization found for your account.');
            return;
        }

        $conversation = ChatConversation::where('id', $conversationId)
            ->where('organization_id', $org->id)
            ->first();

        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        $agent = Auth::user();

        if (!app(\App\Services\ConversationOwnershipService::class)->claim($conversation, (int) $agent->id)) {
            session()->flash('error', 'This conversation is already owned by another agent or is closed.');
            return;
        }

        session()->flash('success', 'Conversation assigned to you.');
    }

    public function releaseToAi($conversationId)
    {
        $org = Auth::user()->primaryOrganization();
        if (!$org) {
            session()->flash('error', 'No organization found for your account.');
            return;
        }

        $conversation = ChatConversation::where('id', $conversationId)
            ->where('organization_id', $org->id)
            ->first();

        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        if (!app(\App\Services\ConversationOwnershipService::class)->release($conversation, (int) Auth::id())) {
            session()->flash('error', 'Only the assigned agent can return this conversation to AI.');
            return;
        }

        session()->flash('success', 'Conversation returned to AI.');
    }

    public function closeConversation($conversationId)
    {
        $org = Auth::user()->primaryOrganization();
        if (!$org) {
            session()->flash('error', 'No organization found for your account.');
            return;
        }

        $conversation = ChatConversation::where('id', $conversationId)
            ->where('organization_id', $org->id)
            ->first();

        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        $conversation->update([
            'status' => 'closed',
            'agent_status' => 'closed',
            'closed_at' => now(),
            'last_activity_at' => now(),
        ]);

        app(\App\Services\ConversationOwnershipService::class)->broadcastState($conversation);
        session()->flash('success', 'Conversation closed.');
    }

    public function sendAgentReply($conversationId)
    {
        $org = Auth::user()->primaryOrganization();
        if (!$org) {
            session()->flash('error', 'No organization found for your account.');
            return;
        }

        $conversation = ChatConversation::with('organization')
            ->where('id', $conversationId)
            ->where('organization_id', $org->id)
            ->first();

        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        $message = trim((string) ($this->replyMessage[$conversationId] ?? ''));
        if ($message === '') {
            session()->flash('error', 'Agent reply cannot be empty.');
            return;
        }

        $agent = Auth::user();
        $agentName = $agent?->name ?: 'Support Agent';

        if (!app(\App\Services\ConversationOwnershipService::class)->claim($conversation, (int) $agent->id)) {
            session()->flash('error', 'This conversation is assigned to another agent or is closed.');
            return;
        }

        $agentMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'sender_name' => $agentName,
            'message' => $message,
            'sent_at' => now(),
            'metadata' => [
                'agent_user_id' => $agent?->id,
            ]
        ]);

        $visitorNotificationService = app(\App\Services\AgentReplyVisitorNotificationService::class);
        $visitorNotification = $visitorNotificationService->notify($conversation, $agentMessage);

        app(\App\Services\ConversationOwnershipService::class)->broadcastState($conversation);

        $this->replyMessage[$conversationId] = '';
        session()->flash('success', $visitorNotificationService->successMessage($visitorNotification));
    }

    private function baseQuery(int $orgId)
    {
        $query = ChatConversation::with(['messages','assignedAgent'])
            ->where('organization_id', $orgId);

        if ($this->search) {
            $query->where(function ($q) {
                $q->whereHas('messages', function ($mq) {
                    $mq->where('message', 'like', '%' . $this->search . '%');
                })
                ->orWhere('visitor_name', 'like', '%' . $this->search . '%')
                ->orWhere('visitor_email', 'like', '%' . $this->search . '%');
            });
        }

        return $query;
    }

    public function render()
    {
        $org = Auth::user()->primaryOrganization();

        if (!$org) {
            return view('livewire.customer.agent-console', [
                'conversations' => collect([]),
                'counts' => ['escalated' => 0, 'active' => 0, 'ai' => 0, 'closed' => 0],
                'orgTimezone' => config('app.timezone', 'UTC'),
            ])->layout('layouts.customer');
        }

        $baseQuery = $this->baseQuery($org->id);

        $tab = $this->activeTab;
        if ($tab === 'escalated') {
            $conversations = $baseQuery->where('agent_status', 'escalation_requested')
                ->orderByDesc('escalated_at')
                ->paginate(15);
        } elseif ($tab === 'active') {
            $conversations = $baseQuery->where('agent_status', 'agent_active')
                ->orderByDesc('agent_last_active_at')
                ->paginate(15);
        } elseif ($tab === 'ai') {
            $conversations = $baseQuery->where('agent_status', 'ai_active')
                ->orderByDesc('last_activity_at')
                ->paginate(15);
        } else {
            $conversations = $baseQuery->where('agent_status', 'closed')
                ->orderByDesc('closed_at')
                ->paginate(15);
        }

        $counts = [
            'escalated' => (clone $baseQuery)->where('agent_status', 'escalation_requested')->count(),
            'active' => (clone $baseQuery)->where('agent_status', 'agent_active')->count(),
            'ai' => (clone $baseQuery)->where('agent_status', 'ai_active')->count(),
            'closed' => (clone $baseQuery)->where('agent_status', 'closed')->count(),
        ];

        return view('livewire.customer.agent-console', [
            'conversations' => $conversations,
            'counts' => $counts,
            'orgTimezone' => $org->timezone ?: config('app.timezone', 'UTC'),
            'orgId' => $org->id,
        ])->layout('layouts.customer');
    }
}
