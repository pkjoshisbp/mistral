<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Services\AiAgentService;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class NonRepetitiveFollowUpInstructionTest extends TestCase
{
    public function test_shared_instruction_requires_incremental_reply_without_unneeded_repetition(): void
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        $instruction = (new ReflectionMethod($controller, 'buildNonRepetitiveFollowUpInstruction'))
            ->invoke($controller);

        $this->assertStringContainsString('incremental, useful next step', $instruction);
        $this->assertStringContainsString('do NOT repeat it verbatim', $instruction);
        $this->assertStringContainsString('unless the visitor explicitly asks', $instruction);
        $this->assertStringContainsString('Never omit newly relevant critical information', $instruction);
    }

    public function test_existing_follow_up_answerability_remains_available(): void
    {
        $service = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $analysis = (new ReflectionMethod($service, 'normalizeQueryUnderstandingResult'))
            ->invoke($service, [
                'intent' => 'follow_up',
                'is_follow_up' => true,
                'conversation_answerability' => 'sufficient',
                'needs_retrieval' => false,
                'direct_answer' => 'For the specific role, mention that preference when applying using the link above.',
            ], 'I am interested in that role', false);

        $this->assertFalse($analysis['needs_retrieval']);
        $this->assertSame(
            'For the specific role, mention that preference when applying using the link above.',
            $analysis['direct_answer']
        );
    }

    public function test_new_fact_follow_up_still_requires_retrieval(): void
    {
        $service = (new ReflectionClass(AiAgentService::class))->newInstanceWithoutConstructor();
        $analysis = (new ReflectionMethod($service, 'normalizeQueryUnderstandingResult'))
            ->invoke($service, [
                'intent' => 'follow_up',
                'is_follow_up' => true,
                'conversation_answerability' => 'insufficient',
                'needs_retrieval' => true,
                'missing_facts' => ['Whether an opening currently exists'],
                'direct_answer' => 'There is an opening.',
            ], 'Is there an opening?', false);

        $this->assertTrue($analysis['needs_retrieval']);
        $this->assertSame('', $analysis['direct_answer']);
    }
}
