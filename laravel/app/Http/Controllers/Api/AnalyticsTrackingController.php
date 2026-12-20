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
        // Compatibility endpoint for cached widgets. Visitor analytics is retired.
        return response()->json(['success' => true, 'message' => 'Analytics disabled']);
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
