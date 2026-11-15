<?php
namespace Tests\Feature;
use App\Models\Organization;
use App\Models\ChatConversation;
use App\Models\User;
use App\Models\ChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use App\Events\ConversationOwnershipChanged;
use Tests\TestCase;
class PartnerPanelMutationsTest extends TestCase {
 use RefreshDatabase;
 public function test_partner_actions_require_valid_staff_and_org_token(): void {
  Event::fake([ConversationOwnershipChanged::class]);
  $o=Organization::create(['name'=>'Partner','slug'=>'partner-mutations','website'=>'https://partner.test','is_active'=>true,'api_token'=>'partner-secret']);
  $staff=User::factory()->create(['organization_id'=>$o->id,'role'=>'customer']);
  $other=User::factory()->create(['role'=>'customer']);
  $chat=ChatConversation::create(['conversation_id'=>'partner-mut-test','organization_id'=>$o->id,'status'=>'needs_handoff','agent_status'=>'escalation_requested']);
  $url='/api/v1/partner/'.$o->slug.'/conversations/'.$chat->id;
  $this->postJson($url.'/claim',['agent_email'=>$staff->email])->assertUnauthorized();
  $this->withToken('partner-secret')->postJson($url.'/claim',['agent_email'=>$other->email])->assertForbidden();
  $this->withToken('partner-secret')->postJson($url.'/claim',['agent_email'=>$staff->email])->assertOk();
  $this->assertSame($staff->id,$chat->fresh()->assigned_agent_id);
  $this->withToken('partner-secret')->postJson($url.'/reply',['agent_email'=>$staff->email,'message'=>'Hello visitor'])->assertOk();
  $this->assertTrue(ChatMessage::where('conversation_id',$chat->id)->where('message','Hello visitor')->exists());
  $this->withToken('partner-secret')->postJson($url.'/release',['agent_email'=>$staff->email])->assertOk();
  $this->assertSame('ai_active',$chat->fresh()->agent_status);
  $this->withToken('partner-secret')->postJson($url.'/claim',['agent_email'=>$staff->email])->assertOk();
  $this->withToken('partner-secret')->postJson($url.'/close',['agent_email'=>$staff->email])->assertOk();
  $this->assertSame('closed',$chat->fresh()->agent_status);
 }
 public function test_partner_settings_are_scoped_and_validated(): void {
  $o=Organization::create(['name'=>'Partner','slug'=>'partner-settings','website'=>'https://partner.test','is_active'=>true,'api_token'=>'partner-secret']);
  $staff=User::factory()->create(['organization_id'=>$o->id,'role'=>'customer']);
  $url='/api/v1/partner/'.$o->slug.'/settings';
  $this->withToken('partner-secret')->putJson($url,['agent_email'=>$staff->email,'primary_color'=>'red'])->assertUnprocessable();
  $this->withToken('partner-secret')->putJson($url,['agent_email'=>$staff->email,'primary_color'=>'#113355','widget_enabled'=>false])->assertOk();
  $this->assertFalse((bool)data_get($o->fresh()->settings,'widget_enabled'));
 }
}
