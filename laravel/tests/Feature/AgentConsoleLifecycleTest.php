<?php
namespace Tests\Feature;

use App\Events\ConversationOwnershipChanged;
use App\Livewire\Admin\AgentConsole;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class AgentConsoleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_handoff_via_widget_http_route(): void
    {
        Event::fake([ConversationOwnershipChanged::class]);
        $org = Organization::create([
            'name' => 'Visitor Widget Test', 'slug' => 'visitor-handoff-test',
            'website' => 'https://example.org', 'is_active' => true,
        ]);
        $response = $this->withHeader('Origin', 'https://example.org')->postJson('/widget/'.$org->slug.'/chat', [
            'message' => 'Please connect me to a human agent',
            'session_id' => 'test-handoff-visitor-12345',
        ]);
        $response->assertOk();
        $conversation = ChatConversation::where('organization_id', $org->id)->firstOrFail();
        $this->assertSame('escalation_requested', $conversation->agent_status);
        Event::assertDispatched(ConversationOwnershipChanged::class);
    }

    public function test_agent_handoff_reply_release_and_close_from_console(): void
    {
        Event::fake([ConversationOwnershipChanged::class]);
        $org = Organization::create(['name' => 'Handoff Test', 'slug' => 'handoff-test', 'website' => 'https://example.org', 'is_active' => true]);
        $agent = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $chat = ChatConversation::create([
            'conversation_id' => 'test-handoff-'.uniqid(),
            'organization_id' => $org->id,
            'status' => 'needs_handoff',
            'agent_status' => 'escalation_requested',
            'escalated_at' => now(),
        ]);
        $this->actingAs($agent);
        Livewire::test(AgentConsole::class)
            ->call('assignToMe', $chat->id);
        $this->assertSame('agent_active', $chat->fresh()->agent_status);
        $this->assertSame($agent->id, $chat->fresh()->assigned_agent_id);
        $this->actingAs($other);
        Livewire::test(AgentConsole::class)
            ->call('assignToMe', $chat->id);
        $this->assertSame($agent->id, $chat->fresh()->assigned_agent_id);
        $this->actingAs($agent);
        Livewire::test(AgentConsole::class)
            ->set('replyMessage.'.$chat->id, 'We can help with this.')
            ->call('sendAgentReply', $chat->id);
        $this->assertTrue(ChatMessage::where('conversation_id', $chat->id)
            ->where('sender_type', 'agent')->where('message', 'We can help with this.')->exists());
        Livewire::test(AgentConsole::class)
            ->call('releaseToAi', $chat->id);
        $this->assertSame('ai_active', $chat->fresh()->agent_status);
        $this->assertNull($chat->fresh()->assigned_agent_id);
        Livewire::test(AgentConsole::class)
            ->call('closeConversation', $chat->id);
        $this->assertSame('closed', $chat->fresh()->agent_status);
        Event::assertDispatched(ConversationOwnershipChanged::class);
    }
}
