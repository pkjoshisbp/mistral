<?php

namespace App\Livewire\Customer;

use App\Models\PersonalAssistantItem;
use App\Services\AiAgentService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PersonalAssistantWidget extends Component
{
    public function boot(): void
    {
        abort_if(session()->has('impersonator_id'),403,'Private assistant is unavailable during administrator impersonation.');
    }

    public string $message = '';
    public string $reply = '';
    public array $history = [];

    protected array $rules = [
        'message' => 'required|string|min:2|max:500',
    ];

    public function ask(): void
    {
        $this->validate();

        $user = Auth::user();
        $organization = $user?->primaryOrganization();
        $query = trim($this->message);

        $response = $this->findMemoryAnswer($query, (int) $user->id, $organization?->id);
        $this->reply = $response;

        $this->history[] = [
            'question' => $query,
            'answer' => $response,
            'at' => now()->toDateTimeString(),
        ];

        $this->history = array_slice($this->history, -20);
        $this->message = '';
    }

    private function findMemoryAnswer(string $query, int $userId, ?int $organizationId): string
    {
        return app(\App\Services\PersonalMemorySearch::class)->reply($query, $userId, $organizationId);
    }

    public function render()
    {
        return view('livewire.customer.personal-assistant-widget')->layout('layouts.customer', [
            'title' => 'Personal Assistant Widget',
        ]);
    }
}
