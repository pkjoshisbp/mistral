<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Services\AiAgentService;
use App\Services\FaqFollowUpService;
use App\Services\FollowUpStateService;
use App\Services\Widget\OrganizationWidgetBehaviorRegistry;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class PolicyClarificationRetrievalTest extends TestCase
{
    private function reconcile(array $analysis, array $signals): array
    {
        $controller = new WidgetController(
            Mockery::mock(AiAgentService::class),
            Mockery::mock(FaqFollowUpService::class),
            Mockery::mock(FollowUpStateService::class),
            Mockery::mock(OrganizationWidgetBehaviorRegistry::class)
        );
        return (new ReflectionMethod($controller, 'reconcileClarificationWithKnowledge'))
            ->invoke($controller, $analysis, ['signals' => $signals]);
    }

    public function test_framing_question_checks_business_policy_before_asking_for_style(): void
    {
        $result = $this->reconcile([
            'intent' => 'support',
            'clarification_needed' => true,
            'clarification_question' => 'Which painting and delivery address?',
            'needs_retrieval' => false,
            'search_targets' => ['faq', 'website', 'organization_data'],
        ], ['framing_request', 'delivery_request', 'policy_questions']);

        $this->assertFalse($result['clarification_needed']);
        $this->assertTrue($result['needs_retrieval']);
        $this->assertSame('', $result['clarification_question']);
        $this->assertSame('insufficient', $result['conversation_answerability']);
    }

    public function test_genuine_missing_subject_still_asks_for_clarification(): void
    {
        $input = [
            'intent' => 'general_info',
            'clarification_needed' => true,
            'clarification_question' => 'Which course?',
            'needs_retrieval' => false,
            'search_targets' => ['faq'],
        ];
        $this->assertSame($input, $this->reconcile($input, []));
    }

    public function test_policy_signal_without_knowledge_target_does_not_force_retrieval(): void
    {
        $input = [
            'clarification_needed' => true,
            'clarification_question' => 'Which product?',
            'needs_retrieval' => false,
            'search_targets' => ['none'],
        ];
        $this->assertSame($input, $this->reconcile($input, ['policy_questions']));
    }

    public function test_no_clarification_decision_is_unchanged(): void
    {
        $input = [
            'clarification_needed' => false,
            'needs_retrieval' => true,
            'search_targets' => ['faq'],
        ];
        $this->assertSame($input, $this->reconcile($input, ['policy_questions']));
    }
}
