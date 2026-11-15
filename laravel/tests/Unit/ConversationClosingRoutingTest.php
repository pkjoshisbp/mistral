<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class ConversationClosingRoutingTest extends TestCase
{
    private function invoke(string $name, ...$args)
    {
        $controller = (new ReflectionClass(WidgetController::class))->newInstanceWithoutConstructor();
        return (new ReflectionMethod($controller, $name))->invoke($controller, ...$args);
    }

    public function test_gratitude_closes_without_starting_another_question(): void
    {
        foreach (['Okay thank you', 'ok thanks', 'thank you', 'Thanks a lot!', 'thx', 'धन्यवाद', 'ଧନ୍ୟବାଦ'] as $message) {
            $this->assertTrue($this->invoke('isGratitudeClosing', $message), $message);
        }
        foreach (['Okay', 'yes', 'thanks but what is the fee?', 'thank you, how to apply?', 'okay tell me more'] as $message) {
            $this->assertFalse($this->invoke('isGratitudeClosing', $message), $message);
        }
    }

    public function test_gratitude_and_real_questions_are_distinguished_by_acknowledgement_guard(): void
    {
        $this->assertTrue($this->invoke('isMinimalAcknowledgementMessage', 'Okay thank you'));
        $this->assertFalse($this->invoke('isMinimalAcknowledgementMessage', 'Thanks, how can I apply?'));
        $this->assertTrue($this->invoke('isAffirmativeFollowUp', 'Okay'));
        $this->assertFalse($this->invoke('isAffirmativeFollowUp', 'Okay thank you'));
    }

    public function test_closing_never_asks_another_question_or_repeats_contact_details(): void
    {
        $org = new Organization();
        $org->name = 'Example School';
        for ($i = 0; $i < 8; $i++) {
            $response = $this->invoke('buildContextualFarewellResponse',
                $org, 'sample-session', 'Visit our career page or contact HR.', []);
            $this->assertSame("You're welcome!", $response);
        }
    }

    public function test_response_length_guidance_preserves_essential_facts(): void
    {
        $guidance = $this->invoke('buildNonRepetitiveFollowUpInstruction');
        $this->assertStringContainsString('one or two short sentences', $guidance);
        $this->assertStringContainsString('Never omit newly relevant critical information', $guidance);
    }
}
