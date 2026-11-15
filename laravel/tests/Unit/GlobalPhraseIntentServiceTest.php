<?php

namespace Tests\Unit;

use App\Services\AiAgentService;
use App\Services\Widget\GlobalPhraseIntentService;
use Mockery;
use Tests\TestCase;

class GlobalPhraseIntentServiceTest extends TestCase
{
    public function test_standalone_greetings_and_real_requests_are_distinct(): void
    {
        $lexicon = new GlobalPhraseIntentService();
        foreach (['hi', 'hii', 'hlo', 'helo', 'helloo', 'halo', 'hy',
            'hello sir/madam', 'good morning', 'hello namaste'] as $s) {
            $this->assertTrue($lexicon->greeting($s), $s);
        }
        foreach (['hi I want to sell art', 'halo lighting fixture',
            'hello I need a refund', 'help please password', 'hindi teacher vacancy'] as $s) {
            $this->assertFalse($lexicon->greeting($s), $s);
        }
    }

    public function test_qdrant_hint_requires_corrobated_label_and_score_margin(): void
    {
        $lexicon = new GlobalPhraseIntentService();
        $ai = Mockery::mock(AiAgentService::class);
        $results = ['results' => [
            ['payload' => ['title' => 'pricing'], 'semantic_score' => 0.584],
            ['payload' => ['title' => 'contextual_confirmation'], 'semantic_score' => 0.427],
        ]];
        $ai->shouldReceive('enhancedSearch')->once()
            ->with('platform-global-intents', 'what are your rates', 3, ['skip_expansion' => true])
            ->andReturn($results);
        $hint = $lexicon->vectorIntentHint('what are your rates', ['intent' => 'unknown'], $ai);
        $this->assertSame('pricing', $hint['intent']);
        $this->assertSame(['faq', 'website', 'organization_data'], $hint['search_targets']);
    }

    public function test_vector_hint_does_not_override_existing_intent_or_product_route(): void
    {
        $lexicon = new GlobalPhraseIntentService();
        $ai = Mockery::mock(AiAgentService::class);
        $ai->shouldNotReceive('enhancedSearch');
        $this->assertNull($lexicon->vectorIntentHint('how much does this product cost',
            ['intent' => 'unknown'], $ai));
        $this->assertNull($lexicon->vectorIntentHint('what are your rates',
            ['intent' => 'follow_up'], $ai));
        $this->assertNull($lexicon->vectorIntentHint('halo lighting fixture',
            ['intent' => 'unknown'], $ai));
        $this->assertNull($lexicon->vectorIntentHint('when is next school holiday',
            ['intent' => 'unknown'], $ai));
    }

    public function test_ambiguous_vector_results_are_rejected(): void
    {
        $lexicon = new GlobalPhraseIntentService();
        $ai = Mockery::mock(AiAgentService::class);
        $ai->shouldReceive('enhancedSearch')->once()->andReturn(['results' => [
            ['payload' => ['title' => 'pricing'], 'semantic_score' => 0.65],
            ['payload' => ['title' => 'job_query'], 'semantic_score' => 0.61],
        ]]);
        $this->assertNull($lexicon->vectorIntentHint('what are your rates',
            ['intent' => 'unknown'], $ai));
    }
}
