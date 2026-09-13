<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Services\ActionExecutorService;
use App\Services\ActionService;
use App\Services\AiAgentService;
use App\Services\IntentDetectionService;
use App\Services\Widget\WidgetQueryRouting;
use Mockery;
use ReflectionClass;
use Tests\TestCase;

class WidgetQueryRoutingTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_explicit_handoff_commands_and_negations(): void
    {
        $routing = new WidgetQueryRouting();
        foreach (['ESCALATE', 'escalate!', 'Please escalate this issue', 'human please', 'live agent',
            'Connect me to a human', 'Can you escalate my case?', 'I want a human', 'talk to an agent',
            'transfer me to a representative', 'I need a human about order #1234'] as $query) {
            $this->assertTrue($routing->requestsHuman($query), $query);
        }
        foreach (['What is your escalation policy?', 'How does AI differ from a human agent?',
            "Don't escalate", 'Do not escalate this issue', "I don't want a human", 'No need to escalate',
            'Escalade replacement parts', 'human anatomy model', 'Do you sell forceps?'] as $query) {
            $this->assertFalse($routing->requestsHuman($query), $query);
        }
    }

    public function test_missing_understanding_does_not_make_arbitrary_text_a_product(): void
    {
        $routing = new WidgetQueryRouting();
        $syntheticProduct = ['requires_product_resolution' => true, 'signals' => ['product_lookup'],
            'slots' => ['product_candidate' => 'ESCALATE']];
        foreach (['ESCALATE', 'help', 'thanks', 'Where are you located?', 'What is your refund policy?', 'something unclear'] as $query) {
            $this->assertFalse($routing->allowsShopifyTarget(null, 'shopify_products', $syntheticProduct, $query), $query);
        }
        $this->assertTrue($routing->allowsShopifyTarget(null, 'shopify_products', [], 'I want to buy forceps'));
        $this->assertTrue($routing->allowsShopifyTarget(null, 'shopify_orders', [], 'track my order #1234'));
        $this->assertTrue($routing->allowsShopifyTarget(null, 'shopify_products', [
            'requires_product_resolution' => true, 'signals' => ['availability_checks'],
        ], 'Are forceps in stock?'));
    }

    public function test_handoff_and_noncommerce_intents_override_inconsistent_targets(): void
    {
        $routing = new WidgetQueryRouting();
        foreach (['human_handoff', 'contact', 'callback_request', 'job_query', 'booking', 'unknown'] as $intent) {
            foreach (['shopify_products', 'shopify_orders'] as $target) {
                $this->assertFalse($routing->allowsShopifyTarget([
                    'intent' => $intent, 'search_targets' => [$target],
                ], $target), $intent);
            }
        }
        foreach (['product_search', 'pricing', 'follow_up'] as $intent) {
            $this->assertTrue($routing->allowsShopifyTarget([
                'intent' => $intent, 'search_targets' => ['shopify_products'],
            ], 'shopify_products'));
        }
        $this->assertFalse($routing->allowsShopifyTarget([
            'intent' => 'support', 'search_targets' => ['faq'],
        ], 'shopify_products'));
    }

    public function test_handoff_bypasses_models_and_action_execution(): void
    {
        $ai = Mockery::mock(AiAgentService::class);
        $detector = new IntentDetectionService($ai);
        $intent = $detector->detectIntent('ESCALATE', 0);
        $this->assertSame('human_handoff', $intent['intent']);
        $this->assertFalse($intent['route_analysis']['requires_product_resolution']);
        $this->assertSame([], $intent['route_analysis']['slots']);

        $actions = new ActionService($ai, Mockery::mock(IntentDetectionService::class), Mockery::mock(ActionExecutorService::class));
        $result = $actions->processQuery('ESCALATE', 0);
        $this->assertSame('human_handoff', $result['intent']['intent']);
    }

    public function test_normalization_discards_stale_product_context_for_handoff(): void
    {
        $ai = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $normalize = new \ReflectionMethod($ai, 'normalizeQueryUnderstandingResult');
        foreach ([true, false] as $hasShopify) {
            $result = $normalize->invoke($ai, [
                'intent' => 'product_search', 'entities' => ['product' => 'forceps'],
                'is_follow_up' => true, 'rewritten_query' => 'find forceps',
                'search_targets' => ['shopify_products'],
            ], 'ESCALATE', $hasShopify);
            $this->assertSame('human_handoff', $result['intent']);
            $this->assertSame(['none'], $result['search_targets']);
            $this->assertFalse($result['is_follow_up']);
            $this->assertSame([], $result['entities']);
        }
        $result = $normalize->invoke($ai, ['intent' => 'human_handoff', 'search_targets' => ['shopify_products']],
            'Let me discuss this with your team directly', true);
        $this->assertSame(['none'], $result['search_targets']);
    }

    public function test_current_support_route_clears_fallback_product_guess(): void
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $merge = new \ReflectionMethod($controller, 'mergeRouteAnalysisWithQueryUnderstanding');
        $route = $merge->invoke($controller, [
            'requires_product_resolution' => true, 'signals' => ['product_lookup'],
            'slots' => ['product_candidate' => 'escalation policy'],
        ], [
            'intent' => 'policy', 'search_targets' => ['faq'],
            'route' => ['requires_product_resolution' => false, 'policy_only' => true],
        ]);
        $this->assertFalse($route['requires_product_resolution']);
        $this->assertArrayNotHasKey('product_candidate', $route['slots']);
        $this->assertNotContains('product_lookup', $route['signals']);
    }

    public function test_controller_escalation_reason_recognizes_command_and_semantic_intent(): void
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $reason = new \ReflectionMethod($controller, 'getEscalationReason');
        $this->assertSame('user_requested_human', $reason->invoke($controller, 'ESCALATE', '', null));
        $this->assertSame('user_requested_human', $reason->invoke($controller, 'Let your team take over', '', ['intent' => 'human_handoff']));
    }
}
