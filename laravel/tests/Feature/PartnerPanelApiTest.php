<?php
namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ChatConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerPanelApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_api_requires_token_and_isolates_organizations(): void
    {
        $a=Organization::create(['name'=>'Partner A','slug'=>'partner-a','website'=>'https://a.example','api_token'=>'secret-a','is_active'=>true]);
        $b=Organization::create(['name'=>'Partner B','slug'=>'partner-b','website'=>'https://b.example','api_token'=>'secret-b','is_active'=>true]);
        ChatConversation::create(['conversation_id'=>'a-test','organization_id'=>$a->id,'status'=>'active','agent_status'=>'escalation_requested']);
        ChatConversation::create(['conversation_id'=>'b-test','organization_id'=>$b->id,'status'=>'active','agent_status'=>'ai_active']);
        $this->getJson('/api/v1/partner/partner-a/overview')->assertUnauthorized();
        $this->withToken('secret-b')->getJson('/api/v1/partner/partner-a/overview')->assertUnauthorized();
        $this->withToken('secret-a')->getJson('/api/v1/partner/partner-a/overview')
            ->assertOk()->assertJsonPath('conversations',1)->assertJsonPath('escalated',1);
        $this->withToken('secret-a')->getJson('/api/v1/partner/partner-a/conversations')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.conversation_id','a-test');
        $other=ChatConversation::where('organization_id',$b->id)->firstOrFail();
        $this->withToken('secret-a')->getJson('/api/v1/partner/partner-a/conversations/'.$other->id.'/messages')->assertNotFound();
        $this->withToken('secret-a')->getJson('/api/v1/partner/partner-a/faqs')->assertOk();
        $this->withToken('secret-a')->getJson('/api/v1/partner/partner-a/settings')->assertOk();
    }
}
