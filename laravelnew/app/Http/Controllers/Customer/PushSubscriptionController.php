<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        ]);

        $subscription = $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['public_key'],
            $data['auth_token'],
            $data['content_encoding'] ?? 'aes128gcm'
        );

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
