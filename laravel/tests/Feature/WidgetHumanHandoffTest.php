<?php

namespace Tests\Feature;

use App\Http\Controllers\WidgetController;
use App\Models\ChatConversation;
use App\Models\Organization;
use App\Services\AiAgentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class WidgetHumanHandoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_handoff_path_persists_request_during_online_and_offline_hours(): void
    {
        // The production handoff-status migration skips SQLite's original enum.
        // Give this isolated fixture the status column supported in production.
        \Illuminate\Support\Facades\Schema::table('chat_conversations', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->string('status')->default('active')->change();
        });
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        $this->app->instance(AiAgentService::class, Mockery::mock(AiAgentService::class));
        $controller = $this->app->make(WidgetController::class);
        $handoff = new ReflectionMethod($controller, 'respondToHumanRequest');
        foreach (['online', 'offline', 'auto'] as $availability) {
            $organization = Organization::create([
                'name' => 'Handoff Test', 'slug' => 'handoff-'.$availability,
                'website' => 'https://example.com', 'is_active' => true,
                'settings' => ['agent_availability' => $availability, 'escalation_notify_enabled' => false],
            ]);
            $session = 'handoff-regression-'.$availability;
            $text = $handoff->invoke($controller, $organization, $session, 'ESCALATE', 'ESCALATE',
                [], [], Request::create('/widget/chat', 'POST'), []);
            $this->assertNotEmpty($text);
            $this->assertStringNotContainsString('product', strtolower($text));
            $conversation = ChatConversation::where('conversation_id', $session)->firstOrFail();
            $this->assertSame('needs_handoff', $conversation->status);
            $this->assertSame('escalation_requested', $conversation->agent_status);
            $this->assertSame('user_requested_human', data_get($conversation->metadata, 'escalation.reason'));
            $this->assertSame('human_handoff', data_get($conversation->metadata, 'escalation.intent'));
            $this->assertCount(2, $conversation->messages);
        }
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }
}
