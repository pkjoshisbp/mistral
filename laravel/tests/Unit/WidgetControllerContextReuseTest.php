<?php

namespace Tests\Unit;

use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use App\Services\AiAgentService;
use App\Services\FaqFollowUpService;
use App\Services\FollowUpStateService;
use App\Services\Widget\Behaviors\IndianArtZoneWidgetBehavior;
use App\Services\Widget\OrganizationWidgetBehaviorRegistry;
use Mockery;
use ReflectionClass;
use Tests\TestCase;

class WidgetControllerContextReuseTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_personalized_greeting_uses_safe_first_name(): void
    {
        $controller = $this->controller();
        $organization = new Organization(['name' => 'Example School']);

        $greeting = $this->invokePrivate($controller, 'buildSimpleGreetingResponse', [
            $organization, ['name' => 'Eva Sharma'],
        ]);
        $this->assertSame('Hi Eva! Welcome to Example School. How can we help you today?', $greeting);

        $anonymous = $this->invokePrivate($controller, 'buildSimpleGreetingResponse', [
            $organization, ['name' => 'eva@example.com'],
        ]);
        $this->assertSame('Hello! Welcome to Example School. How can we help you today?', $anonymous);
    }

    public function test_short_yes_is_conversational_acknowledgement(): void
    {
        $controller = $this->controller();

        $this->assertTrue($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', ['Yes']));
        $this->assertTrue($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', ['Okay thank you']));
        $this->assertFalse($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', ['What are admission fees?']));
    }

    public function test_farewell_does_not_append_contact_details(): void
    {
        $controller = $this->controller();
        $organization = new Organization([
            'name' => 'Example School',
            'settings' => ['contact_email' => 'support@example.com', 'contact_phone' => '1234567890'],
        ]);
        $response = $this->invokePrivate($controller, 'buildContextualFarewellResponse', [
            $organization, 'test-session', '', ['name' => 'Eva Sharma'],
        ]);

        $this->assertStringNotContainsString('support@example.com', $response);
        $this->assertStringNotContainsString('1234567890', $response);
    }

    public function test_mobile_phone_allowed_is_not_contact_query(): void
    {
        $controller = $this->controller();

        $this->assertFalse($this->invokePrivate($controller, 'isContactQuery', [
            'Mobile phone allowed for entry hostel',
        ]));

        $this->assertTrue($this->invokePrivate($controller, 'isContactQuery', [
            'What is your phone number?',
        ]));
    }

    public function test_authoritative_department_phone_is_not_replaced_by_general_contact_phone(): void
    {
        $controller = $this->controller();
        $faqPhone = '9692312340';

        $preserved = $this->invokePrivate($controller, 'enforceOfficialContacts', [
            "Send your resume to HR or call {$faqPhone}.",
            'info@vedic.ac.in',
            '+918117812340',
            'https://vedic.ac.in',
            [$faqPhone],
        ]);
        $sanitized = $this->invokePrivate($controller, 'enforceOfficialContacts', [
            "Call {$faqPhone}.",
            'info@vedic.ac.in',
            '+918117812340',
            'https://vedic.ac.in',
        ]);

        $this->assertStringContainsString($faqPhone, $preserved);
        $this->assertStringContainsString('+918117812340', $sanitized);
    }

    public function test_new_salary_or_vacancy_request_cannot_repeat_previous_answer(): void
    {
        $controller = $this->controller();
        foreach (['Min salary AO', 'Any vacancy image', 'Which documents required?'] as $query) {
            $decision = $this->invokePrivate($controller, 'canReusePreviousAssistantAnswerForCurrentQuestion', [
                $query,
                'Please visit the careers page to apply.',
                [['title' => 'Current vacancies', 'content' => 'Visit the careers page', 'data_type' => 'faq']],
                ['use_context' => true], false, false, false, ['needs_retrieval' => false],
            ]);
            $this->assertFalse($decision['can_reuse'], $query);
            $this->assertSame('new_fact_request_requires_answer', $decision['reason']);
        }
    }

    public function test_fresh_topic_blocks_previous_answer_reuse(): void
    {
        $controller = $this->controller();

        $decision = $this->invokePrivate($controller, 'canReusePreviousAssistantAnswerForCurrentQuestion', [
            'Mobile phone allowed for entry hostel',
            'Yes, we provide separate hostel facilities for boys and girls.',
            [
                [
                    'title' => 'Are separate hostel facilities available for boys and girls?',
                    'content' => 'Separate hostel facilities are available.',
                    'category' => 'hostel',
                    'data_type' => 'faq',
                ],
            ],
            ['use_context' => true],
            false,
            false,
            false,
            ['needs_retrieval' => false],
        ]);

        $this->assertFalse($decision['can_reuse']);
        $this->assertSame('current_message_has_fresh_topic_signal', $decision['reason']);
    }

    public function test_relevance_rejection_blocks_previous_answer_reuse(): void
    {
        $controller = $this->controller();

        $decision = $this->invokePrivate($controller, 'canReusePreviousAssistantAnswerForCurrentQuestion', [
            'tell me more',
            'Yes, we provide separate hostel facilities for boys and girls.',
            [
                [
                    'title' => 'Are separate hostel facilities available for boys and girls?',
                    'content' => 'Separate hostel facilities are available.',
                    'category' => 'hostel',
                    'data_type' => 'faq',
                ],
            ],
            ['use_context' => false],
            true,
            false,
            false,
            ['needs_retrieval' => false],
        ]);

        $this->assertFalse($decision['can_reuse']);
        $this->assertSame('context_relevance_rejected_previous_context', $decision['reason']);
    }

    public function test_faq_match_is_formatted_as_candidate_context_for_model(): void
    {
        $controller = $this->controller();

        $context = $this->invokePrivate($controller, 'buildFaqMatchKnowledgeContext', [
            'Exact FAQ candidate',
            [
                'response' => '<p>Hostels have separate facilities for boys and girls.</p>',
                'payload' => [
                    'title' => 'Are separate hostel facilities available?',
                    'category' => 'hostel',
                    'follow_up' => 'Would you like hostel admission details?',
                ],
            ],
        ]);

        $this->assertStringContainsString('Exact FAQ candidate:', $context);
        $this->assertStringContainsString('Title: Are separate hostel facilities available?', $context);
        $this->assertStringContainsString('Category: hostel', $context);
        $this->assertStringContainsString('Answer: Hostels have separate facilities for boys and girls.', $context);
        $this->assertStringContainsString('Follow-up: Would you like hostel admission details?', $context);
    }

    public function test_faq_question_title_is_not_exposed_as_answer_context(): void
    {
        $controller = $this->controller();

        $context = $this->invokePrivate($controller, 'buildFaqMatchKnowledgeContext', [
            'Exact FAQ candidate',
            [
                'response' => '<p>Plans start with a free tier and paid tiers for higher token limits.</p>',
                'payload' => [
                    'title' => 'What pricing plans does AI Chat Support offer?',
                    'category' => 'pricing',
                    'data_type' => 'faq',
                ],
            ],
        ]);

        $this->assertStringNotContainsString('Title: What pricing plans does AI Chat Support offer?', $context);
        $this->assertStringContainsString('Category: pricing', $context);
        $this->assertStringContainsString('Answer: Plans start with a free tier and paid tiers for higher token limits.', $context);
    }

    public function test_deterministic_pricing_response_skips_faq_rows(): void
    {
        $controller = $this->controller();
        $organization = new Organization([
            'contact_email' => 'support@example.com',
            'contact_phone' => '+911234567890',
            'website' => 'https://example.com',
        ]);

        $response = $this->invokePrivate($controller, 'buildDeterministicPricingPlanResponse', [
            [
                [
                    'payload' => [
                        'title' => 'What pricing plans does AI Chat Support offer?',
                        'category' => 'pricing',
                        'data_type' => 'faq',
                        'content' => 'Question-style FAQ record that should not become a plan.',
                    ],
                ],
                [
                    'payload' => [
                        'category' => 'pricing',
                        'data_type' => 'info',
                        'csv' => [
                            'plan_name' => 'Basic',
                            'plan_type' => 'subscription',
                            'usd_price' => '19',
                            'inr_price' => '1900',
                            'token_limit' => '500000',
                            'features' => 'Email support',
                            'sort_order' => '1',
                        ],
                    ],
                ],
                [
                    'payload' => [
                        'category' => 'pricing',
                        'data_type' => 'info',
                        'csv' => [
                            'plan_name' => 'Starter',
                            'plan_type' => 'subscription',
                            'usd_price' => '49',
                            'inr_price' => '4900',
                            'token_limit' => '1500000',
                            'features' => 'Priority support',
                            'sort_order' => '2',
                        ],
                    ],
                ],
            ],
            'details of subscription plans?',
            $organization,
        ]);

        $this->assertIsString($response);
        $this->assertStringNotContainsString('What pricing plans does AI Chat Support offer?', $response);
        $this->assertStringContainsString('**Basic**', $response);
        $this->assertStringContainsString('**Starter**', $response);
    }

    public function test_question_shaped_that_is_it_is_not_treated_as_closing_acknowledgement(): void
    {
        $controller = $this->controller();

        $this->assertFalse($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', [
            "That's it?",
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', [
            "That's it",
        ]));
    }

    public function test_joined_thankyou_is_treated_as_a_closing_acknowledgement(): void
    {
        $controller = $this->controller();

        $this->assertTrue($this->invokePrivate($controller, 'isMinimalAcknowledgementMessage', [
            'thankyou',
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'isConversationEndingPhrase', [
            'thankyou',
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'isSimpleConversationalMessage', [
            'thankyou',
        ]));
    }

    public function test_query_understanding_rewrite_cannot_drop_an_explicit_topic(): void
    {
        $controller = $this->controller();
        $original = 'How can I sell paintings and do you help with shipping?';

        $query = $this->invokePrivate($controller, 'queryUnderstandingSearchQuery', [[
            'rewritten_query' => 'painting sales criteria',
        ], $original]);

        $this->assertSame($original, $query);
        $this->assertTrue($this->invokePrivate($controller, 'queryHasMultipleExplicitFacets', [$original]));
    }

    public function test_promo_query_detection_requires_promotion_intent(): void
    {
        $controller = $this->controller();

        $this->assertTrue($this->invokePrivate($controller, 'isPromoQuery', [
            'Do you have any discount coupons?',
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'isPromoQuery', [
            'Any sale offers available today?',
        ]));

        $this->assertFalse($this->invokePrivate($controller, 'isPromoQuery', [
            'I want to sale my art work but how',
        ]));
        $this->assertFalse($this->invokePrivate($controller, 'isPromoQuery', [
            'Is this painting for sale?',
        ]));
        $this->assertFalse($this->invokePrivate($controller, 'isPromoQuery', [
            'Can you make a special order?',
        ]));
    }

    public function test_context_audit_language_is_treated_as_visible_reasoning_leak(): void
    {
        $controller = $this->controller();

        $leaked = 'Hum samajh rahe hain — aap tent house mein painting online bechna chahti hain. Current context mein humein platform, payment method ya shipping options ki jankari nahi hai. Yeh context verify karta hai: - Aapka uddeshya: tent house mein paintings online bechna. Yeh context verify nahi karta: - Kaunsa online marketplace.';

        $this->assertTrue($this->invokePrivate($controller, 'looksLikeVisibleReasoningLeak', [$leaked]));
        $this->assertFalse($this->invokePrivate($controller, 'looksLikeVisibleReasoningLeak', [
            "We don't have enough verified information to answer that accurately right now. Please share a little more detail.",
        ]));
    }

    public function test_internal_reasoning_leak_fallback_is_customer_safe(): void
    {
        $controller = $this->controller();
        $organization = new Organization([
            'website' => 'https://example.com',
            'contact_email' => 'support@example.com',
            'contact_phone' => '+911234567890',
            'settings' => [
                'scope_instruction' => 'We provide an AI chat support platform for businesses',
            ],
        ]);

        $response = $this->invokePrivate($controller, 'buildInternalReasoningLeakFallbackResponse', [
            $organization,
            'Tent house mein painting online bechna chahti hun',
        ]);

        $this->assertStringContainsString("We don't have enough verified information", $response);
        $this->assertStringContainsString('Email: support@example.com', $response);
        $this->assertStringNotContainsString('Current context', $response);
        $this->assertStringNotContainsString('context', strtolower($response));
        $this->assertStringNotContainsString('retrieval', strtolower($response));
    }

    public function test_unsupported_no_context_gate_is_based_on_answerability_state(): void
    {
        $controller = $this->controller();
        $organization = new Organization([
            'website' => 'https://example.com',
        ]);

        $this->assertTrue($this->invokePrivate($controller, 'shouldUseUnsupportedNoContextFallback', [
            'I need help selling paintings through a tent rental business',
            $organization,
            '',
            false,
            null,
            false,
            false,
        ]));

        $this->assertFalse($this->invokePrivate($controller, 'shouldUseUnsupportedNoContextFallback', [
            'I need help selling paintings through a tent rental business',
            $organization,
            'Accepted knowledge base context',
            false,
            null,
            false,
            false,
        ]));

        $this->assertFalse($this->invokePrivate($controller, 'shouldUseUnsupportedNoContextFallback', [
            'I need help selling paintings through a tent rental business',
            $organization,
            '',
            false,
            ['response' => 'Accepted FAQ answer.'],
            false,
            false,
        ]));

        $this->assertFalse($this->invokePrivate($controller, 'shouldUseUnsupportedNoContextFallback', [
            'I feel worried about exam marks, please guide me',
            $organization,
            '',
            false,
            null,
            true,
            false,
        ]));
    }

    public function test_contextual_query_understanding_marks_ambiguous_criteria_as_follow_up(): void
    {
        $controller = $this->controller();
        $history = [
            ['role' => 'user', 'content' => 'How can I sell my paintings here?'],
            ['role' => 'assistant', 'content' => 'Create an artist profile and upload your artwork for review.'],
        ];

        $this->assertTrue($this->invokePrivate($controller, 'queryUnderstandingIndicatesFollowUp', [[
            'intent' => 'follow_up',
            'is_follow_up' => true,
            'rewritten_query' => 'criteria for selling paintings as an artist',
        ], $history]));

        $query = $this->invokePrivate($controller, 'buildRelatedFollowUpSearchQuery', [
            new Organization(['slug' => 'example']),
            'What are the criterias?',
            null,
            'How can I sell my paintings here?',
            'Create an artist profile and upload your artwork for review.',
            false,
            false,
            'criteria for selling paintings as an artist',
        ]);

        $this->assertSame('criteria for selling paintings as an artist', $query);
    }

    public function test_direct_faq_routing_is_reserved_for_simple_keyword_matches(): void
    {
        $controller = $this->controller();

        $this->assertTrue($this->invokePrivate($controller, 'shouldUseDirectFaqResponse', [
            'What are your opening hours?',
            [
            'match_source' => 'keyword_fallback',
            'response' => 'Verified FAQ answer.',
            ],
            false,
            false,
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'shouldUseDirectFaqResponse', [
            'Carrier',
            [
                'match_source' => 'organization_behavior:vedic-international-school:careers',
                'response' => 'Verified Vedic careers FAQ answer.',
            ],
            false,
            false,
        ]));
        $this->assertFalse($this->invokePrivate($controller, 'shouldUseDirectFaqResponse', [
            'I signed in but there is no option to upload my images',
            [
            'match_source' => 'organization_behavior:example:preferred_faq',
            'response' => 'Verified FAQ answer.',
            ],
            false,
            false,
        ]));
        $this->assertFalse($this->invokePrivate($controller, 'shouldUseDirectFaqResponse', [
            'How do I register?',
            [
            'match_source' => 'semantic',
            'response' => 'Semantic candidate.',
            ],
            false,
            false,
        ]));
        $this->assertFalse($this->invokePrivate($controller, 'shouldUseDirectFaqResponse', [
            'How do I register?',
            [
                'match_source' => 'keyword_fallback',
                'response' => 'Verified FAQ answer.',
            ],
            true,
            false,
        ]));
    }

    public function test_verified_faq_is_available_when_both_model_calls_fail(): void
    {
        $controller = $this->controller();

        $response = $this->invokePrivate($controller, 'verifiedFaqResponse', [[
            'match_source' => 'semantic',
            'response' => '<?xml encoding="UTF-8"><p>Create your profile &amp; upload your work.</p>',
        ]]);

        $this->assertSame('Create your profile & upload your work.', $response);
        $this->assertNull($this->invokePrivate($controller, 'verifiedFaqResponse', [null]));
    }

    public function test_model_failure_uses_verified_follow_up_payload_before_provider_error(): void
    {
        $controller = $this->controller();

        $response = $this->invokePrivate($controller, 'buildVerifiedKnowledgeFailureFallback', [
            'create an artist account of mine',
            null,
            [[
                'payload' => [
                    'data_type' => 'faq',
                    'content' => '<p>Create your artist profile and upload your artwork for review.</p>',
                ],
            ]],
            [],
            null,
            true,
            true,
        ]);

        $this->assertSame(
            "I can guide you, but I can't create or access the account on your behalf. Create your artist profile and upload your artwork for review.",
            $response
        );
    }

    public function test_rejected_context_is_not_used_as_a_model_failure_fallback(): void
    {
        $controller = $this->controller();

        $response = $this->invokePrivate($controller, 'buildVerifiedKnowledgeFailureFallback', [
            'Tell me about something else',
            null,
            [['payload' => ['data_type' => 'faq', 'content' => 'Stale answer.']]],
            [],
            'Previous stale answer.',
            true,
            false,
        ]);

        $this->assertNull($response);
    }

    public function test_broad_catalog_discovery_query_is_not_treated_as_exact_catalog_title(): void
    {
        $controller = $this->controller();

        $terms = $this->invokePrivate($controller, 'extractExplicitCatalogTerms', [
            'I need a painting under theme contemporary or devotional',
        ]);

        $this->assertSame([], $terms);
    }

    public function test_gpt_five_widget_budget_reserves_room_for_visible_output(): void
    {
        $controller = $this->controller();

        $options = $this->invokePrivate($controller, 'buildOpenAiWidgetOptions', [
            'gpt-5-mini',
            220,
            true,
        ]);

        $this->assertGreaterThanOrEqual(1420, $options['max_completion_tokens']);
        $this->assertSame('minimal', $options['reasoning_effort']);
        $this->assertSame(['type' => 'json_object'], $options['response_format']);
    }

    public function test_gpt_five_widget_budget_respects_configured_completion_ceiling(): void
    {
        config([
            'openai.max_completion_tokens' => 1800,
            'openai.widget_max_visible_tokens' => 1200,
            'openai.widget_reasoning_buffer_min_tokens' => 1200,
        ]);

        $controller = $this->controller();

        $options = $this->invokePrivate($controller, 'buildOpenAiWidgetOptions', [
            'gpt-5.1-mini',
            900,
            false,
        ]);

        $this->assertSame(1800, $options['max_completion_tokens']);
        $this->assertSame('low', $options['reasoning_effort']);
    }

    public function test_internal_decision_language_is_stripped_from_user_response(): void
    {
        $response = "If you want help choosing between the Free, Basic, or a credits package based on expected traffic, we don't need more info to list options; otherwise contact us at Email: support@ai-chat.support.";

        $clean = $this->invokePrivate($this->controller(), 'stripUserFacingInternalDecisionLanguage', [
            $response,
        ]);

        $this->assertStringContainsString('If you want help choosing between the Free, Basic, or a credits package based on expected traffic.', $clean);
        $this->assertStringContainsString('contact us at Email: support@ai-chat.support', $clean);
        $this->assertStringNotContainsString("don't need more info", strtolower($clean));
        $this->assertStringNotContainsString('list options', strtolower($clean));
    }

    public function test_internal_context_and_routing_sentences_are_stripped_from_user_response(): void
    {
        $response = 'CURRENT CONTEXT confirms pricing is available. Our plans are Free and Basic. Routing says policy_only is false.';

        $clean = $this->invokePrivate($this->controller(), 'stripUserFacingInternalDecisionLanguage', [
            $response,
        ]);

        $this->assertSame('Our plans are Free and Basic.', $clean);
    }

    public function test_resolved_subject_planning_label_is_stripped_without_losing_answer(): void
    {
        $response = "**Resolved subject:** Vedic International School — Class 2\n**Admissions status:** Yes, admissions are currently open.\n**How to apply:** Apply through the admissions page.";

        $clean = $this->invokePrivate($this->controller(), 'normalizeAiResponse', [
            $response,
        ]);

        $this->assertSame(
            "**Admissions status:** Yes, admissions are currently open.\n**How to apply:** Apply through the admissions page.",
            $clean
        );
        $this->assertStringNotContainsString('resolved subject', strtolower($clean));
    }

    public function test_resolved_subject_label_is_detected_as_visible_reasoning(): void
    {
        $this->assertTrue($this->invokePrivate($this->controller(), 'looksLikeVisibleReasoningLeak', [
            '**Resolved subject:** Vedic International School — Class 2',
        ]));
    }

    public function test_stored_ai_message_is_sanitized_but_visitor_message_is_unchanged(): void
    {
        $message = "**Resolved subject:** Vedic International School — Class 2\nAdmissions are currently open.";
        $controller = $this->controller();

        $this->assertSame(
            'Admissions are currently open.',
            $this->invokePrivate($controller, 'normalizeStoredWidgetMessage', [$message, 'ai'])
        );
        $this->assertSame(
            $message,
            $this->invokePrivate($controller, 'normalizeStoredWidgetMessage', [$message, 'user'])
        );
    }

    public function test_shopify_json_envelope_can_be_unwrapped_without_another_model_call(): void
    {
        $raw = json_encode([
            'response' => 'The slide is 75 x 25 mm and 1-1.2 mm thick.',
            'entity' => 'product',
            'resolved_anchor' => 'MCS31F',
            'anchor_facets' => ['size'],
            'topics_covered' => ['product size'],
            'follow_up' => null,
        ], JSON_UNESCAPED_SLASHES);

        $envelope = $this->invokePrivate($this->controller(), 'extractOneCallEnvelope', [$raw]);

        $this->assertSame('The slide is 75 x 25 mm and 1-1.2 mm thick.', $envelope['response']);
        $this->assertSame('MCS31F', $envelope['structured_state']['resolved_anchor']);
    }

    public function test_query_understanding_targets_gate_shopify_lookup(): void
    {
        $controller = $this->controller();

        $this->assertFalse($this->invokePrivate($controller, 'queryUnderstandingAllowsShopifyLookup', [[
            'intent' => 'support',
            'search_targets' => ['actions', 'website', 'organization_data', 'faq'],
        ]]));
        $this->assertTrue($this->invokePrivate($controller, 'queryUnderstandingAllowsShopifyLookup', [[
            'intent' => 'product_search',
            'search_targets' => ['shopify_products'],
        ]]));
        $this->assertFalse($this->invokePrivate($controller, 'queryUnderstandingAllowsShopifyLookup', [null]));

        $this->assertFalse($this->invokePrivate($controller, 'queryUnderstandingAllowsKnowledgeRetrieval', [[
            'intent' => 'callback_request',
            'search_targets' => ['actions'],
        ]]));
        $this->assertTrue($this->invokePrivate($controller, 'queryUnderstandingAllowsKnowledgeRetrieval', [[
            'intent' => 'job_query',
            'search_targets' => ['organization_data', 'website', 'faq'],
        ]]));
    }

    public function test_authoritative_query_understanding_overrides_regex_shortcuts(): void
    {
        $controller = $this->controller();
        $supportAnalysis = ['intent' => 'support', 'confidence' => 0.9];

        $this->assertTrue($this->invokePrivate($controller, 'hasAuthoritativeQueryUnderstanding', [$supportAnalysis]));
        $this->assertFalse($this->invokePrivate($controller, 'queryUnderstandingIntentMatches', [
            $supportAnalysis,
            ['contact'],
            true,
        ]));
        $this->assertTrue($this->invokePrivate($controller, 'queryUnderstandingIntentMatches', [
            ['intent' => 'unknown', 'confidence' => 0.2],
            ['contact'],
            true,
        ]));
    }

    public function test_explicit_sku_no_match_response_does_not_list_unrelated_products(): void
    {
        $organization = new Organization(['settings' => []]);
        $response = $this->invokePrivate($this->controller(), 'buildShopifySpecificNoMatchResponse', [
            'SKU: MISSING1',
            [
                'query_type' => 'products',
                'specific_match' => false,
                'data' => [[
                    'title' => 'Unrelated Forceps',
                    'price' => '11.67',
                    'currency' => 'USD',
                ]],
            ],
            $organization,
        ]);

        $this->assertStringContainsString("couldn't find", $response);
        $this->assertStringNotContainsString('Unrelated Forceps', $response);
        $this->assertStringNotContainsString('closest catalog items', strtolower($response));
    }

    public function test_exact_sku_response_uses_verified_product_specs_without_model_inference(): void
    {
        $organization = new Organization([
            'contact_email' => 'support@example.com',
            'website' => 'https://example.com',
            'settings' => [],
        ]);
        $response = $this->invokePrivate($this->controller(), 'buildStructuredShopifyExactSkuResponse', [
            'item SKU: MCS31F, what size? can we have a sample?',
            [
                'query_type' => 'products',
                'specific_match' => true,
                'data' => [[
                    'title' => 'Plain Frosted Slides',
                    'description' => 'Pre-cleaned. 75X25mm (3"X1"). 1-1.2mm Thick. 72 pcs.',
                    'price' => '7.77',
                    'currency' => 'USD',
                    'available' => true,
                    'inventory' => 1100,
                    'url' => 'https://example.com/products/plain-frosted-slides',
                    'skus' => ['MCS31F'],
                    'variants' => [['title' => 'Default Title']],
                ]],
            ],
            $organization,
        ]);

        $this->assertStringContainsString('**SKU:** MCS31F', $response);
        $this->assertStringContainsString('75X25mm', $response);
        $this->assertStringContainsString('1-1.2mm Thick', $response);
        $this->assertStringContainsString('72 pcs', $response);
        $this->assertStringContainsString('In stock (1,100 available)', $response);
        $this->assertStringContainsString('Sample availability, cost, and lead time are not listed', $response);
        $this->assertStringNotContainsString("don't have SKU", $response);
    }

    public function test_xml_prefixed_faq_content_is_preserved_for_model_context(): void
    {
        $text = $this->invokePrivate($this->controller(), 'htmlToPlainWithLinks', [
            '<?xml encoding="UTF-8"><p>We create professional residential floor plans.</p>',
        ]);

        $this->assertSame('We create professional residential floor plans.', $text);
    }

    public function test_alignment_context_includes_trusted_organization_profile(): void
    {
        $organization = new Organization([
            'name' => 'Example Plans',
            'description' => 'We create residential plans.',
            'website' => 'https://example.test',
            'contact_email' => 'hello@example.test',
        ]);

        $context = $this->invokePrivate($this->controller(), 'buildFinalAnswerVerifiedContext', [
            $organization,
            'Content: Verified service detail.',
        ]);

        $this->assertStringContainsString('Description: We create residential plans.', $context);
        $this->assertStringContainsString('Official email: hello@example.test', $context);
        $this->assertStringContainsString('Content: Verified service detail.', $context);
    }

    public function test_simple_greeting_is_deterministic(): void
    {
        $organization = new Organization(['name' => 'Example Plans']);

        $this->assertSame(
            'Hello! Welcome to Example Plans. How can we help you today?',
            $this->invokePrivate($this->controller(), 'buildSimpleGreetingResponse', [$organization])
        );
    }

    public function test_elongated_greeting_spellings_are_recognized(): void
    {
        $controller = $this->controller();

        foreach (['Hii', 'hiii!', 'Helloo', 'Heyyy'] as $greeting) {
            $this->assertTrue(
                $this->invokePrivate($controller, 'isGreetingOnlyMessage', [$greeting]),
                "Expected [{$greeting}] to be recognized as a greeting."
            );
            $this->assertTrue(
                $this->invokePrivate($controller, 'isSimpleConversationalMessage', [$greeting]),
                "Expected [{$greeting}] to be recognized as a conversational message."
            );
        }

        $this->assertFalse($this->invokePrivate($controller, 'isGreetingOnlyMessage', ['history']));
    }

    public function test_widget_testing_prefix_does_not_distort_retrieval_intent(): void
    {
        $controller = $this->controller();

        $this->assertSame(
            'floorplan?',
            $this->invokePrivate($controller, 'stripWidgetTestingPrefix', ['testing : floorplan?'])
        );
        $this->assertSame(
            'your services',
            $this->invokePrivate($controller, 'stripWidgetTestingPrefix', ['test - your services'])
        );
    }

    public function test_explicit_service_declines_are_handled_before_ai_routing(): void
    {
        $controller = $this->controller();

        $this->assertTrue($this->invokePrivate($controller, 'isExplicitServiceDecline', ['No thanks']));
        $this->assertTrue($this->invokePrivate($controller, 'isExplicitServiceDecline', ["I don't want any services"]));
        $this->assertTrue($this->invokePrivate($controller, 'isExplicitServiceDecline', ['I am not interested in your services']));
        $this->assertFalse($this->invokePrivate($controller, 'isExplicitServiceDecline', ['I need your services']));
        $this->assertSame(
            'No problem. Take care!',
            $this->invokePrivate($controller, 'buildServiceDeclineResponse', ['No thanks'])
        );
        $this->assertSame(
            "Understood. We won't continue with service information. Take care!",
            $this->invokePrivate($controller, 'buildServiceDeclineResponse', ["I don't want any services"])
        );
    }

    public function test_no_context_fallback_does_not_inject_unrelated_scope_instruction(): void
    {
        $controller = $this->controller();
        $organization = new Organization([
            'website' => 'https://example.com',
            'contact_email' => 'support@example.com',
            'contact_phone' => '+911234567890',
            'settings' => [
                'scope_instruction' => 'We sell artworks and do not provide standalone shipping services.',
            ],
        ]);
        $organization->id = 999;

        $response = $this->invokePrivate($controller, 'buildUnsupportedNoContextFallbackResponse', [
            $organization,
            'Will it definitely be published?',
        ]);

        $this->assertStringContainsString("We don't have enough information about your query right now.", $response);
        $this->assertStringContainsString('Email: support@example.com', $response);
        $this->assertStringNotContainsString('shipping', strtolower($response));
        $this->assertStringNotContainsString('sell artworks', strtolower($response));
    }

    public function test_visitor_continuity_key_is_stable_for_same_email_and_not_name_only(): void
    {
        $controller = $this->controller();

        $a = $this->invokePrivate($controller, 'buildVisitorContinuityKey', [[
            'email' => ' Test.User@Example.com ',
            'name' => 'Test User',
        ]]);
        $b = $this->invokePrivate($controller, 'buildVisitorContinuityKey', [[
            'email' => 'test.user@example.com',
            'name' => 'Different Display Name',
        ]]);
        $nameOnly = $this->invokePrivate($controller, 'buildVisitorContinuityKey', [[
            'name' => 'Test User',
        ]]);

        $this->assertNotNull($a);
        $this->assertSame($a, $b);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $a);
        $this->assertNull($nameOnly);
    }

    private function controller(): WidgetController
    {
        $aiAgent = Mockery::mock(AiAgentService::class);
        $faqFollowUp = Mockery::mock(FaqFollowUpService::class);
        $followUpState = Mockery::mock(FollowUpStateService::class);
        $organizationBehaviors = new OrganizationWidgetBehaviorRegistry(
            new IndianArtZoneWidgetBehavior()
        );

        return new WidgetController($aiAgent, $faqFollowUp, $followUpState, $organizationBehaviors);
    }

    private function invokePrivate(WidgetController $controller, string $method, array $arguments = []): mixed
    {
        $reflection = new ReflectionClass($controller);
        $method = $reflection->getMethod($method);
        $method->setAccessible(true);

        return $method->invokeArgs($controller, $arguments);
    }
}
