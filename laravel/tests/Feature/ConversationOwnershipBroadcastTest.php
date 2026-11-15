<?php

namespace Tests\Feature;

use App\Events\ConversationOwnershipChanged;
use App\Models\ChatConversation;
use App\Models\Organization;
use App\Models\User;
use App\Services\ConversationOwnershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ConversationOwnershipBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_agent_can_claim_and_only_the_owner_can_release(): void
    {
        Event::fake([ConversationOwnershipChanged::class]);
        $org = Organization::create(['name' => 'Ownership Test', 'slug' => 'own-'.uniqid(), 'website' => 'https://example.com', 'is_active' => true]);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $conversation = ChatConversation::create([
            'conversation_id' => 'ownership-test-'.uniqid(),
            'organization_id' => $org->id,
            'status' => 'active',
            'agent_status' => 'ai_active',
        ]);

        $ownership = app(ConversationOwnershipService::class);
        $this->assertTrue($ownership->claim($conversation, $first->id));
        $this->assertFalse($ownership->claim($conversation, $second->id));
        $this->assertFalse($ownership->release($conversation, $second->id));
        $this->assertTrue($ownership->release($conversation, $first->id));
        $this->assertTrue($ownership->claim($conversation, $second->id));

        $this->assertEquals($second->id, $conversation->fresh()->assigned_agent_id);
        Event::assertDispatchedTimes(ConversationOwnershipChanged::class, 3);
    }

    public function test_broadcast_channel_rejects_other_organizations(): void
    {
        $org = Organization::create(['name' => 'Ownership Test', 'slug' => 'own-'.uniqid(), 'website' => 'https://example.com', 'is_active' => true]);
        $other = Organization::create(['name' => 'Ownership Test', 'slug' => 'own-'.uniqid(), 'website' => 'https://example.com', 'is_active' => true]);
        $agent = User::factory()->create(['organization_id' => $org->id, 'role' => 'customer']);

        $channels = Broadcast::getChannels();
        $authorize = $channels['organizations.{organizationId}.conversations'];
        $this->assertTrue((bool) $authorize($agent, $org->id));
        $this->assertFalse((bool) $authorize($agent, $other->id));
        $adminChannel = $channels['admin.all-conversations'];
        $this->assertFalse((bool) $adminChannel($agent));
        $platformAdmin = User::factory()->create(['role' => 'admin']);
        $this->assertTrue((bool) $adminChannel($platformAdmin));
    }
}
