<?php

namespace App\Livewire\Customer;

use App\Models\PersonalAssistantItem;
use App\Services\AiAgentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class AssistantMemoryManager extends Component
{
    public function boot(): void
    {
        abort_if(session()->has('impersonator_id'),403,'Private assistant is unavailable during administrator impersonation.');
    }

    public string $search = '';
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $memoryType = 'memory_qa';
    public string $question = '';
    public string $answer = '';
    public string $keywords = '';
    public bool $isActive = true;

    protected array $rules = [
        'memoryType' => 'required|in:memory_qa,memory_label,note',
        'question' => 'required|string|min:3|max:255',
        'answer' => 'required|string|min:3|max:10000',
        'keywords' => 'nullable|string|max:1000',
        'isActive' => 'boolean',
    ];

    public function getMemoriesProperty()
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $query = PersonalAssistantItem::query()
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->whereIn('type', ['memory_qa', 'memory_label', 'note'])
            ->latest();

        $items = $query->get();

        if (trim($this->search) === '') {
            return $items;
        }

        $needle = mb_strtolower(trim($this->search));

        return $items->filter(function (PersonalAssistantItem $item) use ($needle) {
            $title = mb_strtolower((string) ($item->title ?? ''));
            $content = mb_strtolower((string) ($item->content ?? ''));
            $keywords = collect((array) data_get($item->meta, 'keywords', []))
                ->map(fn ($word) => mb_strtolower(trim((string) $word)))
                ->filter(fn ($word) => $word !== '');

            if (str_contains($title, $needle) || str_contains($content, $needle)) {
                return true;
            }

            foreach ($keywords as $keyword) {
                if (str_contains($keyword, $needle) || str_contains($needle, $keyword)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    public function toggleForm(): void
    {
        $this->showForm = !$this->showForm;

        if (!$this->showForm) {
            $this->resetForm();
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->memoryType = 'memory_qa';
        $this->question = '';
        $this->answer = '';
        $this->keywords = '';
        $this->isActive = true;
    }

    public function create(): void
    {
        $this->validate();

        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::create([
            'user_id' => $user->id,
            'organization_id' => $organization?->id,
            'type' => $this->memoryType,
            'title' => trim($this->question),
            'content' => trim($this->answer),
            'status' => $this->isActive ? 'active' : 'inactive',
            'meta' => [
                'memory' => true,
                'memory_type' => $this->memoryType,
                'keywords' => $this->parseKeywords($this->keywords),
                'is_active' => $this->isActive,
                'created_via' => 'memory_manager',
            ],
        ]);

        $this->syncPersonalItemToVector($item);

        session()->flash('message', 'Extended memory entry added successfully.');
        $this->resetForm();
        $this->showForm = false;
    }

    public function edit(int $itemId): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $itemId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->whereIn('type', ['memory_qa', 'memory_label', 'note'])
            ->first();

        if (!$item) {
            session()->flash('error', 'Memory entry not found.');
            return;
        }

        $this->editingId = $item->id;
        $this->memoryType = $item->type;
        $this->question = (string) ($item->title ?? '');
        $this->answer = (string) ($item->content ?? '');
        $this->keywords = collect((array) data_get($item->meta, 'keywords', []))
            ->filter(fn ($tag) => trim((string) $tag) !== '')
            ->implode(', ');
        $this->isActive = (string) ($item->status ?? 'active') !== 'inactive';
        $this->showForm = true;
    }

    public function update(): void
    {
        if (!$this->editingId) {
            return;
        }

        $this->validate();

        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $this->editingId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->whereIn('type', ['memory_qa', 'memory_label', 'note'])
            ->first();

        if (!$item) {
            session()->flash('error', 'Memory entry not found for update.');
            $this->resetForm();
            return;
        }

        $meta = is_array($item->meta) ? $item->meta : [];
        $meta['memory'] = true;
        $meta['memory_type'] = $this->memoryType;
        $meta['keywords'] = $this->parseKeywords($this->keywords);
        $meta['is_active'] = $this->isActive;
        $meta['updated_via'] = 'memory_manager';

        $item->update([
            'type' => $this->memoryType,
            'title' => trim($this->question),
            'content' => trim($this->answer),
            'status' => $this->isActive ? 'active' : 'inactive',
            'meta' => $meta,
        ]);

        $this->syncPersonalItemToVector($item->fresh());

        session()->flash('message', 'Extended memory entry updated successfully.');
        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $itemId): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $itemId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->whereIn('type', ['memory_qa', 'memory_label', 'note'])
            ->first();

        if (!$item) {
            session()->flash('error', 'Memory entry not found for deletion.');
            return;
        }

        $itemIdValue = (int) $item->id;
        $item->delete();
        $this->deletePersonalItemFromVector($itemIdValue);

        session()->flash('message', 'Extended memory entry deleted successfully.');
    }

    private function parseKeywords(string $raw): array
    {
        return collect(preg_split('/[\r\n,]+/', $raw) ?: [])
            ->map(fn ($tag) => mb_strtolower(trim((string) $tag)))
            ->filter(fn ($tag) => $tag !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function syncPersonalItemToVector(PersonalAssistantItem $item): void
    {
        app(\App\Services\PrivatePersonalVector::class)->sync($item);
    }

    private function deletePersonalItemFromVector(int $itemId): void
    {
        if (Auth::id()) app(\App\Services\PrivatePersonalVector::class)->delete((int)Auth::id(),$itemId);
    }

    public function render()
    {
        return view('livewire.customer.assistant-memory-manager')->layout('layouts.customer', [
            'title' => 'Extended Memory',
        ]);
    }
}
