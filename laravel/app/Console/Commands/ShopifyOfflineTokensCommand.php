<?php

namespace App\Console\Commands;

use App\Models\Integration;
use App\Services\ShopifyOfflineTokenService;
use Illuminate\Console\Command;

class ShopifyOfflineTokensCommand extends Command
{
    protected $signature = 'shopify:offline-tokens {action : status|migrate|refresh} {--id= : Only one integration ID} {--all : Explicitly permit migrations of all active integrations}';
    protected $description = 'Audit, safely migrate, or refresh Shopify offline tokens';

    public function handle(ShopifyOfflineTokenService $tokens): int
    {
        $action = $this->argument('action');
        if (!in_array($action, ['status', 'migrate', 'refresh'], true)) {
            $this->error('Choose status, migrate or refresh.');
            return self::FAILURE;
        }
        if ($action === 'migrate' && !$this->option('id') && !$this->option('all')) {
            $this->error('Provide --id=ID for one-store migration or --all for all stores.');
            return self::FAILURE;
        }
        $integrations = Integration::where('provider', 'shopify')->where('active', true)
            ->when($this->option('id'), fn ($q) => $q->whereKey((int) $this->option('id')))
            ->orderBy('id')->get();
        $counts = ['legacy' => 0, 'expiring' => 0, 'missing' => 0, 'succeeded' => 0, 'failed' => 0];
        foreach ($integrations as $integration) {
            $status = $integration->refresh_token ? 'expiring' : ($integration->access_token ? 'legacy' : 'missing');
            $counts[$status]++;
            if ($action === 'status') {
                $this->line("#{$integration->id} {$integration->shop} {$status}");
                continue;
            }
            if ($action === 'migrate' && $status !== 'legacy') continue;
            if ($action === 'refresh' && $status !== 'expiring') continue;
            try {
                if ($action === 'migrate') $tokens->migrate($integration);
                else $tokens->accessToken($integration);
                $counts['succeeded']++;
                $this->info("#{$integration->id} {$integration->shop}: {$action} success");
            } catch (\Throwable $e) {
                $counts['failed']++;
                $this->warn("#{$integration->id} {$integration->shop}: {$action} failed ({$e->getMessage()})");
            }
        }
        $this->line(json_encode($counts));
        return $counts['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
