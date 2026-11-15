<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Organization;
use App\Models\User;
use App\Models\ChatConversation;
class CompanionAccessTest extends TestCase {
 use RefreshDatabase;
 public function test_companion_login_is_device_scoped_and_tenant_restricted(): void {
  $org=Organization::create(['name'=>'Test A','slug'=>'ca-a','website'=>'https://a.example','is_active'=>true]);
  $other=Organization::create(['name'=>'Test B','slug'=>'ca-b','website'=>'https://b.example','is_active'=>true]);
  $staff=User::factory()->create(['role'=>'customer','organization_id'=>$org->id,'password'=>'secure-test-password']);
  $chat=ChatConversation::create(['conversation_id'=>'ca-123','organization_id'=>$org->id,'status'=>'needs_handoff','agent_status'=>'escalation_requested']);
  $url='/api/v1/companion/';
  $this->postJson($url.'login',['email'=>$staff->email,'password'=>'wrong','device_name'=>'test'])->assertUnauthorized();
  $token=$this->postJson($url.'login',['email'=>$staff->email,'password'=>'secure-test-password','device_name'=>'test'])->assertOk()->json('token');
  $this->withToken($token)->getJson($url.'organizations/'.$other->id.'/conversations')->assertForbidden();
  $this->withToken($token)->getJson($url.'organizations/'.$org->id.'/conversations')->assertOk();
  $this->withToken($token)->postJson($url.'organizations/'.$org->id.'/conversations/'.$chat->id.'/claim')->assertOk();
  $this->assertSame($staff->id,$chat->fresh()->assigned_agent_id);
 }
}
