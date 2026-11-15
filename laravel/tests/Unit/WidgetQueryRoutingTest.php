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
        foreach (['ESCALATE', 'escalate!', 'esclate', 'escalte', 'Please esclate!', 'Please escalate this issue', 'human please', 'live agent',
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

    public function test_typo_retrieval_is_conservative_and_uses_candidate_vocabulary(): void
    {
        $ai = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $close = new \ReflectionMethod($ai, 'hasCloseRetrievalTerm');
        $this->assertTrue($close->invoke($ai, 'vaccancy', 'teaching vacancy careers'));
        $this->assertTrue($close->invoke($ai, 'instrumnts', 'instruments medical supplies'));
        $this->assertFalse($close->invoke($ai, 'forceps', 'scalpels scissors'));
        $this->assertFalse($close->invoke($ai, 'sku-123', 'sku-124'));
        $this->assertFalse($close->invoke($ai, 'red', 'bed'));
        $this->assertFalse($close->invoke($ai, 'unavailable', 'available stock'));
        $this->assertFalse($close->invoke($ai, 'invalid', 'valid certificate'));
    }

    public function test_common_greetings_and_closings_do_not_require_knowledge_search(): void
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $greeting = new \ReflectionMethod($controller, 'isGreetingOnlyMessage');
        $closing = new \ReflectionMethod($controller, 'isMinimalAcknowledgementMessage');
        foreach (['Hello sir', 'Hello good morning', 'Good morning madam', 'Hello team', 'hii', 'hlo', 'helo', 'helloo', 'halo', 'hy', 'namaste'] as $query) {
            $this->assertTrue($greeting->invoke($controller, $query), $query);
        }
        foreach (['Hello, I need forceps', 'hi I want to sell art', 'halo lighting fixture',
            'hello I am looking for a job', 'hi need product details', 'help'] as $actualRequest) {
            $this->assertFalse($greeting->invoke($controller, $actualRequest), $actualRequest);
        }
        $this->assertTrue($closing->invoke($controller, 'Thank you good day'));
        $this->assertFalse($closing->invoke($controller, 'Thank you, what is the price?'));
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


    public function test_query_understanding_can_semantically_skip_retrieval_for_answerable_follow_up(): void
    {
        $ai = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $normalize = new \ReflectionMethod($ai, 'normalizeQueryUnderstandingResult');

        $result = $normalize->invoke($ai, [
            'intent' => 'follow_up',
            'is_follow_up' => true,
            'rewritten_query' => 'Is publication of my submitted artwork guaranteed?',
            'conversation_answerability' => 'sufficient',
            'needs_retrieval' => false,
            'missing_facts' => [],
            'search_targets' => ['faq', 'website'],
        ], "It's going to be published for sure?", false);

        $this->assertTrue($result['is_follow_up']);
        $this->assertSame('sufficient', $result['conversation_answerability']);
        $this->assertFalse($result['needs_retrieval']);
        $this->assertSame([], $result['missing_facts']);
        $this->assertSame('Is publication of my submitted artwork guaranteed?', $result['rewritten_query']);
    }

    public function test_query_understanding_keeps_direct_answer_only_for_sufficient_no_retrieval_follow_up(): void
    {
        $ai = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $normalize = new \ReflectionMethod($ai, 'normalizeQueryUnderstandingResult');

        $direct = $normalize->invoke($ai, [
            'intent' => 'follow_up',
            'is_follow_up' => true,
            'rewritten_query' => 'Which credit plan is best for a new user?',
            'conversation_answerability' => 'sufficient',
            'needs_retrieval' => false,
            'missing_facts' => [],
            'direct_answer' => 'Starter Credits is the lowest-cost option for light initial usage.',
            'search_targets' => ['none'],
        ], 'Which one should I start with?', false);

        $this->assertSame('Starter Credits is the lowest-cost option for light initial usage.', $direct['direct_answer']);

        $needsLookup = $normalize->invoke($ai, [
            'intent' => 'follow_up',
            'is_follow_up' => true,
            'rewritten_query' => 'How long does artwork review take?',
            'conversation_answerability' => 'insufficient',
            'needs_retrieval' => true,
            'missing_facts' => ['review timeline'],
            'direct_answer' => 'It takes three days.',
            'search_targets' => ['faq'],
        ], 'How long does it take?', false);

        $this->assertSame('', $needsLookup['direct_answer']);
    }

    public function test_query_understanding_requires_retrieval_when_follow_up_has_new_fact_gap(): void
    {
        $ai = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $normalize = new \ReflectionMethod($ai, 'normalizeQueryUnderstandingResult');

        $result = $normalize->invoke($ai, [
            'intent' => 'follow_up',
            'is_follow_up' => true,
            'rewritten_query' => 'How long does artwork review take?',
            'conversation_answerability' => 'insufficient',
            'needs_retrieval' => true,
            'missing_facts' => ['artwork review timeline'],
            'search_targets' => ['faq', 'website'],
        ], 'How long does it take?', false);

        $this->assertSame('insufficient', $result['conversation_answerability']);
        $this->assertTrue($result['needs_retrieval']);
        $this->assertSame(['artwork review timeline'], $result['missing_facts']);
    }

    public function test_controller_escalation_reason_recognizes_command_and_semantic_intent(): void
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $reason = new \ReflectionMethod($controller, 'getEscalationReason');
        $this->assertSame('user_requested_human', $reason->invoke($controller, 'ESCALATE', '', null));
        $this->assertSame('user_requested_human', $reason->invoke($controller, 'Let your team take over', '', ['intent' => 'human_handoff']));
    }
}
