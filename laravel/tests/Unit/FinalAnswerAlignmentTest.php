<?php

namespace Tests\Unit;

use App\Models\Organization;
use App\Services\AiAgentService;
use Mockery;
use Tests\TestCase;

class FinalAnswerAlignmentTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_irrelevant_catalog_answer_is_repaired_before_delivery(): void
    {
        $service = Mockery::mock(AiAgentService::class)->makePartial();
        $service->shouldReceive('getOpenAiModelForOrganization')->once()->andReturn('gpt-5-mini');
        $service->shouldReceive('openAiChat')->once()->andReturn([
            'message' => ['content' => json_encode([
                'status' => 'repair',
                'corrected_response' => 'You can pay the invoice through the verified payment link in your invoice email.',
                'reason' => 'The proposed answer discussed products instead of invoice payment.',
            ])],
        ]);

        $result = $service->validateFinalAnswerAlignmentWithOpenAi(
            'How can I pay an invoice online with a credit card?',
            ['intent' => 'support', 'search_targets' => ['faq', 'website']],
            'Verified invoice payment instructions are available in the invoice email.',
            'Here are three surgical products from our catalog.',
            'We do not have enough verified information about invoice payment.',
            new Organization(['settings' => []]),
            'test-session'
        );

        $this->assertSame('repair', $result['status']);
        $this->assertStringContainsString('pay the invoice', $result['response']);
        $this->assertStringNotContainsString('surgical products', $result['response']);
    }

    public function test_unsupported_irrelevant_answer_is_rejected_to_safe_fallback(): void
    {
        $service = Mockery::mock(AiAgentService::class)->makePartial();
        $service->shouldReceive('getOpenAiModelForOrganization')->once()->andReturn('gpt-5-mini');
        $service->shouldReceive('openAiChat')->once()->andReturn([
            'message' => ['content' => json_encode([
                'status' => 'reject',
                'corrected_response' => '',
                'reason' => 'No verified invoice-payment evidence was supplied.',
            ])],
        ]);

        $fallback = 'We do not have enough verified information about invoice payment.';
        $result = $service->validateFinalAnswerAlignmentWithOpenAi(
            'How can I pay an invoice?',
            ['intent' => 'support'],
            'Unrelated product catalog.',
            'Here are three products.',
            $fallback,
            new Organization(['settings' => []]),
            'test-session'
        );

        $this->assertSame('reject', $result['status']);
        $this->assertSame($fallback, $result['response']);
    }

    public function test_validator_outage_preserves_the_already_generated_answer(): void
    {
        $service = Mockery::mock(AiAgentService::class)->makePartial();
        $service->shouldReceive('getOpenAiModelForOrganization')->once()->andReturn('gpt-5-mini');
        $service->shouldReceive('openAiChat')->once()->andThrow(new \RuntimeException('temporary outage'));

        $answer = 'We create professional residential floor plans for homeowners.';
        $result = $service->validateFinalAnswerAlignmentWithOpenAi(
            'What services do you provide?',
            ['intent' => 'general_info'],
            'Verified service information.',
            $answer,
            'We do not have enough information.',
            new Organization(['settings' => []]),
            'test-session'
        );

        $this->assertSame('validator_unavailable', $result['status']);
        $this->assertSame($answer, $result['response']);
        $this->assertFalse($result['validated']);
    }
}
