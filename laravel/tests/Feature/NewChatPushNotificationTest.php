<?php

namespace Tests\Feature;

use App\Livewire\Admin\OrganizationAiManager;
use App\Livewire\Customer\AgentConsole;
use App\Livewire\Customer\IntegrationSettingsManager;
use App\Models\ChatConversation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\NewChatRequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class NewChatPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_widget_conversation_immediately_notifies_subscribed_customer(): void
    {
        Notification::fake();
        [$organization, $user] = $this->customerWithOrganization(true);
        $organization->users()->attach($user);
        $user->update(['organization_id' => null]);
        $this->subscribe($user);

        $conversation = $this->createConversation($organization, 'widget-session-1');

        Notification::assertSentTo(
            $user,
            NewChatRequestNotification::class,
            fn ($notification) => $notification->conversation->is($conversation)
        );
    }

    public function test_disabled_organization_does_not_send_push_notification(): void
    {
        Notification::fake();
        [$organization, $user] = $this->customerWithOrganization(false);
        $this->subscribe($user);

        $this->createConversation($organization, 'widget-session-2');

        Notification::assertNothingSent();
    }

    public function test_whatsapp_conversation_is_not_reported_as_new_ai_widget_chat(): void
    {
        Notification::fake();
        [$organization, $user] = $this->customerWithOrganization(true);
        $this->subscribe($user);

        $this->createConversation($organization, 'wa:phone:visitor', ['source' => 'whatsapp']);

        Notification::assertNothingSent();
    }

    public function test_customer_device_can_store_and_delete_its_push_subscription(): void
    {
        [$organization, $user] = $this->customerWithOrganization(false);
        $organization->users()->attach($user);

        $payload = [
            'endpoint' => 'https://push.example.test/subscription/customer-device',
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
            'content_encoding' => 'aes128gcm',
        ];

        $this->actingAs($user)
            ->postJson(route('customer.push-subscriptions.store'), $payload)
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_id' => $user->id,
            'endpoint' => $payload['endpoint'],
        ]);
        $this->assertTrue((bool) data_get($organization->fresh()->settings, 'notify_new_chat_enabled'));

        $this->actingAs($user)
            ->deleteJson(route('customer.push-subscriptions.destroy'), ['endpoint' => $payload['endpoint']])
            ->assertNoContent();

        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $payload['endpoint']]);
    }

    public function test_resubscribing_a_device_prunes_its_stale_subscription_without_removing_another_device(): void
    {
        [$organization, $user] = $this->customerWithOrganization(false);
        $organization->users()->attach($user);

        $legacySubscription = $user->updatePushSubscription(
            'https://push.example.test/subscription/legacy-device',
            'legacy-public-key',
            'legacy-auth-token',
            'aes128gcm'
        );
        $otherDevice = $user->updatePushSubscription(
            'https://push.example.test/subscription/other-device',
            'other-public-key',
            'other-auth-token',
            'aes128gcm'
        );
        $otherDevice->forceFill(['device_key' => 'other-device-key'])->save();

        $payload = [
            'endpoint' => 'https://push.example.test/subscription/current-device',
            'public_key' => 'current-public-key',
            'auth_token' => 'current-auth-token',
            'content_encoding' => 'aes128gcm',
            'device_key' => 'current-device-key',
        ];

        $this->actingAs($user)
            ->postJson(route('customer.push-subscriptions.store'), $payload)
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $legacySubscription->id]);
        $this->assertDatabaseHas('push_subscriptions', [
            'id' => $otherDevice->id,
            'device_key' => 'other-device-key',
        ]);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $payload['endpoint'],
            'device_key' => $payload['device_key'],
        ]);
    }

    public function test_push_target_opens_the_specific_conversation_after_login(): void
    {
        [$organization, $user] = $this->customerWithOrganization(true);
        $organization->users()->attach($user);
        $conversation = $this->createConversation($organization, 'widget-session-target');

        Livewire::withQueryParams(['conversation' => $conversation->id])
            ->actingAs($user)
            ->test(AgentConsole::class)
            ->assertSet('activeTab', 'ai')
            ->assertSet('showDetails.'.$conversation->id, true);
    }

    public function test_customer_can_enable_the_organization_preference(): void
    {
        [$organization, $user] = $this->customerWithOrganization(false);
        $organization->users()->attach($user);

        Livewire::actingAs($user)
            ->test(IntegrationSettingsManager::class)
            ->set('notify_new_chat_enabled', true)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertTrue((bool) data_get($organization->fresh()->settings, 'notify_new_chat_enabled'));
    }

    public function test_admin_can_enable_the_preference_for_a_selected_client(): void
    {
        [$organization] = $this->customerWithOrganization(false);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(OrganizationAiManager::class)
            ->call('selectOrganization', $organization->id)
            ->assertSet('notifyNewChatEnabled', false)
            ->set('notifyNewChatEnabled', true)
            ->call('saveAiSettings')
            ->assertHasNoErrors();

        $this->assertTrue((bool) data_get($organization->fresh()->settings, 'notify_new_chat_enabled'));
    }

    private function customerWithOrganization(bool $notificationsEnabled): array
    {
        $organization = new Organization([
            'name' => 'Example Organization',
            'settings' => ['notify_new_chat_enabled' => $notificationsEnabled],
            'is_active' => true,
        ]);
        $organization->slug = 'example-'.uniqid();
        $organization->save();

        $user = User::factory()->create([
            'role' => 'customer',
            'organization_id' => $organization->id,
        ]);

        return [$organization, $user];
    }

    private function subscribe(User $user): void
    {
        $user->updatePushSubscription(
            'https://push.example.test/subscription/'.uniqid(),
            'public-key',
            'auth-token',
            'aes128gcm'
        );
    }

    private function createConversation(Organization $organization, string $sessionId, ?array $metadata = null): ChatConversation
    {
        return ChatConversation::create([
            'conversation_id' => $sessionId,
            'organization_id' => $organization->id,
            'visitor_name' => 'Site Visitor',
            'status' => 'active',
            'agent_status' => 'ai_active',
            'metadata' => $metadata,
            'last_activity_at' => now(),
        ]);
    }
}
