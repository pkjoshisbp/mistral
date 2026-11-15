<?php

namespace Tests\Unit;

use App\Services\AiAgentService;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class SemanticClarificationDecisionTest extends TestCase
{
    private function normalize(array $data): array
    {
        $service = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();

        return (new ReflectionMethod($service, 'normalizeQueryUnderstandingResult'))
            ->invoke($service, $data, 'Is it available?', false);
    }

    public function test_genuine_ambiguity_returns_a_clarification_instead_of_retrieval(): void
    {
        $result = $this->normalize([
            'intent' => 'general_info',
            'needs_retrieval' => true,
            'clarification_needed' => true,
            'clarification_question' => 'Which course are you asking about?',
            'direct_answer' => 'Yes.',
        ]);

        $this->assertTrue($result['clarification_needed']);
        $this->assertSame('Which course are you asking about?', $result['clarification_question']);
        $this->assertFalse($result['needs_retrieval']);
        $this->assertSame('', $result['direct_answer']);
    }

    public function test_missing_knowledge_is_not_ambiguity(): void
    {
        $result = $this->normalize([
            'intent' => 'pricing',
            'needs_retrieval' => true,
            'clarification_needed' => false,
            'clarification_question' => '',
        ]);

        $this->assertFalse($result['clarification_needed']);
        $this->assertTrue($result['needs_retrieval']);
    }

    public function test_malformed_or_missing_question_cannot_shortcut_retrieval(): void
    {
        $result = $this->normalize([
            'intent' => 'general_info',
            'needs_retrieval' => true,
            'clarification_needed' => true,
            'clarification_question' => '',
        ]);

        $this->assertFalse($result['clarification_needed']);
        $this->assertTrue($result['needs_retrieval']);
    }

    public function test_handoff_cannot_be_intercepted_by_clarification(): void
    {
        $result = $this->normalize([
            'intent' => 'human_handoff',
            'needs_retrieval' => false,
            'clarification_needed' => true,
            'clarification_question' => 'Which product?',
        ]);

        $this->assertFalse($result['clarification_needed'] ?? false);
        $this->assertSame('human_handoff', $result['intent']);
    }
}
