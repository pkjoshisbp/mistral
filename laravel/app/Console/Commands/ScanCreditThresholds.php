<?php

namespace App\Console\Commands;

use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use App\Models\UserCredit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ScanCreditThresholds extends Command
{
    protected $signature = 'credits:scan-thresholds {--dry-run : List qualifying organizations without sending mail}';
    protected $description = 'Scan organization credit balances for 25%, 10% and exhausted notifications';

    public function handle(): int
    {
        $controller = app(WidgetController::class);
        $checked = 0;
        $flagged = 0;
        Organization::where('is_active', true)->chunkById(100, function ($organizations) use ($controller, &$checked, &$flagged) {
            foreach ($organizations as $org) {
                $checked++;
                $user = $org->users()->where('role', 'admin')->first()
                    ?: $org->legacyUsers()->where('role', 'admin')->first()
                    ?: $org->legacyUsers()->first()
                    ?: $org->users()->first();
                if (!$user) {
                    Log::warning('Credit threshold scan: missing organization billing owner', ['organization_id' => $org->id]);
                    continue;
                }
                $credit = UserCredit::getOrCreateForUser($user->id);
                $balance = $credit->getUsableCreditBalance();
                $subscription = $user->activeSubscription;
                $total = $subscription && $subscription->subscriptionPlan
                    ? (float) $subscription->subscriptionPlan->token_cap
                    : (float) $credit->total_purchased;
                $remaining = $subscription && $subscription->subscriptionPlan
                    ? (float) $subscription->remaining_tokens
                    : $balance;
                if ($total <= 0 || ($remaining / $total) > 0.25) continue;
                $flagged++;
                $this->line("{$org->id} {$org->name}: " . round(100 * $remaining / $total, 2) . '% remaining');
                if (!$this->option('dry-run')) {
                    $controller->notifyLowCreditBalance($org, $user, $balance, $subscription);
                }
            }
        });
        $this->info("Scanned {$checked} organizations; {$flagged} below threshold.");
        return self::SUCCESS;
    }
}
