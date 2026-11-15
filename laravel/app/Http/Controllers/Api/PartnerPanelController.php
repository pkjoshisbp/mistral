<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationFaq;
use App\Models\ChatConversation;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ChatMessage;
use App\Services\ConversationOwnershipService;
use App\Services\AgentReplyVisitorNotificationService;
use App\Services\AiAgentService;
use Illuminate\Support\Facades\Log;

class PartnerPanelController extends Controller
{
    private function organization(Request $request, string $slug): Organization
    {
        $org = Organization::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $token = $request->bearerToken() ?: $request->header('X-Api-Token');
        abort_unless($org->api_token && $token && hash_equals((string)$org->api_token, (string)$token), 401);
        return $org;
    }

    public function overview(Request $request, string $slug)
    {
        $org = $this->organization($request, $slug);
        $base = ChatConversation::where('organization_id', $org->id);
        return response()->json(['organization' => ['name' => $org->name, 'slug' => $org->slug],
            'conversations' => (clone $base)->count(),
            'escalated' => (clone $base)->where('agent_status','escalation_requested')->count(),
            'agent_active' => (clone $base)->where('agent_status','agent_active')->count(),
            'ai_active' => (clone $base)->where('agent_status','ai_active')->count(),
            'closed' => (clone $base)->where('agent_status','closed')->count(),
            'active_faqs' => OrganizationFaq::where('organization_id',$org->id)->where('is_active',true)->count()]);
    }

    public function conversations(Request $request, string $slug)
    {
        $org = $this->organization($request, $slug);
        $status = $request->query('status');
        $q = ChatConversation::where('organization_id', $org->id)
            ->select(['id','conversation_id','visitor_name','visitor_email','agent_status','assigned_agent_id','last_activity_at','created_at'])
            ->orderByDesc('last_activity_at');
        if (in_array($status, ['escalation_requested','agent_active','ai_active','closed'], true)) {
            $q->where('agent_status',$status);
        }
        return response()->json($q->paginate(20));
    }

    public function messages(Request $request, string $slug, int $id)
    {
        $org = $this->organization($request, $slug);
        $chat = ChatConversation::where('organization_id',$org->id)->findOrFail($id);
        return response()->json(['conversation' => $chat->only('id','agent_status','visitor_name','assigned_agent_id'),
            'messages' => $chat->messages()->where('is_internal',false)->get(['id','sender_type','sender_name','message','sent_at'])]);
    }

    public function faqs(Request $request, string $slug)
    {
        $org = $this->organization($request, $slug);
        return response()->json(OrganizationFaq::where('organization_id',$org->id)
            ->orderBy('sort_order')->paginate(30, ['id','question','answer','category','keywords','is_active']));
    }

    public function settings(Request $request, string $slug)
    {
        $org = $this->organization($request, $slug);
        $s = $org->settings ?? [];
        return response()->json(['organization' => $org->name,
            'widget_position' => $s['widget_position'] ?? 'bottom-right',
            'primary_color' => $s['primary_color'] ?? '#007bff',
            'welcome_message' => $s['welcome_message'] ?? '',
            'widget_enabled' => $s['widget_enabled'] ?? true]);
    }

    private function agent(Request $request, Organization $org): User
    {
        $validated = $request->validate(['agent_email' => 'required|email|max:255']);
        $email = $validated['agent_email'];
        $user = User::where('email', $email)->first();
        abort_unless($user && (
            (int)$user->organization_id === (int)$org->id
            || $user->organizations()->whereKey($org->id)->exists()
        ), 403, 'Staff email must belong to this organization.');
        return $user;
    }

    private function audit(Request $request, Organization $org, string $action, array $details = []): void
    {
        Log::info('Partner administration action', [
            'organization_id' => $org->id, 'action' => $action,
            'agent_email' => $request->input('agent_email'), 'ip' => $request->ip(),
            'details' => $details,
        ]);
    }

    public function conversationAction(Request $request, string $slug, int $id, string $action)
    {
        $org = $this->organization($request, $slug);
        abort_unless(in_array($action, ['claim', 'release', 'reply', 'close'], true), 404);
        $agent = $this->agent($request, $org);
        $chat = ChatConversation::where('organization_id', $org->id)->findOrFail($id);
        $ownership = app(ConversationOwnershipService::class);
        if ($action === 'claim') {
            abort_unless($ownership->claim($chat, $agent->id), 409, 'Conversation assigned to another agent.');
        } elseif ($action === 'release') {
            abort_unless($ownership->release($chat, $agent->id), 409, 'Only the assigned agent can release this chat.');
        } elseif ($action === 'reply') {
            $body = $request->validate(['message' => 'required|string|min:1|max:10000']);
            abort_unless($ownership->claim($chat, $agent->id), 409, 'Conversation assigned to another agent.');
            $reply = ChatMessage::create([
                'conversation_id' => $chat->id, 'sender_type' => 'agent',
                'sender_name' => $agent->name, 'message' => trim($body['message']),
                'sent_at' => now(), 'metadata' => ['agent_user_id' => $agent->id],
            ]);
            app(AgentReplyVisitorNotificationService::class)->notify($chat, $reply);
            $ownership->broadcastState($chat);
        } else {
            abort_unless((int)$chat->assigned_agent_id === (int)$agent->id, 409, 'Only the owner can close this chat.');
            $chat->update(['status'=>'closed','agent_status'=>'closed','closed_at'=>now(),'last_activity_at'=>now()]);
            $ownership->broadcastState($chat);
        }
        $this->audit($request, $org, 'conversation.'.$action, ['conversation_id'=>$chat->id]);
        return response()->json(['ok'=>true, 'agent_status'=>$chat->fresh()->agent_status]);
    }

    private function syncFaq(Organization $org, OrganizationFaq $faq): void
    {
        $content = trim((string)$faq->plain_text_with_links);
        if ($content === '') return;
        $result = app(AiAgentService::class)->storeDataToQdrant($org->slug, 'faq', [[
            'id'=>'faq_'.$faq->id, 'title'=>$faq->question,'content'=>$content,
            'category'=>$faq->category ?: 'general', 'keywords'=>$faq->keywords,
            'search_keywords'=>$faq->keywords, 'metadata'=>['table_id'=>$faq->id,'updated_at'=>$faq->updated_at->toISOString()],
        ]]);
        if (empty($result['success'])) Log::warning('Partner FAQ Qdrant sync failed', ['faq_id'=>$faq->id]);
    }

    public function saveFaq(Request $request, string $slug, ?int $id = null)
    {
        $org = $this->organization($request, $slug);
        $this->agent($request, $org);
        $data = $request->validate([
            'question'=>'required|string|min:3|max:1000',
            'answer'=>'required|string|min:3',
            'category'=>'nullable|string|max:150',
            'keywords'=>'nullable|string|max:2000',
            'is_active'=>'sometimes|boolean',
        ]);
        $faq = $id
            ? OrganizationFaq::where('organization_id',$org->id)->findOrFail($id)
            : new OrganizationFaq(['organization_id'=>$org->id]);
        $faq->fill($data);
        $faq->save();
        $this->syncFaq($org,$faq);
        $this->audit($request,$org,$id ? 'faq.update' : 'faq.create',['faq_id'=>$faq->id]);
        return response()->json(['ok'=>true,'id'=>$faq->id], $id ? 200 : 201);
    }

    public function deleteFaq(Request $request, string $slug, int $id)
    {
        $org=$this->organization($request,$slug);
        $this->agent($request,$org);
        $faq=OrganizationFaq::where('organization_id',$org->id)->findOrFail($id);
        $faq->delete();
        try {
            app(AiAgentService::class)->deleteDataFromQdrant($org->slug, 'faq_'.$id);
        } catch (\Throwable $e) {
            Log::warning('Partner FAQ vector delete failed',['faq_id'=>$id,'error'=>$e->getMessage()]);
        }
        $this->audit($request,$org,'faq.delete',['faq_id'=>$id]);
        return response()->json(['ok'=>true]);
    }

    public function updateSettings(Request $request, string $slug)
    {
        $org=$this->organization($request,$slug);
        $this->agent($request,$org);
        $data=$request->validate([
            'widget_position'=>'sometimes|in:bottom-left,bottom-right,top-left,top-right',
            'primary_color'=>'sometimes|regex:/^#[0-9a-fA-F]{6}$/',
            'welcome_message'=>'sometimes|string|max:1000',
            'widget_enabled'=>'sometimes|boolean',
        ]);
        $org->settings=array_merge($org->settings ?? [],$data);
        $org->save();
        $this->audit($request,$org,'settings.update',['fields'=>array_keys($data)]);
        return $this->settings($request,$slug);
    }

}
