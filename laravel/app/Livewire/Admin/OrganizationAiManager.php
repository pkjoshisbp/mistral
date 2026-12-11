<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Organization;
use App\Models\AdminSetting;
use Illuminate\Support\Facades\Log;

class OrganizationAiManager extends Component
{
    public $organizations;
    public $selectedOrganization;
    public $aiBackendType;
    public $aiModelProvider;
    public $aiModel;
    public $availableModels = [];
    public $showSettings = false;
    public $assistantDisplayName;
    public $intentStrategy;
    public $intentRuleThreshold = 0.8;
    public $intentEmbeddingThreshold = 0.75;
    public $intentUseLlm = true;
    public $intentLlmModel;
    public $intentLlmMaxTokens = 64;
    public $intentLlmTemperature = 0.1;
    public $intentLlmTopP = 0.85;
    public $intentLlmRepeatPenalty = 1.05;
    public $orgType;
    public $notifyNewChatEnabled = false;
    public $notifyChatEmailEnabled = false;
    public $notifyChatEmails = '';
    public $notifyChatEmailMode = 'immediate';
    public $notifyChatEmailIntervalMinutes = 10;
    public $widgetFeedbackEnabled = true;
    public $notifyVisitorOnAgentReply = false;
    public $agentReplyVisitorEmailInactiveMinutes = 30;
    public $leadNotifyEnabled = false;
    public $leadNotifyEmails = '';
    public $leadNotifyWebhookUrl = '';
    public $leadNotifyQualifiedOnly = true;
    public $agentAvailability = 'auto';
    public $handoffOfflineMessage = '';
    public $escalationNotifyEnabled = false;
    public $escalationNotifyEmails = '';
    public $escalationEmailConfidenceThreshold = 0.4;
    public $businessHours = '';
    public $businessHoursMode = 'selector';
    public $businessHoursStartTime = '';
    public $businessHoursEndTime = '';
    public $businessHoursTimezone = 'IST';
    public $holidayDates = '';
    public $seasonalPromotions = '';
    public $promoCodes = '';
    public $responseTone = 'friendly';
    public $responseLanguage = 'auto';
    public $verifiedOnlyMode = false;
    public $guardrailCategories = [];
    public $approvedSensitiveCategories = [];
    public $pricingActionRequiresKeywords = false;
    public $queryTranslationMap = '';
    public $queryAliasMap = '';
    public $scopeInstruction = '';
    public $intentKeywords = [
        'booking' => '',
        'pricing' => '',
        'realtime_data' => '',
        'lookup' => '',
        'static_info' => ''
    ];
    public $routeSignalKeywords = [
        'availability_checks' => '',
        'pricing_requests' => '',
        'fulfillment_questions' => '',
        'policy_questions' => '',
        'schedule_questions' => '',
    ];

    protected $rules = [
        'aiBackendType' => 'required|in:ollama,llamacpp',
        'aiModelProvider' => 'required|in:llama,openai',
        'aiModel' => 'required|string',
        'assistantDisplayName' => 'nullable|string|max:60',
        'intentStrategy' => 'required|in:rules_only,rules_then_embedding,rules_then_llm,hybrid',
        'intentRuleThreshold' => 'required|numeric|min:0|max:1',
        'intentEmbeddingThreshold' => 'required|numeric|min:0|max:1',
        'intentUseLlm' => 'boolean',
        'intentLlmModel' => 'nullable|string',
        'intentLlmMaxTokens' => 'required|integer|min:16|max:256',
        'intentLlmTemperature' => 'required|numeric|min:0|max:1',
        'intentLlmTopP' => 'required|numeric|min:0|max:1',
        'intentLlmRepeatPenalty' => 'required|numeric|min:0.8|max:1.5',
        'responseTone' => 'required|string|max:30',
        'responseLanguage' => 'required|string|max:30',
        'verifiedOnlyMode' => 'boolean',
        'guardrailCategories' => 'nullable|array',
        'approvedSensitiveCategories' => 'nullable|array',
        'queryTranslationMap' => 'nullable|string|max:12000',
        'queryAliasMap' => 'nullable|string|max:12000',
        'scopeInstruction' => 'nullable|string|max:2000',
        'notifyNewChatEnabled' => 'boolean',
        'notifyChatEmailMode' => 'required|in:immediate,digest',
        'notifyChatEmailIntervalMinutes' => 'required|integer|min:1|max:120',
        'widgetFeedbackEnabled' => 'boolean',
        'notifyVisitorOnAgentReply' => 'boolean',
        'agentReplyVisitorEmailInactiveMinutes' => 'required|integer|min:0|max:10080',
        'escalationEmailConfidenceThreshold' => 'required|numeric|min:0|max:1'
    ];

    public function getBusinessHoursPreviewProperty(): string
    {
        if ($this->businessHoursMode === 'selector' && $this->businessHoursStartTime && $this->businessHoursEndTime) {
            return $this->buildBusinessHoursString();
        }

        return trim((string) $this->businessHours);
    }

    public function mount()
    {
        $this->organizations = Organization::orderBy('name')->get();
        $this->loadAvailableModels();
    }

    public function selectOrganization($orgId)
    {
        $this->selectedOrganization = Organization::find($orgId);
        $this->loadOrganizationAiSettings();
        $this->showSettings = true;
    }

    public function loadOrganizationAiSettings()
    {
        if (!$this->selectedOrganization) return;

        $settings = $this->selectedOrganization->settings ?? [];
        
        // Load organization-specific settings or fallback to global admin settings
        $this->aiBackendType = $settings['ai_backend_type'] ?? AdminSetting::get('ai_backend_type', 'ollama');
        $this->aiModelProvider = $settings['ai_model_provider'] ?? AdminSetting::get('ai_model_provider', 'openai');
        $this->loadAvailableModels();
        if ($this->aiModelProvider === 'openai') {
            $this->aiModel = $settings['openai_model']
                ?? $settings['ai_model']
                ?? AdminSetting::get('openai_default_model', 'gpt-6.1-terra');
        } else {
            $defaultLlamaModel = $this->aiBackendType === 'llamacpp'
                ? AdminSetting::get('llamacpp_model_repo', 'llama-3.2-3b-instruct-q4_k_m.gguf')
                : AdminSetting::get('llama_default_model', 'llama3.2:3b');
            $this->aiModel = $settings['llama_model']
                ?? $settings['ai_model']
                ?? $defaultLlamaModel;
        }
        $this->syncAiModelSelection();
        $this->assistantDisplayName = $settings['assistant_display_name'] ?? 'AI Assistant';

        $this->orgType = $settings['org_type'] ?? null;
        $this->notifyNewChatEnabled = (bool) ($settings['notify_new_chat_enabled'] ?? false);
        $this->notifyChatEmailEnabled = (bool) ($settings['notify_chat_email_enabled'] ?? false);
        $this->notifyChatEmails = $this->keywordsToString($settings['notify_chat_emails'] ?? []);
        $this->notifyChatEmailMode = $settings['notify_chat_email_mode'] ?? 'immediate';
        $this->notifyChatEmailIntervalMinutes = (int) ($settings['notify_chat_email_interval_minutes'] ?? 10);
        $this->widgetFeedbackEnabled = array_key_exists('widget_feedback_enabled', $settings)
            ? (bool) $settings['widget_feedback_enabled']
            : true;
        $this->notifyVisitorOnAgentReply = (bool) ($settings['notify_visitor_on_agent_reply'] ?? false);
        $this->agentReplyVisitorEmailInactiveMinutes = (int) ($settings['agent_reply_visitor_email_inactive_minutes'] ?? 30);
        $this->leadNotifyEnabled = (bool) ($settings['lead_notify_enabled'] ?? false);
        $this->leadNotifyEmails = $this->keywordsToString($settings['lead_notify_emails'] ?? []);
        $this->leadNotifyWebhookUrl = $settings['lead_notify_webhook_url'] ?? '';
        $this->leadNotifyQualifiedOnly = (bool) ($settings['lead_notify_qualified_only'] ?? true);
        $this->agentAvailability = $settings['agent_availability'] ?? 'auto';
        $this->handoffOfflineMessage = $settings['handoff_offline_message'] ?? '';
        $this->escalationNotifyEnabled = (bool) ($settings['escalation_notify_enabled'] ?? false);
        $this->escalationNotifyEmails = $this->keywordsToString($settings['escalation_notify_emails'] ?? []);
        $this->escalationEmailConfidenceThreshold = (float) ($settings['escalation_email_confidence_threshold'] ?? 0.4);
        $this->businessHours = $settings['business_hours'] ?? '';
        $this->syncBusinessHoursSelector();
        $this->holidayDates = $this->keywordsToString($settings['holiday_dates'] ?? []);
        $this->seasonalPromotions = $settings['seasonal_promotions'] ?? '';
        $this->promoCodes = $settings['promo_codes'] ?? '';
        $this->responseTone = $settings['response_tone'] ?? 'friendly';
        $this->responseLanguage = $settings['response_language'] ?? 'auto';
        $this->verifiedOnlyMode = (bool) ($settings['verified_only_mode'] ?? false);
        $this->guardrailCategories = $settings['guardrail_categories'] ?? [];
        $this->approvedSensitiveCategories = $settings['approved_sensitive_categories'] ?? [];
        $this->pricingActionRequiresKeywords = (bool) ($settings['pricing_action_requires_keywords'] ?? false);
        $splitNormalizationMaps = $this->splitQueryNormalizationSettings(
            $settings['query_translation_map'] ?? '',
            $settings['query_alias_map'] ?? ''
        );
        $this->queryTranslationMap = $splitNormalizationMaps['translations'];
        $this->queryAliasMap = $splitNormalizationMaps['aliases'];
        $this->scopeInstruction = (string) ($settings['scope_instruction'] ?? '');
        $storedKeywords = $settings['intent_keywords'] ?? [];
        $this->intentKeywords = [
            'booking' => $this->keywordsToString($storedKeywords['booking'] ?? []),
            'pricing' => $this->keywordsToString($storedKeywords['pricing'] ?? []),
            'realtime_data' => $this->keywordsToString($storedKeywords['realtime_data'] ?? []),
            'lookup' => $this->keywordsToString($storedKeywords['lookup'] ?? []),
            'static_info' => $this->keywordsToString($storedKeywords['static_info'] ?? [])
        ];
        $storedRouteKeywords = $this->normalizeRouteSignalKeywords($settings['route_signal_keywords'] ?? []);
        $this->routeSignalKeywords = [
            'availability_checks' => $this->keywordsToString($storedRouteKeywords['availability_checks'] ?? []),
            'pricing_requests' => $this->keywordsToString($storedRouteKeywords['pricing_requests'] ?? []),
            'fulfillment_questions' => $this->keywordsToString($storedRouteKeywords['fulfillment_questions'] ?? []),
            'policy_questions' => $this->keywordsToString($storedRouteKeywords['policy_questions'] ?? []),
            'schedule_questions' => $this->keywordsToString($storedRouteKeywords['schedule_questions'] ?? []),
        ];

        $this->intentStrategy = $settings['intent_strategy'] ?? AdminSetting::get('intent_strategy', 'hybrid');
        $this->intentRuleThreshold = (float) ($settings['intent_rule_threshold'] ?? AdminSetting::get('intent_rule_threshold', 0.8));
        $this->intentEmbeddingThreshold = (float) ($settings['intent_embedding_threshold'] ?? AdminSetting::get('intent_embedding_threshold', 0.75));
        $this->intentUseLlm = (bool) ($settings['intent_use_llm'] ?? AdminSetting::get('intent_use_llm', true));
        $this->intentLlmModel = $settings['intent_llm_model'] ?? AdminSetting::get('intent_llm_model', 'llama3.2:1b');
        $this->intentLlmMaxTokens = (int) ($settings['intent_llm_max_tokens'] ?? AdminSetting::get('intent_llm_max_tokens', 64));
        $this->intentLlmTemperature = (float) ($settings['intent_llm_temperature'] ?? AdminSetting::get('intent_llm_temperature', 0.1));
        $this->intentLlmTopP = (float) ($settings['intent_llm_top_p'] ?? AdminSetting::get('intent_llm_top_p', 0.85));
        $this->intentLlmRepeatPenalty = (float) ($settings['intent_llm_repeat_penalty'] ?? AdminSetting::get('intent_llm_repeat_penalty', 1.05));
    }

    private function syncBusinessHoursSelector(): void
    {
        $raw = trim((string) $this->businessHours);
        if ($raw === '') {
            $this->businessHoursMode = 'selector';
            $this->businessHoursStartTime = '';
            $this->businessHoursEndTime = '';
            $this->businessHoursTimezone = $this->businessHoursTimezone ?: 'IST';
            return;
        }

        $parsed = $this->parseBusinessHoursForSelector($raw);
        if ($parsed) {
            $this->businessHoursMode = 'selector';
            $this->businessHoursStartTime = $parsed['start'];
            $this->businessHoursEndTime = $parsed['end'];
            $this->businessHoursTimezone = $parsed['timezone'];
        } else {
            $this->businessHoursMode = 'text';
        }
    }

    private function parseBusinessHoursForSelector(string $raw): ?array
    {
        $line = trim(preg_split('/\r?\n|;/', $raw)[0] ?? '');
        if ($line === '') {
            return null;
        }

        if (!preg_match('/(\d{1,2}(?:[:\.]\d{2})?\s*(?:am|pm)?)[\s\-to]+(\d{1,2}(?:[:\.]\d{2})?\s*(?:am|pm)?)/i', $line, $match)) {
            return null;
        }

        $start = $this->normalizeTo24Hour($match[1]);
        $end = $this->normalizeTo24Hour($match[2]);
        if (!$start || !$end) {
            return null;
        }

        $timezone = $this->extractTimezoneAbbr($raw) ?: 'IST';

        return [
            'start' => $start,
            'end' => $end,
            'timezone' => $timezone,
        ];
    }

    private function extractTimezoneAbbr(string $raw): ?string
    {
        $matches = [];
        if (!preg_match_all('/\b([A-Z]{2,4})\b/', $raw, $matches)) {
            return null;
        }

        $known = ['IST','UTC','GMT','EST','EDT','CST','CDT','MST','MDT','PST','PDT'];
        foreach ($matches[1] as $abbr) {
            $abbr = strtoupper($abbr);
            if (in_array($abbr, $known, true)) {
                return $abbr;
            }
        }

        return null;
    }

    private function normalizeTo24Hour(string $time): ?string
    {
        $clean = strtolower(trim($time));
        $clean = str_replace('.', ':', $clean);

        $ampm = null;
        if (preg_match('/(am|pm)$/', $clean, $m)) {
            $ampm = $m[1];
            $clean = trim(preg_replace('/(am|pm)$/', '', $clean));
        }

        if (!preg_match('/^(\d{1,2})(?::(\d{2}))?$/', $clean, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) ? (int) $m[2] : 0;
        if ($hour > 23) {
            return null;
        }
        if ($minute > 59) {
            $minute = 59;
        }

        if ($ampm) {
            if ($hour === 12) {
                $hour = $ampm === 'am' ? 0 : 12;
            } elseif ($ampm === 'pm') {
                $hour += 12;
            }
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private function formatTo12Hour(string $time): string
    {
        if (!preg_match('/^(\d{2}):(\d{2})$/', $time, $m)) {
            return $time;
        }

        $hour = (int) $m[1];
        $minute = (int) $m[2];
        $ampm = $hour >= 12 ? 'PM' : 'AM';
        $hour = $hour % 12;
        if ($hour === 0) {
            $hour = 12;
        }

        return sprintf('%02d:%02d%s', $hour, $minute, $ampm);
    }

    private function buildBusinessHoursString(): string
    {
        $start = $this->formatTo12Hour($this->businessHoursStartTime);
        $end = $this->formatTo12Hour($this->businessHoursEndTime);
        $tz = trim((string) $this->businessHoursTimezone) ?: 'IST';

        return trim("{$start}-{$end} {$tz}");
    }

    public function loadAvailableModels()
    {
        $openAiModels = $this->getOpenAiModelOptions();

        // Define available models based on provider type
        $this->availableModels = [
            'ollama' => [
                'llama' => [
                    'llama3.2:3b' => 'Llama 3.2 3B (Fast)',
                    'llama3.2:1b' => 'Llama 3.2 1B (Fastest)', 
                    'mistral:7b' => 'Mistral 7B',
                    'codellama:7b' => 'Code Llama 7B'
                ],
                'openai' => $openAiModels,
            ],
            'llamacpp' => [
                'llama' => [
                    'llama-3.2-3b-instruct-q4_k_m.gguf' => 'Llama 3.2 3B (Q4_K_M)',
                    'llama-3.2-1b-instruct-q4_k_m.gguf' => 'Llama 3.2 1B (Q4_K_M)',
                    'llama-3.1-8b-instruct-q4_k_m.gguf' => 'Llama 3.1 8B (Q4_K_M)'
                ],
                'openai' => $openAiModels,
            ]
        ];
    }

    private function getOpenAiModelOptions(): array
    {
        $models = [
            'gpt-5.4-mini' => 'GPT-5.4 mini',
            'gpt-5.4' => 'GPT-5.4',
            'gpt-6.1-terra' => 'GPT-6.1 Terra (Default)',
            'gpt-6-luna' => 'GPT-6 Luna',
            'gpt-5-mini' => 'GPT-5 mini (Deprecated)',
            'gpt-5.1-mini' => 'GPT-5.1 mini (requires account access)',
            'gpt-5' => 'GPT-5',
            'gpt-5.1' => 'GPT-5.1',
            'gpt-4.1' => 'GPT-4.1',
            'gpt-4.1-mini' => 'GPT-4.1 mini',
            'gpt-4o' => 'GPT-4o',
            'gpt-4o-mini' => 'GPT-4o mini',
        ];

        $configured = trim((string) AdminSetting::get('openai_default_model', 'gpt-6.1-terra'));
        if ($configured !== '' && !isset($models[$configured])) {
            $models = [$configured => $configured . ' (Configured Default)'] + $models;
        }

        return $models;
    }

    private function syncAiModelSelection(): void
    {
        $models = $this->getModelsForCurrentProvider();
        if (empty($models)) {
            $this->aiModel = '';
            return;
        }

        if (!$this->aiModel || !array_key_exists($this->aiModel, $models)) {
            $this->aiModel = array_key_first($models);
        }
    }

    public function updatedAiModelProvider(): void
    {
        $this->syncAiModelSelection();
    }

    public function updatedAiBackendType(): void
    {
        $this->syncAiModelSelection();
    }

    public function saveAiSettings()
    {
        $this->validate();

        if (!$this->selectedOrganization) {
            session()->flash('error', 'No organization selected.');
            return;
        }

        try {
            $currentSettings = $this->selectedOrganization->settings ?? [];
            
            // Update AI model settings
            $currentSettings['ai_backend_type'] = $this->aiBackendType;
            $currentSettings['ai_model_provider'] = $this->aiModelProvider;
            $currentSettings['ai_model'] = $this->aiModel;
            if ($this->aiModelProvider === 'openai') {
                $currentSettings['openai_model'] = $this->aiModel;
                unset($currentSettings['llama_model']);
            } else {
                $currentSettings['llama_model'] = $this->aiModel;
                unset($currentSettings['openai_model']);
            }
            // Assistant branding
            if ($this->assistantDisplayName !== null) {
                $trimmed = trim($this->assistantDisplayName);
                $currentSettings['assistant_display_name'] = $trimmed !== '' ? $trimmed : 'AI Assistant';
            }

            if ($this->orgType !== null) {
                $currentSettings['org_type'] = $this->orgType;
            }

            $currentSettings['notify_new_chat_enabled'] = (bool) $this->notifyNewChatEnabled;
            $currentSettings['notify_chat_email_enabled'] = (bool) $this->notifyChatEmailEnabled;
            $currentSettings['notify_chat_emails'] = $this->stringToKeywords($this->notifyChatEmails ?? '');
            $currentSettings['notify_chat_email_mode'] = $this->notifyChatEmailMode ?? 'immediate';
            $currentSettings['notify_chat_email_interval_minutes'] = (int) ($this->notifyChatEmailIntervalMinutes ?? 10);
            $currentSettings['widget_feedback_enabled'] = (bool) $this->widgetFeedbackEnabled;
            $currentSettings['notify_visitor_on_agent_reply'] = (bool) $this->notifyVisitorOnAgentReply;
            $currentSettings['agent_reply_visitor_email_inactive_minutes'] = (int) ($this->agentReplyVisitorEmailInactiveMinutes ?? 30);
            $currentSettings['lead_notify_enabled'] = (bool) $this->leadNotifyEnabled;
            $currentSettings['lead_notify_emails'] = $this->stringToKeywords($this->leadNotifyEmails ?? '');
            $currentSettings['lead_notify_webhook_url'] = trim((string) $this->leadNotifyWebhookUrl) ?: null;
            $currentSettings['lead_notify_qualified_only'] = (bool) $this->leadNotifyQualifiedOnly;
            $currentSettings['agent_availability'] = $this->agentAvailability ?: 'auto';
            $currentSettings['handoff_offline_message'] = trim((string) $this->handoffOfflineMessage) ?: null;
            $currentSettings['escalation_notify_enabled'] = (bool) $this->escalationNotifyEnabled;
            $currentSettings['escalation_notify_emails'] = $this->stringToKeywords($this->escalationNotifyEmails ?? '');
            $currentSettings['escalation_email_confidence_threshold'] = (float) ($this->escalationEmailConfidenceThreshold ?? 0.4);
            if ($this->businessHoursMode === 'selector' && $this->businessHoursStartTime && $this->businessHoursEndTime) {
                $currentSettings['business_hours'] = $this->buildBusinessHoursString();
            } else {
                $currentSettings['business_hours'] = trim((string) $this->businessHours) ?: null;
            }
            $currentSettings['holiday_dates'] = $this->stringToKeywords($this->holidayDates ?? '');
            $currentSettings['seasonal_promotions'] = trim((string) $this->seasonalPromotions) ?: null;
            $currentSettings['promo_codes'] = trim((string) $this->promoCodes) ?: null;
            $currentSettings['response_tone'] = $this->responseTone;
            $currentSettings['response_language'] = $this->responseLanguage;
            $currentSettings['verified_only_mode'] = (bool) $this->verifiedOnlyMode;
            $currentSettings['guardrail_categories'] = array_values(array_unique($this->guardrailCategories ?? []));
            $currentSettings['approved_sensitive_categories'] = array_values(array_unique($this->approvedSensitiveCategories ?? []));
            $currentSettings['pricing_action_requires_keywords'] = (bool) $this->pricingActionRequiresKeywords;
            $currentSettings['query_translation_map'] = trim((string) $this->queryTranslationMap) ?: null;
            $currentSettings['query_alias_map'] = trim((string) $this->queryAliasMap) ?: null;
            $currentSettings['scope_instruction'] = trim((string) $this->scopeInstruction) ?: null;

            $currentSettings['intent_keywords'] = [
                'booking' => $this->stringToKeywords($this->intentKeywords['booking'] ?? ''),
                'pricing' => $this->stringToKeywords($this->intentKeywords['pricing'] ?? ''),
                'realtime_data' => $this->stringToKeywords($this->intentKeywords['realtime_data'] ?? ''),
                'lookup' => $this->stringToKeywords($this->intentKeywords['lookup'] ?? ''),
                'static_info' => $this->stringToKeywords($this->intentKeywords['static_info'] ?? '')
            ];
            $currentSettings['route_signal_keywords'] = [
                'availability_checks' => $this->stringToKeywords($this->routeSignalKeywords['availability_checks'] ?? ''),
                'pricing_requests' => $this->stringToKeywords($this->routeSignalKeywords['pricing_requests'] ?? ''),
                'fulfillment_questions' => $this->stringToKeywords($this->routeSignalKeywords['fulfillment_questions'] ?? ''),
                'policy_questions' => $this->stringToKeywords($this->routeSignalKeywords['policy_questions'] ?? ''),
                'schedule_questions' => $this->stringToKeywords($this->routeSignalKeywords['schedule_questions'] ?? ''),
            ];

            // Intent classification settings
            $currentSettings['intent_strategy'] = $this->intentStrategy;
            $currentSettings['intent_rule_threshold'] = $this->intentRuleThreshold;
            $currentSettings['intent_embedding_threshold'] = $this->intentEmbeddingThreshold;
            $currentSettings['intent_use_llm'] = (bool) $this->intentUseLlm;
            if ($this->intentLlmModel) {
                $currentSettings['intent_llm_model'] = $this->intentLlmModel;
            }
            $currentSettings['intent_llm_max_tokens'] = $this->intentLlmMaxTokens;
            $currentSettings['intent_llm_temperature'] = $this->intentLlmTemperature;
            $currentSettings['intent_llm_top_p'] = $this->intentLlmTopP;
            $currentSettings['intent_llm_repeat_penalty'] = $this->intentLlmRepeatPenalty;
            
            $this->selectedOrganization->settings = $currentSettings;
            $this->selectedOrganization->save();

            Log::info('AI model settings updated for organization', [
                'org_id' => $this->selectedOrganization->id,
                'org_name' => $this->selectedOrganization->name,
                'ai_backend_type' => $this->aiBackendType,
                'ai_model_provider' => $this->aiModelProvider,
                'ai_model' => $this->aiModel
            ]);

            session()->flash('success', 'AI model settings updated successfully for ' . $this->selectedOrganization->name);
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to update settings: ' . $e->getMessage());
            Log::error('Failed to update organization AI settings', [
                'org_id' => $this->selectedOrganization->id ?? null,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function resetToGlobal()
    {
        if (!$this->selectedOrganization) return;

        try {
            $currentSettings = $this->selectedOrganization->settings ?? [];
            
            // Remove AI model settings to use global defaults
            unset($currentSettings['ai_backend_type']);
            unset($currentSettings['ai_model_provider']);
            unset($currentSettings['ai_model']);
            unset($currentSettings['openai_model']);
            unset($currentSettings['llama_model']);
            unset($currentSettings['intent_strategy']);
            unset($currentSettings['intent_rule_threshold']);
            unset($currentSettings['intent_embedding_threshold']);
            unset($currentSettings['intent_use_llm']);
            unset($currentSettings['intent_llm_model']);
            unset($currentSettings['intent_llm_max_tokens']);
            unset($currentSettings['intent_llm_temperature']);
            unset($currentSettings['intent_llm_top_p']);
            unset($currentSettings['intent_llm_repeat_penalty']);
            unset($currentSettings['org_type']);
            unset($currentSettings['intent_keywords']);
            unset($currentSettings['route_signal_keywords']);
            unset($currentSettings['query_translation_map']);
            unset($currentSettings['query_alias_map']);
            unset($currentSettings['notify_new_chat_enabled']);
            unset($currentSettings['notify_chat_email_enabled']);
            unset($currentSettings['notify_chat_emails']);
            
            $this->selectedOrganization->settings = $currentSettings;
            $this->selectedOrganization->save();

            // Reload settings to show global defaults
            $this->loadOrganizationAiSettings();

            session()->flash('success', 'Reset to global AI settings for ' . $this->selectedOrganization->name);
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to reset settings: ' . $e->getMessage());
        }
    }

    public function getModelsForCurrentProvider()
    {
        return $this->availableModels[$this->aiBackendType][$this->aiModelProvider] ?? [];
    }

    public function render()
    {
        // Render within the admin layout (supports $slot)
        return view('livewire.admin.organization-ai-manager')->layout('layouts.admin');
    }

    public function applyIntentTemplate()
    {
        if (!$this->orgType) {
            session()->flash('error', 'Please select an organization type first.');
            return;
        }

        $templates = $this->getIntentKeywordTemplates();
        $template = $templates[$this->orgType] ?? null;

        if (!$template) {
            session()->flash('error', 'No template found for this organization type.');
            return;
        }

        foreach ($this->intentKeywords as $intent => $existing) {
            $templateWords = $template[$intent] ?? [];
            $merged = array_unique(array_filter(array_merge(
                $this->stringToKeywords($existing),
                $templateWords
            )));
            $this->intentKeywords[$intent] = $this->keywordsToString($merged);
        }

        $routeTemplates = $this->getRouteSignalKeywordTemplates();
        $routeTemplate = $routeTemplates[$this->orgType] ?? [];
        foreach ($this->routeSignalKeywords as $signal => $existing) {
            $templateWords = $routeTemplate[$signal] ?? [];
            $merged = array_unique(array_filter(array_merge(
                $this->stringToKeywords($existing),
                $templateWords
            )));
            $this->routeSignalKeywords[$signal] = $this->keywordsToString($merged);
        }

        session()->flash('success', 'Intent and route keyword templates applied. Review and save.');
    }

    private function keywordsToString(array $keywords): string
    {
        return implode(', ', array_values(array_unique(array_filter($keywords))));
    }

    private function stringToKeywords(string $keywords): array
    {
        $parts = preg_split('/[,\n]/', $keywords);
        $clean = array_map(fn($k) => trim(strtolower($k)), $parts);
        $clean = array_filter($clean, fn($k) => $k !== '');
        return array_values(array_unique($clean));
    }

    private function normalizeRouteSignalKeywords($keywords): array
    {
        $keywords = is_array($keywords) ? $keywords : [];
        $legacyMap = [
            'product_stock' => 'availability_checks',
            'product_price' => 'pricing_requests',
            'shipping_question' => 'fulfillment_questions',
            'return_policy' => 'policy_questions',
            'store_hours' => 'schedule_questions',
        ];
        $defaults = [
            'availability_checks' => [],
            'pricing_requests' => [],
            'fulfillment_questions' => [],
            'policy_questions' => [],
            'schedule_questions' => [],
        ];

        foreach ($keywords as $key => $values) {
            $target = $legacyMap[$key] ?? $key;
            if (!array_key_exists($target, $defaults)) {
                continue;
            }

            $defaults[$target] = array_values(array_unique(array_merge(
                $defaults[$target],
                is_array($values) ? $values : []
            )));
        }

        return $defaults;
    }

    private function splitQueryNormalizationSettings($translationConfigured, $aliasConfigured): array
    {
        $translationLines = [];
        $aliasLines = [];

        foreach ($this->normalizeQueryNormalizationEntries($translationConfigured, false) as $entry) {
            if (($entry['type'] ?? '') === 'alias') {
                $aliasLines[] = $entry['line'];
            } else {
                $translationLines[] = $entry['line'];
            }
        }

        foreach ($this->normalizeQueryNormalizationEntries($aliasConfigured, true) as $entry) {
            $aliasLines[] = $entry['line'];
        }

        return [
            'translations' => implode("\n", array_values(array_unique(array_filter($translationLines)))),
            'aliases' => implode("\n", array_values(array_unique(array_filter($aliasLines)))),
        ];
    }

    private function normalizeQueryNormalizationEntries($configured, bool $forceAliasMode): array
    {
        $entries = [];

        foreach ($this->queryNormalizationRows($configured) as $line) {
            $parts = preg_split('/=>|=|\|/', $line, 2) ?: [];
            if (count($parts) < 2) {
                continue;
            }

            $left = $this->normalizeQueryNormalizationValue((string) ($parts[0] ?? ''));
            $right = $this->normalizeQueryNormalizationValue((string) ($parts[1] ?? ''));
            if ($left === '' || $right === '') {
                continue;
            }

            $aliases = array_values(array_filter(array_map(
                fn ($value) => $this->normalizeQueryNormalizationValue((string) $value),
                preg_split('/,/', $right) ?: []
            )));

            if ($forceAliasMode || count($aliases) > 1) {
                $entries[] = [
                    'type' => 'alias',
                    'line' => $left . ' = ' . implode(', ', array_values(array_unique($aliases))),
                ];
                continue;
            }

            $entries[] = [
                'type' => 'translation',
                'line' => $left . ' = ' . ($aliases[0] ?? $right),
            ];
        }

        return $entries;
    }

    private function queryNormalizationRows($configured): array
    {
        if (is_string($configured)) {
            return preg_split('/\r\n|\r|\n/', $configured) ?: [];
        }

        if (!is_array($configured)) {
            return [];
        }

        $rows = [];
        foreach ($configured as $from => $to) {
            if (is_int($from)) {
                $rows[] = (string) $to;
                continue;
            }

            $rows[] = (string) $from . ' = ' . (string) $to;
        }

        return $rows;
    }

    private function normalizeQueryNormalizationValue(string $value): string
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '#')) {
            return '';
        }

        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    private function getIntentKeywordTemplates(): array
    {
        $templates = [
            'ecommerce' => [
                'booking' => ['schedule pickup', 'delivery slot', 'reserve item'],
                'pricing' => ['price', 'discount', 'offer', 'coupon', 'shipping cost'],
                'realtime_data' => ['stock', 'inventory', 'availability', 'in stock', 'out of stock'],
                'lookup' => ['order status', 'track order', 'find product', 'product search'],
                'static_info' => ['return policy', 'refund policy', 'warranty', 'terms', 'shipping policy']
            ],
            'hospital' => [
                'booking' => ['appointment', 'book doctor', 'schedule visit', 'consultation'],
                'pricing' => ['fees', 'consultation fee', 'test price', 'package cost'],
                'realtime_data' => ['doctor available', 'bed availability', 'today schedule'],
                'lookup' => ['find doctor', 'department', 'specialist', 'lab test'],
                'static_info' => ['visiting hours', 'insurance', 'documents required', 'policies']
            ],
            'clinic' => [
                'booking' => ['appointment', 'book slot', 'schedule visit'],
                'pricing' => ['fees', 'consultation fee', 'test cost'],
                'realtime_data' => ['doctor available', 'today schedule'],
                'lookup' => ['find doctor', 'services', 'tests'],
                'static_info' => ['policies', 'documents required', 'location']
            ],
            'automobile_dealer' => [
                'booking' => ['test drive', 'service appointment', 'book service'],
                'pricing' => ['price', 'on-road price', 'emi', 'insurance cost'],
                'realtime_data' => ['stock', 'availability', 'delivery time'],
                'lookup' => ['find model', 'variant', 'compare models'],
                'static_info' => ['warranty', 'service policy', 'financing', 'exchange policy']
            ],
            'ngo' => [
                'booking' => ['volunteer signup', 'schedule visit'],
                'pricing' => ['donation', 'contribution amount'],
                'realtime_data' => ['event today', 'live updates'],
                'lookup' => ['programs', 'projects', 'find event'],
                'static_info' => ['mission', 'policies', 'contact', 'about']
            ],
            'school' => [
                'booking' => ['admission appointment', 'schedule visit'],
                'pricing' => ['fees', 'tuition', 'admission cost'],
                'realtime_data' => ['today schedule', 'exam timetable'],
                'lookup' => ['find class', 'courses', 'faculty'],
                'static_info' => ['admission policy', 'rules', 'uniform', 'transport']
            ],
            'college' => [
                'booking' => ['campus visit', 'admission appointment'],
                'pricing' => ['fees', 'tuition', 'scholarship'],
                'realtime_data' => ['schedule', 'exam dates'],
                'lookup' => ['courses', 'departments', 'faculty'],
                'static_info' => ['admission policy', 'rules', 'hostel policy']
            ],
            'restaurant' => [
                'booking' => ['table reservation', 'book table', 'reserve seat'],
                'pricing' => ['menu price', 'cost', 'offers'],
                'realtime_data' => ['availability', 'open now', 'wait time'],
                'lookup' => ['menu', 'find dish', 'specials'],
                'static_info' => ['opening hours', 'policies', 'location']
            ],
            'real_estate' => [
                'booking' => ['site visit', 'schedule viewing'],
                'pricing' => ['price', 'rent', 'emi', 'maintenance cost'],
                'realtime_data' => ['availability', 'available now'],
                'lookup' => ['find property', 'search listings'],
                'static_info' => ['policies', 'documents required', 'terms']
            ],
            'travel' => [
                'booking' => ['book trip', 'reserve flight', 'hotel booking'],
                'pricing' => ['fare', 'package price', 'discount'],
                'realtime_data' => ['availability', 'live status', 'current deals'],
                'lookup' => ['find flights', 'search packages', 'itinerary'],
                'static_info' => ['cancellation policy', 'refund policy', 'baggage rules']
            ],
            'fitness' => [
                'booking' => ['class booking', 'schedule session', 'trainer appointment'],
                'pricing' => ['membership fee', 'pricing', 'plans'],
                'realtime_data' => ['class availability', 'slots today'],
                'lookup' => ['find class', 'programs', 'trainer'],
                'static_info' => ['policies', 'timings', 'rules']
            ],
            'logistics' => [
                'booking' => ['schedule pickup', 'book shipment'],
                'pricing' => ['shipping cost', 'rate', 'quote'],
                'realtime_data' => ['tracking', 'delivery status', 'live status'],
                'lookup' => ['track shipment', 'find order'],
                'static_info' => ['service area', 'policies', 'insurance']
            ],
            'fintech' => [
                'booking' => ['schedule demo', 'book consultation'],
                'pricing' => ['fees', 'pricing', 'plans'],
                'realtime_data' => ['status', 'balance', 'current rates'],
                'lookup' => ['transaction', 'statement', 'account info'],
                'static_info' => ['compliance', 'security', 'terms']
            ],
            'real_estate_rental' => [
                'booking' => ['schedule viewing', 'book visit'],
                'pricing' => ['rent', 'deposit', 'maintenance'],
                'realtime_data' => ['availability', 'vacancy'],
                'lookup' => ['find rental', 'search listings'],
                'static_info' => ['lease terms', 'policies', 'documents required']
            ],
            'other' => [
                'booking' => [],
                'pricing' => [],
                'realtime_data' => [],
                'lookup' => [],
                'static_info' => []
            ]
        ];

        $commonStaticInfo = [
            'faq',
            'faqs',
            'frequently asked',
            'contact',
            'contact info',
            'phone',
            'email',
            'support',
            'help',
            'hours',
            'location',
            'address',
            'how to'
        ];

        foreach ($templates as $type => $template) {
            if (!array_key_exists('static_info', $template)) {
                continue;
            }

            $templates[$type]['static_info'] = array_values(array_unique(array_merge(
                $template['static_info'],
                $commonStaticInfo
            )));
        }

        return $templates;
    }

    private function getRouteSignalKeywordTemplates(): array
    {
        return [
            'ecommerce' => [
                'availability_checks' => ['in stock', 'out of stock', 'available', 'inventory'],
                'pricing_requests' => ['price', 'cost', 'discount', 'offer'],
                'fulfillment_questions' => ['ship', 'shipping', 'deliver', 'delivery time'],
                'policy_questions' => ['return', 'refund', 'exchange', 'replacement'],
                'schedule_questions' => ['store hours', 'open now', 'closing time'],
            ],
            'hospital' => [
                'availability_checks' => ['available today', 'slot available', 'bed available'],
                'pricing_requests' => ['fees', 'price', 'cost', 'charges'],
                'fulfillment_questions' => ['home sample', 'sample pickup', 'deliver report'],
                'policy_questions' => ['refund', 'cancellation', 'reschedule'],
                'schedule_questions' => ['timing', 'open', 'closing time', 'visiting hours'],
            ],
            'clinic' => [
                'availability_checks' => ['available today', 'slot available'],
                'pricing_requests' => ['fees', 'cost', 'charges'],
                'fulfillment_questions' => ['home visit', 'sample pickup', 'deliver report'],
                'policy_questions' => ['refund', 'cancellation', 'reschedule'],
                'schedule_questions' => ['timing', 'open', 'closing time'],
            ],
            'automobile_dealer' => [
                'availability_checks' => ['available', 'in stock', 'ready for delivery'],
                'pricing_requests' => ['price', 'on-road price', 'emi', 'offer'],
                'fulfillment_questions' => ['delivery', 'deliver', 'ship', 'dispatch'],
                'policy_questions' => ['return', 'exchange', 'cancellation'],
                'schedule_questions' => ['showroom hours', 'service hours', 'open now'],
            ],
            'ngo' => [
                'availability_checks' => ['available', 'open slots'],
                'pricing_requests' => ['donation', 'contribution', 'amount'],
                'fulfillment_questions' => ['deliver', 'reach', 'send'],
                'policy_questions' => ['refund', 'cancellation'],
                'schedule_questions' => ['office hours', 'open', 'closing time'],
            ],
            'school' => [
                'availability_checks' => ['available seats', 'open seats', 'availability'],
                'pricing_requests' => ['fees', 'cost', 'charges'],
                'fulfillment_questions' => ['transport', 'bus route', 'pickup'],
                'policy_questions' => ['refund', 'cancellation', 'withdrawal'],
                'schedule_questions' => ['school hours', 'office hours', 'timing'],
            ],
            'college' => [
                'availability_checks' => ['available seats', 'open seats', 'availability'],
                'pricing_requests' => ['fees', 'cost', 'charges'],
                'fulfillment_questions' => ['transport', 'bus route', 'pickup'],
                'policy_questions' => ['refund', 'cancellation', 'withdrawal'],
                'schedule_questions' => ['college hours', 'office hours', 'timing'],
            ],
            'restaurant' => [
                'availability_checks' => ['available', 'sold out', 'in stock'],
                'pricing_requests' => ['price', 'cost', 'combo price'],
                'fulfillment_questions' => ['deliver', 'delivery', 'ship', 'send'],
                'policy_questions' => ['refund', 'replacement', 'complaint'],
                'schedule_questions' => ['opening hours', 'open now', 'closing time'],
            ],
            'real_estate' => [
                'availability_checks' => ['available', 'vacant', 'open listing'],
                'pricing_requests' => ['price', 'rent', 'cost'],
                'fulfillment_questions' => ['handover', 'possession', 'move in'],
                'policy_questions' => ['refund', 'cancellation'],
                'schedule_questions' => ['office hours', 'site visit hours', 'open now'],
            ],
            'travel' => [
                'availability_checks' => ['available', 'seat available', 'slot available'],
                'pricing_requests' => ['price', 'fare', 'cost'],
                'fulfillment_questions' => ['pickup', 'drop', 'departure', 'arrival'],
                'policy_questions' => ['refund', 'cancellation', 'reschedule'],
                'schedule_questions' => ['office hours', 'support hours', 'open now'],
            ],
            'fitness' => [
                'availability_checks' => ['slot available', 'available', 'open batch'],
                'pricing_requests' => ['price', 'membership cost', 'fees'],
                'fulfillment_questions' => ['deliver', 'ship', 'send plan'],
                'policy_questions' => ['refund', 'cancellation', 'freeze membership'],
                'schedule_questions' => ['gym hours', 'open now', 'closing time'],
            ],
            'logistics' => [
                'availability_checks' => ['available vehicle', 'capacity available', 'slot available'],
                'pricing_requests' => ['price', 'quote', 'rate'],
                'fulfillment_questions' => ['ship', 'dispatch', 'deliver', 'transit'],
                'policy_questions' => ['claim', 'refund', 'cancellation'],
                'schedule_questions' => ['office hours', 'support hours', 'open now'],
            ],
            'fintech' => [
                'availability_checks' => ['available', 'active', 'service status'],
                'pricing_requests' => ['charges', 'fees', 'cost'],
                'fulfillment_questions' => ['send card', 'deliver card', 'dispatch'],
                'policy_questions' => ['refund', 'chargeback', 'reversal'],
                'schedule_questions' => ['support hours', 'office hours', 'open now'],
            ],
            'real_estate_rental' => [
                'availability_checks' => ['available', 'vacant', 'ready to move'],
                'pricing_requests' => ['rent', 'deposit', 'cost'],
                'fulfillment_questions' => ['move in', 'handover', 'possession'],
                'policy_questions' => ['refund', 'cancellation'],
                'schedule_questions' => ['office hours', 'visit hours', 'open now'],
            ],
            'other' => [
                'availability_checks' => ['available', 'in stock', 'status'],
                'pricing_requests' => ['price', 'cost', 'fees'],
                'fulfillment_questions' => ['ship', 'shipping', 'deliver', 'delivery'],
                'policy_questions' => ['refund', 'return', 'cancellation'],
                'schedule_questions' => ['hours', 'open now', 'timing'],
            ],
        ];
    }
}
