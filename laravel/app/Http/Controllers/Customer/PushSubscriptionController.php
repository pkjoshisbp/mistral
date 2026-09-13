<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'public_key' => ['required', 'string', 'max:255'],
            'auth_token' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aesgcm,aes128gcm'],
            'device_key' => ['nullable', 'string', 'max:64'],
        ]);

        $prunedSubscriptions = 0;
        $subscription = DB::transaction(function () use ($request, $data, &$prunedSubscriptions) {
            $user = $request->user();
            $subscription = $user->updatePushSubscription(
                $data['endpoint'],
                $data['public_key'],
                $data['auth_token'],
                $data['content_encoding'] ?? 'aes128gcm'
            );

            if (! empty($data['device_key'])) {
                $subscription->forceFill(['device_key' => $data['device_key']])->save();

                $prunedSubscriptions = $user->pushSubscriptions()
                    ->where($subscription->getKeyName(), '!=', $subscription->getKey())
                    ->where(function ($query) use ($data) {
                        $query->where('device_key', $data['device_key'])
                            // Subscriptions saved before device keys were introduced
                            // cannot be matched reliably and may still target this browser.
                            ->orWhereNull('device_key');
                    })
                    ->delete();
            }

            return $subscription;
        });

        $organization = $request->user()->primaryOrganization();
        if ($organization) {
            $settings = $organization->settings ?? [];
            $settings['notify_new_chat_enabled'] = true;
            $organization->update(['settings' => $settings]);
        }

        Log::info('Web push subscription saved', [
            'user_id' => $request->user()->id,
            'organization_id' => $organization?->id,
            'subscription_id' => $subscription->id,
            'content_encoding' => $subscription->content_encoding,
            'pruned_subscription_count' => $prunedSubscriptions,
        ]);

        return response()->json(['subscribed' => true]);
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
        ]);

        $request->user()->deletePushSubscription($data['endpoint']);

        Log::info('Web push subscription deleted', ['user_id' => $request->user()->id]);

        return response()->noContent();
    }
}
