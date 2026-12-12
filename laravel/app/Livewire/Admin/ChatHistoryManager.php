<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\LlmDebugLog;
use App\Models\QwenClassificationCorrection;
use App\Services\ConversationV2\ClassificationFeedback;
use App\Models\Organization;
use App\Models\TokenUsageLog;
use App\Services\ChatConversationCleanupService;
use Illuminate\Support\Facades\Auth;

class ChatHistoryManager extends Component
{
    use WithPagination;

    public $search = '';
    public $organizationId = '';
    public $dateFrom;
    public $dateTo;
    public $showDetails = [];
    public $focusConversation;
    public $replyMessage = [];
    public $modalConversation = null;
    public $debugLogs = [];        // debug records for the open debug modal
    public $debugConversationId = null;
    public $correctionLogId = null;
    public $correctionLabel = '';
    public $correctionRemarks = '';
    public $correctionNotice = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'organizationId' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'focusConversation' => ['except' => ''],
    ];

    public function mount()
    {
        $this->dateFrom = now()->subDays(30)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');

        if ($this->focusConversation) {
            $this->showDetails[$this->focusConversation] = true;
        }
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingOrganizationId() { $this->resetPage(); }
    public function updatingDateFrom() { $this->resetPage(); }
    public function updatingDateTo() { $this->resetPage(); }

    public function toggleDetails($id)
    {
        if (isset($this->showDetails[$id])) {
            unset($this->showDetails[$id]);
        } else {
            $this->showDetails[$id] = true;
        }
    }

    public function openConversationModal($id)
    {
        $this->modalConversation = ChatConversation::with(['messages', 'organization'])->find($id);
        $this->dispatch('show-chat-modal');
    }

    public function closeConversationModal()
    {
        $this->modalConversation = null;
        $this->dispatch('hide-chat-modal');
    }

    public function openDebugModal($conversationId)
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
        $this->resetCorrectionEditor();
        $this->correctionNotice = '';
        $this->debugConversationId = $conversationId;
        $this->debugLogs = LlmDebugLog::where('conversation_id', $conversationId)
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
        $corrections = QwenClassificationCorrection::whereIn('debug_log_id',array_column($this->debugLogs,'id'))->get()->keyBy('debug_log_id');
        foreach ($this->debugLogs as &$log) {
            $correction = $corrections->get($log['id']);
            $log['classification_correction'] = $correction ? [
                'label'=>$correction->corrected_classification,
                'training_status'=>$correction->training_status,
                'updated_at'=>$correction->updated_at?->toDateTimeString(),
            ] : null;
            $orgId = (int) ($log['organization_id'] ?? 0);
            $ids = ['faq'=>[], 'data'=>[]];
            foreach (data_get($log, 'extra.retrieval_trace', []) ?? [] as $step) {
                foreach (array_merge($step['selected_candidates'] ?? [], $step['remaining_candidates'] ?? []) as $candidate) {
                    if (preg_match('/^(faq|info|service|product)_([0-9]{1,18})$/', (string) ($candidate['source_id'] ?? ''), $m)) {
                        $ids[$m[1] === 'faq' ? 'faq' : 'data'][] = $m[2];
                    }
                }
            }
            $sources = [];
            foreach (\App\Models\OrganizationFaq::where('organization_id', $orgId)->whereIn('id', $ids['faq'])->get(['id','question']) as $faq) {
                $sources['faq_'.$faq->id] = ['title'=>$faq->question,'type'=>'FAQ','origin'=>'FAQs','url'=>route('admin.faqs',['selectedOrganization'=>$orgId,'search'=>'faq_'.$faq->id])];
            }
            foreach (\App\Models\OrganizationData::where('organization_id', $orgId)->whereIn('id', $ids['data'])->get(['id','name','type','metadata','content']) as $data) {
                $imported = data_get($data->metadata,'source') === 'csv_import';
                $prefix = match($data->type) {'service'=>'service','product'=>'product',default=>'info'};
                $source = ['title'=>$data->name,'type'=>ucfirst($data->type),'origin'=>$imported ? 'CSV Import' : ucfirst($data->type),'file'=>data_get($data->metadata,'source_file'),'url'=>null];
                if ($data->type === 'info' || ($imported && data_get($data->metadata,'qdrant_type') === 'info')) $source['url'] = route('admin.general-info',['selectedOrganization'=>$orgId,'search'=>'info_'.$data->id]);
                $sources[$prefix.'_'.$data->id] = $source;
            }
            $log['source_lookup'] = $sources;
        }
        unset($log);
        $this->dispatch('show-debug-modal');
    }

    public function closeDebugModal()
    {
        $this->debugConversationId = null;
        $this->debugLogs = [];
        $this->resetCorrectionEditor();
        $this->correctionNotice = '';
        $this->dispatch('hide-debug-modal');
    }

    private function correctionSource(int $id): LlmDebugLog
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
        abort_unless($this->debugConversationId, 404);
        $log = LlmDebugLog::where('conversation_id',$this->debugConversationId)->findOrFail($id);
        abort_unless(ClassificationFeedback::eligible($log), 422);
        return $log;
    }

    private function resetCorrectionEditor(): void
    {
        $this->correctionLogId = null;
        $this->correctionLabel = '';
        $this->correctionRemarks = '';
        $this->resetValidation(['correctionLabel','correctionRemarks']);
    }

    public function editClassification(int $id): void
    {
        $log = $this->correctionSource($id);
        $this->resetCorrectionEditor();
        $this->correctionNotice = '';
        $correction = QwenClassificationCorrection::where('debug_log_id',$id)->first();
        $this->correctionLogId = $id;
        $this->correctionLabel = $correction?->corrected_classification ?? (string)data_get($log->extra,'local_advice.classification');
        $this->correctionRemarks = $correction?->remarks ?? '';
    }

    public function cancelClassificationCorrection(): void
    {
        $this->resetCorrectionEditor();
    }

    public function saveClassificationCorrection(): void
    {
        $log = $this->correctionSource((int)$this->correctionLogId);
        $this->validate([
            'correctionLabel'=>'required|string|in:independent,contextual,acknowledgement,ambiguous',
            'correctionRemarks'=>'nullable|string|max:1000',
        ]);
        $correction = app(ClassificationFeedback::class)->save($log,$this->correctionLabel,$this->correctionRemarks,(int)Auth::id());
        foreach ($this->debugLogs as &$row) {
            if ((int)$row['id'] !== (int)$log->id) continue;
            $row['classification_correction'] = [
                'label'=>$correction->corrected_classification,
                'training_status'=>$correction->training_status,
                'updated_at'=>$correction->updated_at?->toDateTimeString(),
            ];
        }
        unset($row);
        $this->resetCorrectionEditor();
        $this->correctionNotice = 'Correction saved for future training. Live classification is unchanged.';
    }

    public function exportSession($sessionId)
    {
        $conversation = ChatConversation::with('messages')->find($sessionId);
        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        try {
            $html = view('exports.chat-conversation', [
                'conversation' => $conversation,
                'duration' => $conversation->created_at->diffForHumans($conversation->updated_at, true)
            ])->render();
            
            if (class_exists(\Dompdf\Dompdf::class)) {
                $pdf = app('dompdf.wrapper');
                $pdf->loadHTML($html)->setPaper('a4');
                return response()->streamDownload(function() use ($pdf) { 
                    echo $pdf->output(); 
                }, 'chat-conversation-' . $sessionId . '.pdf');
            }
            
            return response()->streamDownload(function() use ($html) { 
                echo strip_tags($html); 
            }, 'chat-conversation-' . $sessionId . '.txt');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to export conversation: ' . $e->getMessage());
            return;
        }
    }

    public function sendAgentReply($conversationId)
    {
        $conversation = ChatConversation::with('organization')->find($conversationId);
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

        $this->replyMessage[$conversationId] = '';
        session()->flash('success', $visitorNotificationService->successMessage($visitorNotification));
    }

    public function blockVisitor(int $conversationId, bool $includeIp = false): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $service = app(\App\Services\WidgetVisitorBlockService::class);
        $service->blockConversation((int) $conversation->organization_id, (string) $conversation->conversation_id, Auth::id(), $includeIp);
        session()->flash('success', $includeIp ? 'Visitor session and available IP source blocked.' : 'Visitor session blocked.');
    }

    public function unblockVisitor(int $conversationId): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        app(\App\Services\WidgetVisitorBlockService::class)->unblockConversation((int) $conversation->organization_id, (string) $conversation->conversation_id);
        session()->flash('success', 'Visitor session unblocked. Any separate IP block remains active.');
    }

    public function unblockVisitorIp(int $conversationId): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        app(\App\Services\WidgetVisitorBlockService::class)->unblockIpForConversation((int) $conversation->organization_id, (string) $conversation->conversation_id);
        session()->flash('success', 'Visitor IP block removed.');
    }

    public function deleteConversation(int $conversationId)
    {
        $conversation = ChatConversation::with('organization')->find($conversationId);
        if (!$conversation) {
            session()->flash('error', 'Chat conversation not found.');
            return;
        }

        try {
            $cleanupService = app(ChatConversationCleanupService::class);
            $result = $cleanupService->deleteConversation($conversation, Auth::id());

            unset($this->showDetails[$conversationId]);
            if ((int) ($this->debugConversationId ?? 0) === $conversationId) {
                $this->closeDebugModal();
            }
            if ((int) ($this->modalConversation->id ?? 0) === $conversationId) {
                $this->closeConversationModal();
            }

            $refundedTokens = (int) ($result['refunded_tokens'] ?? 0);
            $refundedLogCount = (int) ($result['refunded_log_count'] ?? 0);

            $message = 'Conversation deleted successfully.';
            if ($refundedLogCount > 0) {
                $message .= ' Refunded ' . $refundedTokens . ' tokens from ' . $refundedLogCount . ' usage log(s).';
            }

            session()->flash('success', $message);
        } catch (\Throwable $e) {
            session()->flash('error', 'Failed to delete conversation: ' . $e->getMessage());
        }
    }

    private function conversationUsage(array $conversations): array
    {
        $pairs=collect($conversations)->filter(fn($c)=>$c && (int)$c->organization_id>0 && (string)$c->conversation_id!=='');
        if($pairs->isEmpty()) return [];
        $rows=TokenUsageLog::query()->where(function($q) use($pairs){
            foreach($pairs as $c) $q->orWhere(fn($p)=>$p->where('organization_id',$c->organization_id)->where('session_id',$c->conversation_id));
        })->selectRaw('organization_id, session_id, COUNT(*) AS log_count, SUM(tokens_used) AS total_tokens, SUM(input_tokens) AS input_tokens, SUM(output_tokens) AS output_tokens, SUM(cached_input_tokens) AS cached_input_tokens, SUM(CASE WHEN input_tokens IS NULL OR output_tokens IS NULL THEN 1 ELSE 0 END) AS incomplete_breakdown, SUM(CASE WHEN usage_is_estimated = 1 THEN 1 ELSE 0 END) AS estimated_count')
          ->groupBy('organization_id','session_id')->get();
        return $rows->keyBy(fn($r)=>$r->organization_id.':'.$r->session_id)->map(fn($r)=>$r->toArray())->all();
    }

    public function render()
    {
        $query = ChatConversation::with(['organization','messages']);
        if ($this->search) {
            $query->where(function ($q) {
                $q->whereHas('messages', function ($mq) {
                    $mq->where('message', 'like', '%' . $this->search . '%');
                })
                ->orWhere('visitor_name', 'like', '%' . $this->search . '%')
                ->orWhere('visitor_email', 'like', '%' . $this->search . '%');
            });
        }
        if ($this->organizationId) {
            $query->where('organization_id', $this->organizationId); 
        }
        if ($this->focusConversation && is_numeric($this->focusConversation)) {
            // Deep links from the AI quality review must show the exact
            // conversation, regardless of pagination or default date filters.
            $query->whereKey((int) $this->focusConversation);
        } else {
            if ($this->dateFrom) { $query->whereDate('created_at','>=',$this->dateFrom); }
            if ($this->dateTo) { $query->whereDate('created_at','<=',$this->dateTo); }
        }

        $conversations = $query->orderByDesc('created_at')->paginate(15);
        $organizations = Organization::orderBy('name')->get();
        $usageByConversation=$this->conversationUsage(array_merge($conversations->items(),[$this->modalConversation]));

        return view('livewire.admin.chat-history-manager', compact('conversations','organizations','usageByConversation'))
            ->layout('layouts.admin');
    }
}
