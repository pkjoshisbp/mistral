<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use ReflectionMethod;
use Tests\TestCase;

class WidgetContactShortcutTest extends TestCase
{
    public function test_substantive_queries_do_not_trigger_a_generic_contact_reply(): void
    {
        foreach ([
            'I want to join in your institution',
            'How do I enroll my child in your school?',
            'I want to work with your organization',
            'Do you have teaching vacancies?',
            'What is the fee for admission?',
            'I am interested in purchasing your products',
        ] as $query) {
            $this->assertFalse($this->shortcut($query), $query);
        }
    }

    public function test_explicit_requests_for_contact_details_retain_the_shortcut(): void
    {
        foreach ([
            'What is your phone number?',
            'Please provide your email address',
            'How can I contact your support team?',
            'Where is your office located?',
        ] as $query) {
            $this->assertTrue($this->shortcut($query), $query);
        }
    }

    private function shortcut(string $query): bool
    {
        return (new ReflectionMethod(WidgetController::class, 'shouldUseDeterministicContactShortcut'))
            ->invoke(app(WidgetController::class), $query);
    }
}
