<?php

namespace Tests\Feature;

use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use App\Models\PricingPlan;
use App\Services\StructuredData\PricingCatalogProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class StructuredPricingCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_pricing_comes_from_database_and_includes_free_subscription_and_credits(): void
    {
        $org = Organization::create(['name' => 'AI Chat Support', 'slug' => 'ai-chat-support', 'website' => 'https://ai-chat.support', 'is_active' => true]);
        PricingPlan::create(['plan_type' => 'subscription', 'name' => 'Basic', 'slug' => 'basic-monthly', 'billing_period' => 'monthly', 'price' => 19, 'currency' => 'USD', 'token_cap' => 500000, 'is_active' => true]);
        PricingPlan::create(['plan_type' => 'credit', 'name' => 'Starter Credits', 'slug' => 'starter-credits', 'billing_period' => 'one_time', 'price' => 24, 'currency' => 'USD', 'credits' => 500000, 'credit_validity_months' => 12, 'is_active' => true]);
        PricingPlan::create(['plan_type' => 'subscription', 'name' => 'Free', 'slug' => 'free-one-time', 'billing_period' => 'one_time', 'price' => 0, 'currency' => 'USD', 'token_cap' => 20000, 'credit_validity_months' => 1, 'is_active' => true]);
        $method = new ReflectionMethod(WidgetController::class, 'buildDeterministicPricingPlanResponse');
        $this->assertNull($method->invoke(app(WidgetController::class), [], 'Suggest affordable plans', $org));
        $pricingContextMethod = new ReflectionMethod(WidgetController::class, 'buildPricingContext');
        $answer = $pricingContextMethod->invoke(app(WidgetController::class), $org);
        $this->assertStringContainsString('Free', $answer);
        $this->assertStringContainsString('Basic', $answer);
        $this->assertStringContainsString('Starter Credits', $answer);
        $this->assertStringContainsString('subscriptions bill regularly', $answer);
        $this->assertStringContainsString('prepaid credits are bought once', $answer);
        $this->assertStringContainsString('Explain the trade-offs naturally', $answer);
    }

    public function test_unrelated_organizations_do_not_receive_platform_prices(): void
    {
        $org = Organization::create(['name' => 'Unrelated Store', 'slug' => 'unrelated-store', 'website' => 'https://example.com', 'is_active' => true]);
        $provider = app(PricingCatalogProvider::class);
        $this->assertNull($provider->answer($org, 'What plans are available?'));
    }
}
