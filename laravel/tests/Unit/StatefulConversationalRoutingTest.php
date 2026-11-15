<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Services\AiAgentService;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class StatefulConversationalRoutingTest extends TestCase
{
    private function normalize(array $data): array
    {
        $service = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        return (new ReflectionMethod($service, 'normalizeQueryUnderstandingResult'))
            ->invoke($service, $data, 'how r u', false);
    }

    public function test_standalone_social_query_can_be_answered_without_retrieval(): void
    {
        $analysis = $this->normalize([
            'intent' => 'general_info',
            'is_follow_up' => false,
            'conversation_answerability' => 'sufficient',
            'needs_retrieval' => false,
            'direct_answer' => "I'm doing well, thank you! How can I help?",
            'search_targets' => ['none'],
        ]);
        $this->assertFalse($analysis['needs_retrieval']);
        $this->assertSame('sufficient', $analysis['conversation_answerability']);
        $this->assertSame("I'm doing well, thank you! How can I help?", $analysis['direct_answer']);
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $org = new \App\Models\Organization();
        $org->name = 'Example Business';
        $org->website = 'https://example.com';
        $org->contact_email = '';
        $org->contact_phone = '';
        $analysis['_stateful_responses_api'] = true;
        $answer = (new ReflectionMethod($controller, 'getStatefulDirectAnswer'))
            ->invoke($controller, $analysis, $org, 'how r u');
        $this->assertSame($analysis['direct_answer'], $answer);
    }

    public function test_new_organization_facts_must_not_be_answered_directly(): void
    {
        $analysis = $this->normalize([
            'intent' => 'pricing', 'is_follow_up' => false,
            'conversation_answerability' => 'not_applicable',
            'needs_retrieval' => false,
            'direct_answer' => 'The price is 100.',
            'search_targets' => ['faq'],
        ]);
        $this->assertTrue($analysis['needs_retrieval']);
        $this->assertSame('', $analysis['direct_answer']);
    }

    public function test_follow_up_with_missing_facts_cannot_bypass_retrieval(): void
    {
        $analysis = $this->normalize([
            'intent' => 'follow_up', 'is_follow_up' => true,
            'conversation_answerability' => 'insufficient',
            'needs_retrieval' => true, 'direct_answer' => 'Yes.',
        ]);
        $this->assertTrue($analysis['needs_retrieval']);
        $this->assertSame('', $analysis['direct_answer']);
    }
}
