<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Analytics;
use App\Models\Organization;
use App\Models\Lead;
use Carbon\Carbon;

class AnalyticsDashboard extends Component
{
    public $selectedOrganization = '';
    public $period = 'today';
    public $startDateInput = '';
    public $endDateInput = '';
    public $analytics = [];
    public $metrics = [];

    protected $queryString = ['selectedOrganization', 'period'];

    public function mount()
    {
        $this->loadAnalytics();
    }

    public function updatedSelectedOrganization()
    {
        $this->loadAnalytics();
    }

    public function updatedPeriod()
    {
        $this->loadAnalytics();
    }

    public function updatedStartDateInput() { if ($this->period === 'custom') $this->loadAnalytics(); }
    public function updatedEndDateInput() { if ($this->period === 'custom') $this->loadAnalytics(); }

    protected function dateWindow(): ?array
    {
        if ($this->period === 'custom') {
            if (!$this->startDateInput || !$this->endDateInput) return null;
            try {
                $start = Carbon::createFromFormat('!Y-m-d', $this->startDateInput);
                $end = Carbon::createFromFormat('!Y-m-d', $this->endDateInput);
                if ($start->gt($end)) return null;
                return [$start->startOfDay(), $end->endOfDay()];
            } catch (\Throwable $e) { return null; }
        }
        if ($this->period === 'today') return [Carbon::today(), Carbon::today()->endOfDay()];
        if ($this->period === 'yesterday') return [Carbon::yesterday(), Carbon::yesterday()->endOfDay()];
        if (!in_array((string) $this->period, ['7', '30', '90'], true)) return null;
        return [Carbon::today()->subDays((int) $this->period - 1), Carbon::today()->endOfDay()];
    }

    #[On('analytics-updated')]
    public function refreshOnAnalyticsEvent($organizationId): void
    {
        if ((int) $organizationId === (int) ($this->selectedOrganization)) $this->loadAnalytics();
    }

    public function loadAnalytics()
    {
        if (!$this->selectedOrganization) {
            $this->analytics = [];
            $this->metrics = [];
            return;
        }

        $window = $this->dateWindow();
        if (!$window) {
            $this->analytics = [];
            $this->metrics = [];
            return;
        }
        [$startDate, $endDate] = $window;

        // Get analytics data
        $analyticsData = Analytics::where('organization_id', $this->selectedOrganization)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate metrics
        $this->metrics = [
            'total_page_views' => $analyticsData->where('event_type', 'page_view')->count(),
            'unique_visitors' => $analyticsData->where('event_type', 'page_view')->pluck('visitor_id')->unique()->count(),
            'total_sessions' => $analyticsData->pluck('session_id')->unique()->count(),
            'widget_interactions' => $analyticsData->whereIn('event_type', ['widget_open', 'chat_message'])->count(),
            'avg_time_on_page' => round($analyticsData->where('event_type', 'page_view')->avg('time_on_page') ?? 0, 2),
            'intent_events' => $analyticsData->where('event_type', 'intent_detected')->count(),
            'unanswered_questions' => $analyticsData->where('event_type', 'unanswered_question')->count()
        ];

        // Lead conversion funnel
        $leadData = Lead::where('organization_id', $this->selectedOrganization)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $totalLeads = $leadData->count();
        $qualifiedLeads = $leadData->where('status', 'qualified')->count();
        $newLeads = $leadData->where('status', 'new')->count();
        $chatMessages = $analyticsData->where('event_type', 'chat_message')->count();

        $this->analytics['lead_funnel'] = [
            'chat_messages' => $chatMessages,
            'leads' => $totalLeads,
            'new_leads' => $newLeads,
            'qualified_leads' => $qualifiedLeads,
            'lead_capture_rate' => $chatMessages > 0 ? round(($totalLeads / $chatMessages) * 100, 2) : 0,
            'qualification_rate' => $totalLeads > 0 ? round(($qualifiedLeads / $totalLeads) * 100, 2) : 0,
        ];

        // Intent distribution
        $intentEvents = $analyticsData->where('event_type', 'intent_detected');
        $this->analytics['intent_distribution'] = $intentEvents->groupBy(function ($item) {
                return $item->event_data['intent'] ?? 'unknown';
            })
            ->map(function ($group, $intent) {
                $avgConfidence = $group->average(function ($item) {
                    return (float) ($item->event_data['confidence'] ?? 0);
                });
                return [
                    'intent' => $intent,
                    'count' => $group->count(),
                    'avg_confidence' => round($avgConfidence, 2)
                ];
            })
            ->sortByDesc('count')
            ->values();

        // Unanswered question tracker
        $unansweredEvents = $analyticsData->where('event_type', 'unanswered_question');
        $this->analytics['unanswered_questions'] = $unansweredEvents->groupBy(function ($item) {
                return $item->event_data['message'] ?? 'Unknown question';
            })
            ->map(function ($group, $question) {
                return [
                    'question' => $question,
                    'count' => $group->count(),
                    'last_seen' => $group->max('created_at')
                ];
            })
            ->sortByDesc('count')
            ->take(10)
            ->values();

        // Top pages
        $this->analytics['top_pages'] = $analyticsData->where('event_type', 'page_view')
            ->groupBy('page_url')
            ->map(function ($group) {
                return [
                    'url' => $group->first()->page_url,
                    'title' => $group->first()->page_title,
                    'views' => $group->count(),
                    'unique_visitors' => $group->pluck('visitor_id')->unique()->count()
                ];
            })
            ->sortByDesc('views')
            ->take(10)
            ->values();

        // Traffic by country
        $this->analytics['traffic_by_country'] = $analyticsData->where('event_type', 'page_view')
            ->whereNotNull('country')
            ->groupBy('country')
            ->map(function ($group) {
                return [
                    'country' => $group->first()->country,
                    'visitors' => $group->pluck('visitor_id')->unique()->count(),
                    'views' => $group->count()
                ];
            })
            ->sortByDesc('visitors')
            ->take(10)
            ->values();

        // Recent activity
        $this->analytics['recent_activity'] = $analyticsData->take(50)->map(function ($item) {
            return [
                'time' => $item->created_at->format('M j, H:i'),
                'event_type' => $item->event_type,
                'page_url' => $item->page_url,
                'country' => $item->country,
                'visitor_id' => substr($item->visitor_id, -8)
            ];
        });

        // Daily stats for the period
        $this->analytics['daily_stats'] = Analytics::where('organization_id', $this->selectedOrganization)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, 
                        COUNT(*) as total_events,
                        COUNT(CASE WHEN event_type = "page_view" THEN 1 END) as page_views,
                        COUNT(DISTINCT visitor_id) as unique_visitors')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');
    }

    public function getOrganizationsProperty()
    {
        return Organization::orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.admin.analytics-dashboard')
            ->layout('layouts.admin');
    }
}
