<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Laravel normally bypasses CSRF checks during tests; exercise the real check.
        $this->app->bind(VerifyCsrfToken::class, EnforcedLoginCsrf::class);
    }

    public function test_login_and_token_responses_cannot_be_cached_and_refresh_does_not_rotate_token(): void
    {
        $this->get('/login')->assertOk()->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $first = $this->withSession(['_token' => 'current-session-token'])->getJson('/auth/csrf-token');
        $first->assertOk()->assertJsonPath('token', 'current-session-token')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $this->getJson('/auth/csrf-token')->assertJsonPath('token', 'current-session-token');
    }

    public function test_stale_login_is_rejected_and_returns_to_form_without_flashing_secrets(): void
    {
        $user = User::factory()->create();
        $this->withSession(['_token' => 'new-session-token'])->post('/login', [
            '_token' => 'old-tab-token', 'email' => $user->email,
            'password' => 'password', 'otp' => '123456',
        ])->assertRedirect(route('login'))->assertSessionHas('error')
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.otp');
        $this->assertGuest();
        $this->get('/login')->assertOk()->assertSee('Your login session expired.');
    }

    public function test_refreshed_token_allows_normal_login_after_session_changes(): void
    {
        $user = User::factory()->create();
        $token = $this->withSession(['_token' => 'replacement-session-token'])
            ->getJson('/auth/csrf-token')->assertOk()->json('token');
        $this->post('/login', ['_token' => $token, 'email' => $user->email, 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_json_login_and_other_forms_still_reject_invalid_csrf(): void
    {
        $this->postJson('/login', ['_token' => 'stale'])->assertStatus(419);
        $this->post('/register', ['_token' => 'stale'])->assertStatus(419);
        $this->postJson('/auth/send-otp', ['_token' => 'stale'])->assertStatus(419);
    }
}

class EnforcedLoginCsrf extends VerifyCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
