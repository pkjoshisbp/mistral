<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Organization;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\OrganizationFaq;
use App\Services\ConversationOwnershipService;
use App\Services\AgentReplyVisitorNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CompanionController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email'=>'required|email', 'password'=>'required|string', 'device_name'=>'required|string|max:100']);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message'=>'Invalid credentials'], 401);
        }
        abort_unless($user->isAdmin() || $user->isCustomer(), 403);
        $organizations = $this->organizations($user);
        abort_if($organizations->isEmpty(), 403, 'No organization access');
        $token = $user->createToken('companion-'.$data['device_name'], ['companion'])->plainTextToken;
        return response()->json(['token'=>$token,'user'=>$user->only('id','name','email'),'organizations'=>$organizations]);
    }

    private function organizations(User $user)
    {
        $ids = $user->organizations()->pluck('organizations.id');
        if ($user->organization_id) $ids->push($user->organization_id);
        return Organization::whereIn('id', $ids->unique())->where('is_active',true)->get(['id','name','slug']);
    }

    private function org(Request $request, int $orgId): Organization
    {
        abort_unless($request->user()?->tokenCan('companion'), 403);
        abort_unless($this->organizations($request->user())->contains('id', $orgId),
            403, 'Organization access denied');
        // The organization selector returns compact records. Fetch the full model
        // before reading or updating JSON settings.
        return Organization::where('is_active', true)->findOrFail($orgId);
    }

    public function me(Request $request)
    {
        abort_unless($request->user()->tokenCan('companion'),403);
        return response()->json(['user'=>$request->user()->only('id','name','email'),
            'organizations'=>$this->organizations($request->user())]);
    }

    public function logout(Request $request)
    {
        abort_unless($request->user()->tokenCan('companion'),403);
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['ok'=>true]);
    }

    public function conversations(Request $request, int $orgId)
    {
        $org = $this->org($request, $orgId);
        $filters = $request->validate([
            'view' => 'sometimes|in:all,live',
            'search' => 'nullable|string|max:150',
            'status' => 'nullable|in:ai_active,agent_active,agent_assigned,escalation_requested,closed',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);
        $query = ChatConversation::where('organization_id', $org->id);
        if (($filters['view'] ?? 'all') === 'live') {
            $query->whereIn('agent_status', ['escalation_requested', 'agent_active', 'agent_assigned']);
        }
        if (!empty($filters['status'])) {
            $query->where('agent_status', $filters['status']);
        }
        if (!empty($filters['from'])) $query->whereDate('created_at', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate('created_at', '<=', $filters['to']);
        if ($term = trim((string)($filters['search'] ?? ''))) {
            $query->where(function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where('visitor_name', 'like', $like)
                  ->orWhere('visitor_email', 'like', $like)
                  ->orWhere('visitor_phone', 'like', $like)
                  ->orWhereHas('messages', fn($messages) => $messages->where('message', 'like', $like));
            });
        }
        return $query->withCount('messages')->orderByDesc('last_activity_at')
            ->orderByDesc('id')->paginate($filters['per_page'] ?? 20, [
                'id','conversation_id','visitor_name','visitor_email','visitor_phone',
                'visitor_location','visitor_country','status','agent_status',
                'assigned_agent_id','last_activity_at','created_at',
            ]);
    }

    public function messages(Request $request, int $orgId, int $id)
    {
        $org=$this->org($request,$orgId);
        $chat=ChatConversation::where('organization_id',$org->id)->findOrFail($id);
        return response()->json(['conversation'=>$chat->only('id','agent_status','assigned_agent_id'),
            'messages'=>$chat->messages()->where('is_internal',false)->get(['id','sender_type','sender_name','message','sent_at'])]);
    }

    public function overview(Request $request, int $orgId)
    {
        $org=$this->org($request,$orgId);
        $query=ChatConversation::where('organization_id',$org->id);
        return response()->json([
            'organization'=>$org->only('id','name','slug'),
            'conversations'=>(clone $query)->count(),
            'escalated'=>(clone $query)->where('agent_status','escalation_requested')->count(),
            'agent_active'=>(clone $query)->where('agent_status','agent_active')->count(),
            'ai_active'=>(clone $query)->where('agent_status','ai_active')->count(),
            'closed'=>(clone $query)->where('agent_status','closed')->count(),
            'active_faqs'=>OrganizationFaq::where('organization_id',$org->id)->where('is_active',true)->count(),
        ]);
    }

    public function faqs(Request $request, int $orgId)
    {
        $org=$this->org($request,$orgId);
        return OrganizationFaq::where('organization_id',$org->id)
            ->orderBy('sort_order')->paginate(30,['id','question','answer','category','keywords','is_active']);
    }

    public function saveFaq(Request $request, int $orgId, ?int $id = null)
    {
        $org=$this->org($request,$orgId);
        $data=$request->validate([
            'question'=>'required|string|min:3|max:1000',
            'answer'=>'required|string|min:3|max:30000',
            'category'=>'nullable|string|max:150',
            'keywords'=>'nullable|string|max:2000',
            'is_active'=>'sometimes|boolean',
        ]);
        $faq=$id
            ? OrganizationFaq::where('organization_id',$org->id)->findOrFail($id)
            : new OrganizationFaq(['organization_id'=>$org->id]);
        $faq->fill($data);
        $faq->answer=$faq->sanitizeHtml($faq->answer);
        $faq->save();
        $content=trim((string)$faq->plain_text_with_links);
        $synced=false;
        if ($content !== '') {
            try {
                $result=app(\App\Services\AiAgentService::class)->storeDataToQdrant($org->slug,'faq',[[
                    'id'=>'faq_'.$faq->id,'title'=>$faq->question,'content'=>$content,
                    'category'=>$faq->category ?: 'general','follow_up'=>$faq->follow_up,
                    'metadata'=>['table_id'=>$faq->id,'keywords'=>$faq->keywords,'updated_at'=>$faq->updated_at->toIso8601String()],
                ]]);
                $synced=(!empty($result['success']) && ($result['successful_stores'] ?? 0)>0);
            } catch (\Throwable $e) {
                \Log::warning('Companion FAQ Qdrant sync failed',['faq_id'=>$faq->id,'error'=>$e->getMessage()]);
            }
        }
        return response()->json(['ok'=>true,'id'=>$faq->id,'qdrant_synced'=>$synced],$id?200:201);
    }

    public function settings(Request $request, int $orgId)
    {
        $org=$this->org($request,$orgId);
        $data=$org->settings ?? [];
        return response()->json([
            'widget_position'=>$data['widget_position'] ?? 'bottom-right',
            'primary_color'=>$data['primary_color'] ?? '#007bff',
            'welcome_message'=>$data['welcome_message'] ?? '',
            'widget_enabled'=>$data['widget_enabled'] ?? true,
        ]);
    }

    public function updateSettings(Request $request, int $orgId)
    {
        $org = $this->org($request, $orgId);
        $validated = $request->validate([
            'widget_position' => 'sometimes|in:bottom-left,bottom-right,top-left,top-right',
            'primary_color' => ['sometimes', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_message' => 'sometimes|string|max:1000',
            'widget_enabled' => 'sometimes|boolean',
        ]);
        $org->settings = array_merge($org->settings ?? [], $validated);
        $org->save();
        \Log::info('Companion widget settings updated', [
            'organization_id' => $org->id, 'user_id' => $request->user()->id,
            'fields' => array_keys($validated),
        ]);
        return $this->settings($request, $orgId);
    }

    public function action(Request $request, int $orgId, int $id, string $action)
    {
        $org=$this->org($request,$orgId);
        abort_unless(in_array($action,['claim','release','reply','close'],true),404);
        $chat=ChatConversation::where('organization_id',$org->id)->findOrFail($id);
        $agent=$request->user();
        $ownership=app(ConversationOwnershipService::class);
        if ($action==='claim') {
            abort_unless($ownership->claim($chat,$agent->id),409);
        } elseif ($action==='release') {
            abort_unless($ownership->release($chat,$agent->id),409);
        } elseif ($action==='reply') {
            $data=$request->validate(['message'=>'required|string|max:10000']);
            abort_unless($ownership->claim($chat,$agent->id),409);
            $reply=ChatMessage::create(['conversation_id'=>$chat->id,'sender_type'=>'agent','sender_name'=>$agent->name,
                'message'=>trim($data['message']),'sent_at'=>now(),'metadata'=>['agent_user_id'=>$agent->id]]);
            app(AgentReplyVisitorNotificationService::class)->notify($chat,$reply);
            $ownership->broadcastState($chat);
        } else {
            abort_unless($chat->assigned_agent_id === $agent->id,409);
            $chat->update(['status'=>'closed','agent_status'=>'closed','closed_at'=>now(),'last_activity_at'=>now()]);
            $ownership->broadcastState($chat);
        }
        return response()->json(['ok'=>true,'agent_status'=>$chat->fresh()->agent_status]);
    }
}
