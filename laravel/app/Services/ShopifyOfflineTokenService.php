<?php

namespace App\Services;

use App\Models\Integration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShopifyOfflineTokenService
{
    /** Serialize updates per integration; never allow two workers to rotate the same refresh token. */
    public function accessToken(Integration $integration): string
    {
        if ($integration->provider !== 'shopify') {
            throw new RuntimeException('Not a Shopify integration.');
        }

        return DB::transaction(function () use ($integration) {
            $current = Integration::whereKey($integration->id)->lockForUpdate()->firstOrFail();
            if (!$current->refresh_token) {
                if (!$current->access_token) {
                    throw new RuntimeException('Shopify authorization required.');
                }
                return $current->access_token; // Legacy installations, until deliberately migrated.
            }
            if ($current->access_token_expires_at && $current->access_token_expires_at->isAfter(now()->addMinutes(5))) {
                return $current->access_token;
            }
            if (!$current->refresh_token_expires_at || $current->refresh_token_expires_at->isPast()) {
                Log::warning('Shopify refresh token expired; merchant authorization needed', ['integration_id' => $current->id]);
                throw new RuntimeException('Shopify authorization required (refresh expired).');
            }
            $response = Http::asForm()->timeout(20)->post("https://{$current->shop}/admin/oauth/access_token", [
                'grant_type' => 'refresh_token',
                'client_id' => config('services.shopify.key'),
                'client_secret' => config('services.shopify.secret'),
                'refresh_token' => $current->refresh_token,
            ]);
            if (!$response->successful()) {
                Log::warning('Shopify offline token refresh rejected', ['integration_id' => $current->id, 'status' => $response->status()]);
                throw new RuntimeException('Shopify refresh failed; retry or merchant authorization required.');
            }
            $this->persistPair($current, $response->json());
            return $current->access_token;
        }, 3);
    }

    public function persistPair(Integration $integration, array $data): void
    {
        if (empty($data['access_token']) || empty($data['refresh_token']) || empty($data['expires_in']) || empty($data['refresh_token_expires_in'])) {
            throw new RuntimeException('Invalid Shopify offline token response (missing refresh metadata).');
        }
        $integration->forceFill([
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'],
            'access_token_expires_at' => now()->addSeconds((int) $data['expires_in']),
            'refresh_token_expires_at' => now()->addSeconds((int) $data['refresh_token_expires_in']),
        ])->save();
    }

    /** Converts one existing non-expiring token; Shopify invalidates the old token immediately. */
    public function migrate(Integration $integration): void
    {
        DB::transaction(function () use ($integration) {
            $current = Integration::whereKey($integration->id)->lockForUpdate()->firstOrFail();
            if ($current->refresh_token || !$current->access_token) {
                return;
            }
            if (!preg_match('/^[a-z0-9][a-z0-9.-]*\.myshopify\.com$/i', $current->shop ?? '')) {
                throw new RuntimeException('Invalid Shopify shop domain.');
            }
            $response = Http::asForm()->timeout(25)->post("https://{$current->shop}/admin/oauth/access_token", [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:token-exchange',
                'client_id' => config('services.shopify.key'),
                'client_secret' => config('services.shopify.secret'),
                'subject_token' => $current->access_token,
                'subject_token_type' => 'urn:shopify:params:oauth:token-type:offline-access-token',
                'requested_token_type' => 'urn:shopify:params:oauth:token-type:offline-access-token',
                'expiring' => '1',
            ]);
            if (!$response->successful()) {
                Log::warning('Shopify legacy offline token migration failed', ['integration_id' => $current->id, 'status' => $response->status()]);
                throw new RuntimeException('Shopify rejected legacy token migration (HTTP '.$response->status().').');
            }
            $this->persistPair($current, $response->json());
        }, 3);
    }
}
