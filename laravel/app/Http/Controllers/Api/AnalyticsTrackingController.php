<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Analytics;
use App\Models\Organization;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AnalyticsTrackingController extends Controller
{
    public function track(Request $request)
    {
        try {
            $input = $request->all();
            if (!isset($input['organization_id']) && isset($input['org_id'])) {
                $input['organization_id'] = $input['org_id'];
            }
            if (!isset($input['organization_id']) && isset($input['org_slug'])) {
                $org = Organization::where('slug', $input['org_slug'])->first();
                if ($org) {
                    $input['organization_id'] = $org->id;
                }
            }
            if (isset($input['organization_id']) && !is_numeric($input['organization_id'])) {
                $org = Organization::where('slug', $input['organization_id'])->first();
                if ($org) {
                    $input['organization_id'] = $org->id;
                }
            }
            if (!isset($input['page_url'])) {
                $input['page_url'] = $request->header('referer') ?? config('app.url');
            }
            if (!isset($input['timestamp'])) {
                $input['timestamp'] = now()->toISOString();
            }
            if (!isset($input['time_on_page']) || !is_numeric($input['time_on_page'])) {
                $input['time_on_page'] = 0;
            }

            if (isset($input['event_data']) && is_string($input['event_data'])) {
                $decoded = json_decode($input['event_data'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $input['event_data'] = $decoded;
                } else {
                    $input['event_data'] = ['raw' => $input['event_data']];
                }
            }

            $validator = validator($input, [
                'organization_id' => 'required|exists:organizations,id',
                'event_type' => 'required|string|in:page_view,widget_open,chat_message,widget_close,unanswered_question,widget_expand,widget_minimize,widget_load',
                'page_url' => 'nullable|string',
                'page_title' => 'nullable|string',
                'referrer' => 'nullable|string',
                'user_agent' => 'nullable|string',
                'country' => 'nullable|string',
                'region' => 'nullable|string',
                'city' => 'nullable|string',
                'event_data' => 'nullable|array',
                'timestamp' => 'required|date',
                'time_on_page' => 'nullable|numeric|min:0'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $validated = $validator->validated();

            // Generate or get visitor ID from session/cookie
            $visitorId = $this->getVisitorId($request);
            $sessionId = $this->getSessionId($request);

            // Get IP and location data
            $locationData = app(LocationService::class)->getRequestLocation($request, [
                'country' => $validated['country'] ?? null,
                'region' => $validated['region'] ?? null,
                'city' => $validated['city'] ?? null,
            ]);
            $ipAddress = $locationData['ip'] ?? $request->ip();

            $pageUrl = Str::limit((string) ($validated['page_url'] ?? config('app.url')), 4000, '');
            $pageTitle = Str::limit((string) ($validated['page_title'] ?? ''), 1000, '');
            $referrer = Str::limit((string) ($validated['referrer'] ?? ''), 4000, '');
            $userAgent = Str::limit((string) ($validated['user_agent'] ?? $request->userAgent() ?? ''), 1000, '');

            // Create analytics record
            Analytics::create([
                'organization_id' => $validated['organization_id'],
                'visitor_id' => $visitorId,
                'session_id' => $sessionId,
                'event_type' => $validated['event_type'],
                'page_url' => $pageUrl,
                'page_title' => $pageTitle,
                'referrer' => $referrer,
                'user_agent' => $userAgent,
                'ip_address' => $ipAddress,
                'country' => $locationData['country'] ?? null,
                'region' => $locationData['region'] ?? null,
                'city' => $locationData['city'] ?? null,
                'event_data' => $validated['event_data'] ?? null,
                'time_on_page' => (int) ($validated['time_on_page'] ?? 0),
                'created_at' => $validated['timestamp']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Event tracked successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Analytics tracking error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to track event'
            ], 500);
        }
    }

    private function getVisitorId(Request $request)
    {
        // Try to get visitor ID from cookie or generate new one
        $visitorId = $request->cookie('ai_chat_visitor_id');
        
        if (!$visitorId) {
            $visitorId = Str::uuid()->toString();
            
            // Set cookie for 30 days
            cookie()->queue('ai_chat_visitor_id', $visitorId, 60 * 24 * 30);
        }

        return $visitorId;
    }

    private function getSessionId(Request $request)
    {
        // Try to get session ID from cookie or generate new one
        $sessionId = $request->cookie('ai_chat_session_id');
        
        if (!$sessionId) {
            $sessionId = Str::uuid()->toString();
            
            // Set cookie for 30 minutes
            cookie()->queue('ai_chat_session_id', $sessionId, 30);
        }

        return $sessionId;
    }

    private function calculateTimeOnPage(Request $request)
    {
        // For now, return null. This would need to be calculated on the frontend
        // and sent with subsequent requests
        return null;
    }
}
