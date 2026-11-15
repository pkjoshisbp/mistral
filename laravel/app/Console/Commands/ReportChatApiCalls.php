<?php

namespace App\Console\Commands;

use App\Models\TokenUsageLog;
use Illuminate\Console\Command;

class ReportChatApiCalls extends Command
{
    protected $signature = 'usage:chat-api-calls {--org= : Organization ID} {--date= : Date YYYY-MM-DD}';
    protected $description = 'Break down recorded provider calls by organization and session with token totals';

    public function handle(): int
    {
        $query = TokenUsageLog::query()->orderBy('organization_id')->orderBy('session_id')->orderBy('used_at');
        if ($this->option('org')) $query->where('organization_id', (int) $this->option('org'));
        if ($this->option('date')) $query->whereDate('used_at', $this->option('date'));
        else $query->whereDate('used_at', now()->toDateString());
        $rows = $query->get();
        $groups = $rows->groupBy(fn ($row) => $row->organization_id . '|' . $row->session_id);
        foreach ($groups as $key => $calls) {
            $this->line($key . ' | calls=' . $calls->count() . ' | tokens=' . $calls->sum('tokens_used'));
            foreach ($calls as $call) {
                $this->line('  ' . $call->used_at . ' | ' . $call->endpoint_type . ' | ' . $call->tokens_used . ' tokens | ' . $call->model);
            }
        }
        $this->info('Total: ' . $rows->count() . ' calls; ' . $rows->sum('tokens_used') . ' tokens.');
        return self::SUCCESS;
    }
}
