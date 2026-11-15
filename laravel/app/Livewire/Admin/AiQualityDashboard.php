<?php

namespace App\Livewire\Admin;

use App\Services\AiQualityReviewService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class AiQualityDashboard extends Component
{
    use WithPagination;

    public string $status = 'open';
    public string $organizationId = '';
    public ?string $scanResult = null;

    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedOrganizationId(): void { $this->resetPage(); }

    public function scan(AiQualityReviewService $review): void
    {
        $result = $review->scan(24);
        $this->scanResult = isset($result['error'])
            ? $result['error']
            : "Checked {$result['messages']} AI replies; {$result['flagged']} new review flags.";
        $this->resetPage();
    }

    public function setStatus(int $conversationId, string $status): void
    {
        if (!in_array($status, ['open', 'resolved', 'dismissed'], true)) return;
        $query = DB::table('ai_quality_findings')->where('conversation_id', $conversationId);
        if ($status !== 'open') $query->where('status', 'open');
        $query->update([
            'status' => $status,
            'reviewed_at' => $status === 'open' ? null : now(),
            'updated_at' => now(),
        ]);
    }

    public function render()
    {
        // Each visitor conversation is one review item, regardless of how many
        // messages or heuristics triggered a flag within that conversation.
        $query = DB::table('ai_quality_findings as f')
            ->join('organizations as o', 'o.id', '=', 'f.organization_id')
            ->selectRaw('f.conversation_id, MAX(o.name) as organization_name, COUNT(*) as flag_count, GROUP_CONCAT(DISTINCT f.category ORDER BY f.category SEPARATOR ", ") as categories, MAX(f.created_at) as latest_flag')
            ->groupBy('f.conversation_id');
        if ($this->status !== 'all') $query->where('f.status', $this->status);
        if ($this->organizationId !== '') $query->where('f.organization_id', $this->organizationId);
        $findings = $query->orderByDesc('latest_flag')->paginate(20);
        $organizations = DB::table('organizations')->orderBy('name')->get(['id', 'name']);
        $counts = DB::table('ai_quality_findings')->selectRaw('status, count(distinct conversation_id) as total')->groupBy('status')->pluck('total', 'status');
        return view('livewire.admin.ai-quality-dashboard', compact('findings', 'organizations', 'counts'))->layout('layouts.admin');
    }
}
