<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="fas fa-robot me-2"></i>
                        Organization AI Model Management
                    </h4>
                    <small class="text-muted">Assign different AI models to organizations for customized performance</small>
                </div>

                <div class="card-body">
                    @if (session()->has('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session()->has('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="row">
                        <!-- Organizations List -->
                        <div class="col-md-4">
                            <h6 class="fw-bold mb-3">
                                <i class="fas fa-building me-1"></i>
                                Organizations
                            </h6>
                            
                            <div class="list-group">
                                @foreach($organizations as $org)
                                    <button 
                                        type="button" 
                                        class="list-group-item list-group-item-action {{ $selectedOrganization && $selectedOrganization->id === $org->id ? 'active' : '' }}"
                                        wire:click="selectOrganization({{ $org->id }})">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">{{ $org->name }}</h6>
                                            @php
                                                $orgSettings = $org->settings ?? [];
                                                $hasCustomModel = isset($orgSettings['ai_model']);
                                                $globalProvider = \App\Models\AdminSetting::get('ai_model_provider', 'openai');
                                                $effectiveProvider = $orgSettings['ai_model_provider'] ?? $globalProvider;
                                                $effectiveModel = $hasCustomModel
                                                    ? ($orgSettings['ai_model'] ?? 'N/A')
                                                    : ($effectiveProvider === 'openai'
                                                        ? \App\Models\AdminSetting::get('openai_default_model', 'gpt-5-mini')
                                                        : \App\Models\AdminSetting::get('llama_default_model', 'llama3.2:3b'));
                                            @endphp
                                            @if($hasCustomModel)
                                                <small class="text-success">
                                                    <i class="fas fa-cog"></i> Custom
                                                </small>
                                            @else
                                                <small class="text-muted">
                                                    <i class="fas fa-globe"></i> Global
                                                </small>
                                            @endif
                                        </div>
                                        <small class="text-muted">{{ $org->slug }}</small>
                                        <br><small class="badge bg-primary">{{ $effectiveModel }}</small>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- AI Settings Panel -->
                        <div class="col-md-8">
                            @if($showSettings && $selectedOrganization)
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-robot me-2"></i>
                                            AI Model Settings: {{ $selectedOrganization->name }}
                                        </h6>
                                    </div>
                                    
                                    <div class="card-body">
                                        <form wire:submit.prevent="saveAiSettings">
                                            <!-- AI Backend Type -->
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold">
                                                        <i class="fas fa-server me-1"></i>
                                                        AI Backend Type
                                                    </label>
                                                    <select wire:model.live="aiBackendType" class="form-select @error('aiBackendType') is-invalid @enderror">
                                                        <option value="ollama">Ollama (Recommended)</option>
                                                        <option value="llamacpp">Llama.cpp (Advanced)</option>
                                                    </select>
                                                    @error('aiBackendType')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold">
                                                        <i class="fas fa-building me-1"></i>
                                                        Model Provider
                                                    </label>
                                                    <select wire:model.live="aiModelProvider" class="form-select @error('aiModelProvider') is-invalid @enderror">
                                                        <option value="llama">Llama Models</option>
                                                        <option value="openai">OpenAI</option>
                                                    </select>
                                                    @error('aiModelProvider')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <!-- AI Model Selection -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <i class="fas fa-brain me-1"></i>
                                                    AI Model
                                                </label>
                                                <select wire:model="aiModel" class="form-select @error('aiModel') is-invalid @enderror">
                                                    <option value="">Select AI Model</option>
                                                    @foreach($this->getModelsForCurrentProvider() as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                @error('aiModel')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">
                                                    Choose the AI model for this organization. Different models have different performance characteristics.
                                                </small>
                                            </div>

                                            <!-- Assistant Display Name -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <i class="fas fa-id-badge me-1"></i>
                Assistant Display Name
                                                </label>
                                                <input type="text" wire:model.defer="assistantDisplayName" class="form-control @error('assistantDisplayName') is-invalid @enderror" placeholder="e.g., Ava, Helper Bot, Support Assistant">
                                                @error('assistantDisplayName')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">Shown to users instead of the generic 'AI Assistant' across chat widgets and messaging. Leave blank to use default.</small>
                                            </div>

                                            <!-- Action Guardrails -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-shield-alt me-1"></i>
                                                        Action Guardrails
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" wire:model="pricingActionRequiresKeywords" id="pricingActionRequiresKeywordsTop">
                                                        <label class="form-check-label fw-bold" for="pricingActionRequiresKeywordsTop">
                                                            Require pricing keywords for pricing actions
                                                        </label>
                                                    </div>
                                                    <small class="text-muted">When enabled, pricing actions only run if the user’s message contains pricing words like price, cost, quote, budget, etc.</small>
                                                </div>
                                            </div>

                                            <!-- Organization Type & Intent Keywords -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-tags me-1"></i>
                                                        Organization Type & Intent Keywords
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row mb-3">
                                                        <div class="col-md-8">
                                                            <label class="form-label fw-bold">Organization Type</label>
                                                            <select wire:model.live="orgType" class="form-select">
                                                                <option value="">Select type</option>
                                                                <option value="ecommerce">E-commerce Site</option>
                                                                <option value="hospital">Hospital</option>
                                                                <option value="clinic">Clinic</option>
                                                                <option value="automobile_dealer">Automobile Dealer</option>
                                                                <option value="ngo">NGO</option>
                                                                <option value="school">School</option>
                                                                <option value="college">College</option>
                                                                <option value="restaurant">Restaurant</option>
                                                                <option value="real_estate">Real Estate</option>
                                                                <option value="travel">Travel</option>
                                                                <option value="fitness">Fitness/Gym</option>
                                                                <option value="logistics">Logistics</option>
                                                                <option value="fintech">Fintech</option>
                                                                <option value="real_estate_rental">Real Estate (Rentals)</option>
                                                                <option value="other">Other</option>
                                                            </select>
                                                            <small class="text-muted">Used to prefill intent keywords for better accuracy. You can edit keywords after applying.</small>
                                                        </div>
                                                        <div class="col-md-4 d-flex align-items-end">
                                                            <button type="button" class="btn btn-outline-primary w-100" wire:click="applyIntentTemplate">
                                                                <i class="fas fa-magic me-1"></i>
                                                                Apply Template
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Booking Keywords</label>
                                                            <small class="text-muted d-block mb-1">Appointment requests, scheduling, reservations.</small>
                                                            <textarea wire:model.defer="intentKeywords.booking" class="form-control" rows="2" placeholder="appointment, reservation, schedule"></textarea>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Pricing Keywords</label>
                                                            <small class="text-muted d-block mb-1">Costs, fees, discounts, quotes.</small>
                                                            <textarea wire:model.defer="intentKeywords.pricing" class="form-control" rows="2" placeholder="price, fees, cost, discount"></textarea>
                                                        </div>
                                                        <div class="col-md-12 mb-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" wire:model="pricingActionRequiresKeywords" id="pricingActionRequiresKeywords">
                                                                <label class="form-check-label fw-bold" for="pricingActionRequiresKeywords">
                                                                    Require pricing keywords for pricing actions
                                                                </label>
                                                            </div>
                                                            <small class="text-muted">When enabled, pricing actions only run if the user’s message contains pricing words like price, cost, quote, budget, etc.</small>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Realtime Data Keywords</label>
                                                            <small class="text-muted d-block mb-1">Availability, stock, live status, hours right now.</small>
                                                            <textarea wire:model.defer="intentKeywords.realtime_data" class="form-control" rows="2" placeholder="availability, stock, status"></textarea>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Lookup Keywords</label>
                                                            <small class="text-muted d-block mb-1">Find/search/list items or services.</small>
                                                            <textarea wire:model.defer="intentKeywords.lookup" class="form-control" rows="2" placeholder="search, find, list"></textarea>
                                                        </div>
                                                        <div class="col-md-12">
                                                            <label class="form-label fw-bold">Static Info Keywords</label>
                                                            <small class="text-muted d-block mb-1">FAQs, policies, general info, contact, how-to.</small>
                                                            <textarea wire:model.defer="intentKeywords.static_info" class="form-control" rows="2" placeholder="policy, refund, warranty, rules"></textarea>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">Comma-separated keywords. These control the main intent buckets for this organization only. Use common user phrases for best results.</small>

                                                    <hr>

                                                    <div class="alert alert-light border mb-3">
                                                        <strong>Route signals are separate from intent keywords.</strong>
                                                        They are secondary routing hints used after intent detection to recognize patterns like availability, price, logistics, cancellations, or schedule questions.
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Route Signals: Availability or Capacity</label>
                                                            <small class="text-muted d-block mb-1">Phrases that usually mean availability, capacity, open slots, or stock checks.</small>
                                                            <textarea wire:model.defer="routeSignalKeywords.availability_checks" class="form-control" rows="2" placeholder="in stock, available, inventory, out of stock"></textarea>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Route Signals: Price or Fees</label>
                                                            <small class="text-muted d-block mb-1">Phrases that usually mean price, fees, charges, quote, or cost questions.</small>
                                                            <textarea wire:model.defer="routeSignalKeywords.pricing_requests" class="form-control" rows="2" placeholder="price, cost, charges, quote"></textarea>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Route Signals: Delivery, Logistics, or Fulfillment</label>
                                                            <small class="text-muted d-block mb-1">Phrases that usually mean delivery, dispatch, transport, pickup, destination, or fulfillment questions.</small>
                                                            <textarea wire:model.defer="routeSignalKeywords.fulfillment_questions" class="form-control" rows="2" placeholder="ship, shipping, deliver, dispatch"></textarea>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">Route Signals: Returns, Refunds, or Cancellations</label>
                                                            <small class="text-muted d-block mb-1">Phrases that usually mean return, refund, exchange, cancellation, or withdrawal policy.</small>
                                                            <textarea wire:model.defer="routeSignalKeywords.policy_questions" class="form-control" rows="2" placeholder="refund, return, exchange, cancellation"></textarea>
                                                        </div>
                                                        <div class="col-md-12 mb-1">
                                                            <label class="form-label fw-bold">Route Signals: Hours, Timing, or Schedule</label>
                                                            <small class="text-muted d-block mb-1">Phrases that usually mean opening hours, timing, operating schedule, or office hours.</small>
                                                            <textarea wire:model.defer="routeSignalKeywords.schedule_questions" class="form-control" rows="2" placeholder="open now, timing, hours, closing time"></textarea>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block">These route phrases are organization-scoped. Add alternate wording here when users ask the same type of question in a new way.</small>
                                                </div>
                                            </div>

                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-random me-1"></i>
                                                        Query Translation & Follow-up Aliases
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <label class="form-label fw-bold" for="queryTranslationMap">Organization-specific translation map</label>
                                                    <textarea wire:model.defer="queryTranslationMap" class="form-control @error('queryTranslationMap') is-invalid @enderror" id="queryTranslationMap" rows="4" placeholder="mehr infos = more information&#10;prix = price&#10;servicio = service"></textarea>
                                                    @error('queryTranslationMap')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted d-block mt-2">One mapping per line. Format: source = target. Use this for one-to-one language or phrasing normalization.</small>

                                                    <label class="form-label fw-bold mt-3" for="queryAliasMap">Organization-specific alias / synonym map</label>
                                                    <textarea wire:model.defer="queryAliasMap" class="form-control @error('queryAliasMap') is-invalid @enderror" id="queryAliasMap" rows="4" placeholder="class 11 = class xi, xi, 11th&#10;admission fee = admission fees, fee for admission&#10;hostel fee = hostel charges, boarding fee"></textarea>
                                                    @error('queryAliasMap')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted d-block mt-2">One mapping per line. Format: canonical term = alias 1, alias 2, alias 3. Single aliases also work here, for example: college = clg.</small>

                                                    <label class="form-label fw-bold mt-3" for="scopeInstruction">Business scope / out-of-scope note</label>
                                                    <textarea wire:model.defer="scopeInstruction" class="form-control @error('scopeInstruction') is-invalid @enderror" id="scopeInstruction" rows="4" placeholder="We sell artworks listed on our platform. Do not imply that we provide standalone shipping services for third-party paintings. For requests outside our business scope, say so briefly and share our official contact details."></textarea>
                                                    @error('scopeInstruction')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted d-block mt-2">Optional. This note is added to the assistant guidance and also reused in safe fallback responses when a question appears outside the organization’s business scope.</small>
                                                </div>
                                            </div>

                                            <!-- Chat Notifications -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-bell me-1"></i>
                                                        Chat Notifications
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model="notifyNewChatEnabled" id="notifyNewChatEnabled">
                                                        <label class="form-check-label" for="notifyNewChatEnabled">Alert this client when a visitor starts a new AI chat</label>
                                                    </div>
                                                    <small class="text-muted d-block">The client receives push alerts even when their panel and browser are closed. Each client device must grant browser permission once. Alerts open Live Chats after login for agent takeover.</small>
                                                    <hr>
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model="notifyChatEmailEnabled" id="notifyChatEmailEnabled">
                                                        <label class="form-check-label" for="notifyChatEmailEnabled">Enable chat email notifications</label>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold" for="notifyChatEmailMode">Email Frequency</label>
                                                        <select id="notifyChatEmailMode" class="form-select" wire:model="notifyChatEmailMode">
                                                            <option value="immediate">Send every interaction</option>
                                                            <option value="digest">Send digest every few minutes</option>
                                                        </select>
                                                        <small class="text-muted">Digest mode groups multiple messages into a single email.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold" for="notifyChatEmailIntervalMinutes">Digest Interval (minutes)</label>
                                                        <input type="number" min="1" max="120" id="notifyChatEmailIntervalMinutes" class="form-control" wire:model="notifyChatEmailIntervalMinutes">
                                                        <small class="text-muted">Used only for digest mode. Recommended: 10-15 minutes.</small>
                                                    </div>
                                                    <label class="form-label fw-bold">Notification Emails</label>
                                                    <textarea wire:model.defer="notifyChatEmails" class="form-control" rows="2" placeholder="owner@example.com, support@example.com"></textarea>
                                                    <small class="text-muted">Only sent when enabled. Use comma-separated emails.</small>
                                                    <hr>
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model.defer="widgetFeedbackEnabled" id="widgetFeedbackEnabled">
                                                        <label class="form-check-label" for="widgetFeedbackEnabled">Ask “Was this helpful?” after widget replies</label>
                                                    </div>
                                                    <small class="text-muted d-block">Turn this off to hide the feedback prompt and comment box for this organization.</small>
                                                    <hr>
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model.defer="notifyVisitorOnAgentReply" id="notifyVisitorOnAgentReply">
                                                        <label class="form-check-label" for="notifyVisitorOnAgentReply">Email the visitor when a human agent replies</label>
                                                    </div>
                                                    <small class="text-muted d-block mb-2">Uses the visitor email captured by the widget. Agent replies remain visible in the widget.</small>
                                                    <label class="form-label fw-bold" for="agentReplyVisitorEmailInactiveMinutes">Minimum visitor inactivity (minutes)</label>
                                                    <input type="number" min="0" max="10080" id="agentReplyVisitorEmailInactiveMinutes" wire:model.defer="agentReplyVisitorEmailInactiveMinutes" class="form-control @error('agentReplyVisitorEmailInactiveMinutes') is-invalid @enderror">
                                                    @error('agentReplyVisitorEmailInactiveMinutes')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted">Recommended: 30. Use 0 to email on every human reply.</small>
                                                </div>
                                            </div>

                                            <!-- Human Handoff -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-user-headset me-1"></i>
                                                        Human Handoff
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold" for="agentAvailability">Agent Availability</label>
                                                        <select id="agentAvailability" wire:model.defer="agentAvailability" class="form-select">
                                                            <option value="auto">Auto (use business hours)</option>
                                                            <option value="online">Always Online</option>
                                                            <option value="offline">Always Offline</option>
                                                        </select>
                                                        <small class="text-muted">Auto uses business hours if configured.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Offline Message</label>
                                                        <textarea wire:model.defer="handoffOfflineMessage" class="form-control" rows="2" placeholder="Our agents are currently offline. Please leave your contact details or reach us via the options below."></textarea>
                                                        <small class="text-muted">Contact channels are appended automatically.</small>
                                                    </div>
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model.defer="escalationNotifyEnabled" id="escalationNotifyEnabled">
                                                        <label class="form-check-label" for="escalationNotifyEnabled">Send email when escalation happens</label>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Escalation Notification Emails</label>
                                                        <textarea wire:model.defer="escalationNotifyEmails" class="form-control" rows="2" placeholder="support@example.com, owner@example.com"></textarea>
                                                        <small class="text-muted">Comma-separated emails.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Escalation Email Threshold</label>
                                                        <input type="number" step="0.01" min="0" max="1" wire:model.defer="escalationEmailConfidenceThreshold" class="form-control @error('escalationEmailConfidenceThreshold') is-invalid @enderror">
                                                        @error('escalationEmailConfidenceThreshold')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                        <small class="text-muted">For low-confidence escalations, send email only when confidence is at or below this value. Human-requested and complaint escalations still notify immediately.</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Lead Notifications -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-bullseye me-1"></i>
                                                        Lead Notifications
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" wire:model="leadNotifyEnabled" id="leadNotifyEnabled">
                                                        <label class="form-check-label" for="leadNotifyEnabled">Notify when a lead is captured</label>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Lead Notification Emails</label>
                                                        <textarea wire:model.defer="leadNotifyEmails" class="form-control" rows="2" placeholder="sales@example.com, owner@example.com"></textarea>
                                                        <small class="text-muted">Comma-separated emails.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Webhook URL (optional)</label>
                                                        <input type="url" wire:model.defer="leadNotifyWebhookUrl" class="form-control" placeholder="https://example.com/webhook">
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" wire:model="leadNotifyQualifiedOnly" id="leadNotifyQualifiedOnly">
                                                        <label class="form-check-label" for="leadNotifyQualifiedOnly">Only notify when lead is qualified (booking/pricing)</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Business Hours & Holidays -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-clock me-1"></i>
                                                        Business Hours & Holidays
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Business Hours Input Mode</label>
                                                        <select wire:model.defer="businessHoursMode" class="form-select">
                                                            <option value="selector">Use time selector (recommended)</option>
                                                            <option value="text">Custom text</option>
                                                        </select>
                                                    </div>
                                                    @if($businessHoursMode === 'selector')
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Start Time</label>
                                                                <input type="time" wire:model.defer="businessHoursStartTime" class="form-control">
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">End Time</label>
                                                                <input type="time" wire:model.defer="businessHoursEndTime" class="form-control">
                                                            </div>
                                                            <div class="col-md-4">
                                                                <label class="form-label fw-bold">Timezone</label>
                                                                <select wire:model.defer="businessHoursTimezone" class="form-select">
                                                                    <option value="IST">IST (Asia/Kolkata)</option>
                                                                    <option value="UTC">UTC</option>
                                                                    <option value="GMT">GMT</option>
                                                                    <option value="EST">EST</option>
                                                                    <option value="EDT">EDT</option>
                                                                    <option value="CST">CST</option>
                                                                    <option value="CDT">CDT</option>
                                                                    <option value="MST">MST</option>
                                                                    <option value="MDT">MDT</option>
                                                                    <option value="PST">PST</option>
                                                                    <option value="PDT">PDT</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <small class="text-muted d-block">Saved format: {{ $this->businessHoursPreview }}</small>
                                                    @endif
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Business Hours</label>
                                                        <textarea wire:model.defer="businessHours" class="form-control" rows="2" placeholder="Mon-Fri: 9:00 AM - 6:00 PM; Sat: 10:00 AM - 4:00 PM" @if($businessHoursMode === 'selector') disabled @endif></textarea>
                                                        <small class="text-muted">Used for time-aware answers (open/closed questions). You can append a timezone (e.g., "IST" or "UTC+05:30").</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Holiday Dates</label>
                                                        <textarea wire:model.defer="holidayDates" class="form-control" rows="2" placeholder="2026-01-26|Republic Day, 2026-03-29|Spring Break"></textarea>
                                                        <small class="text-muted">Comma-separated dates. Use YYYY-MM-DD with optional label after |.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Seasonal Promotions</label>
                                                        <textarea wire:model.defer="seasonalPromotions" class="form-control" rows="3" placeholder="2026-02-01 to 2026-02-10 | Winter Sale | 10% off all items"></textarea>
                                                        <small class="text-muted">One per line. Format: YYYY-MM-DD to YYYY-MM-DD | Title | Details.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Promo Codes</label>
                                                        <textarea wire:model.defer="promoCodes" class="form-control" rows="3" placeholder="2026-03-01 to 2026-03-31 | SAVE10 | 10% off selected lab items&#10;WELCOME5 | 5% off first order"></textarea>
                                                        <small class="text-muted">One per line. Use either YYYY-MM-DD to YYYY-MM-DD | CODE | Details or CODE | Details.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Response Tone</label>
                                                        <select wire:model.defer="responseTone" class="form-select">
                                                            <option value="friendly">Friendly</option>
                                                            <option value="professional">Professional</option>
                                                            <option value="concise">Concise</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold">Response Language</label>
                                                        <select wire:model.defer="responseLanguage" class="form-select">
                                                            <option value="auto">Auto-detect</option>
                                                            <option value="en">English</option>
                                                            <option value="hi">Hindi</option>
                                                            <option value="es">Spanish</option>
                                                            <option value="fr">French</option>
                                                            <option value="de">German</option>
                                                        </select>
                                                        <small class="text-muted">Auto-detect matches the user's language. This is the same org-level setting available in the customer widget panel.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="verifiedOnlyMode" id="verifiedOnlyMode">
                                                            <label class="form-check-label" for="verifiedOnlyMode">Verified-only answers</label>
                                                        </div>
                                                        <small class="text-muted">If enabled, the assistant only answers using verified sources.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold d-block">Guardrail Categories</label>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="guardrailCategories" value="legal" id="guardrailCategoriesLegal">
                                                            <label class="form-check-label" for="guardrailCategoriesLegal">Legal</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="guardrailCategories" value="medical" id="guardrailCategoriesMedical">
                                                            <label class="form-check-label" for="guardrailCategoriesMedical">Medical</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="guardrailCategories" value="finance" id="guardrailCategoriesFinance">
                                                            <label class="form-check-label" for="guardrailCategoriesFinance">Finance</label>
                                                        </div>
                                                        <small class="text-muted">Sensitive topics require approval to answer.</small>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold d-block">Approved Sensitive Categories</label>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="approvedSensitiveCategories" value="legal" id="approvedSensitiveLegal">
                                                            <label class="form-check-label" for="approvedSensitiveLegal">Legal</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="approvedSensitiveCategories" value="medical" id="approvedSensitiveMedical">
                                                            <label class="form-check-label" for="approvedSensitiveMedical">Medical</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" wire:model.defer="approvedSensitiveCategories" value="finance" id="approvedSensitiveFinance">
                                                            <label class="form-check-label" for="approvedSensitiveFinance">Finance</label>
                                                        </div>
                                                        <small class="text-muted">Only approved categories can be answered.</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Intent Classification Settings -->
                                            <div class="card mb-3">
                                                <div class="card-header">
                                                    <strong>
                                                        <i class="fas fa-route me-1"></i>
                                                        Intent Classification
                                                    </strong>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row mb-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">Strategy</label>
                                                            <select wire:model.live="intentStrategy" class="form-select @error('intentStrategy') is-invalid @enderror">
                                                                <option value="rules_only">Rules Only (fastest)</option>
                                                                <option value="rules_then_embedding">Rules → Embeddings</option>
                                                                <option value="rules_then_llm">Rules → LLM</option>
                                                                <option value="hybrid">Rules → Embeddings → LLM (best accuracy)</option>
                                                            </select>
                                                            @error('intentStrategy')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">Use LLM Fallback</label>
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" wire:model="intentUseLlm" id="intentUseLlm">
                                                                <label class="form-check-label" for="intentUseLlm">Enable LLM if needed</label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row mb-3">
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">Rule Threshold</label>
                                                            <input type="number" step="0.01" min="0" max="1" wire:model="intentRuleThreshold" class="form-control @error('intentRuleThreshold') is-invalid @enderror">
                                                            @error('intentRuleThreshold')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">Embedding Threshold</label>
                                                            <input type="number" step="0.01" min="0" max="1" wire:model="intentEmbeddingThreshold" class="form-control @error('intentEmbeddingThreshold') is-invalid @enderror">
                                                            @error('intentEmbeddingThreshold')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">LLM Max Tokens</label>
                                                            <input type="number" min="16" max="256" wire:model="intentLlmMaxTokens" class="form-control @error('intentLlmMaxTokens') is-invalid @enderror">
                                                            @error('intentLlmMaxTokens')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="row mb-2">
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">LLM Temperature</label>
                                                            <input type="number" step="0.01" min="0" max="1" wire:model="intentLlmTemperature" class="form-control @error('intentLlmTemperature') is-invalid @enderror">
                                                            @error('intentLlmTemperature')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">LLM Top P</label>
                                                            <input type="number" step="0.01" min="0" max="1" wire:model="intentLlmTopP" class="form-control @error('intentLlmTopP') is-invalid @enderror">
                                                            @error('intentLlmTopP')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">Repeat Penalty</label>
                                                            <input type="number" step="0.01" min="0.8" max="1.5" wire:model="intentLlmRepeatPenalty" class="form-control @error('intentLlmRepeatPenalty') is-invalid @enderror">
                                                            @error('intentLlmRepeatPenalty')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="mt-2">
                                                        <label class="form-label fw-bold">Intent LLM Model</label>
                                                        <input type="text" wire:model="intentLlmModel" class="form-control @error('intentLlmModel') is-invalid @enderror" placeholder="e.g., llama3.2:1b">
                                                        @error('intentLlmModel')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                        <small class="form-text text-muted">Used only for intent classification, not for full responses.</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Model Information -->
                                            @if($aiModel)
                                                <div class="alert alert-info">
                                                    <h6 class="fw-bold mb-2">
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        Model Information
                                                    </h6>
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <strong>Backend:</strong> {{ ucfirst($aiBackendType) }}
                                                        </div>
                                                        <div class="col-md-4">
                                                            <strong>Provider:</strong> {{ ucfirst($aiModelProvider) }}
                                                        </div>
                                                        <div class="col-md-4">
                                                            <strong>Model:</strong> {{ $aiModel }}
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- Action Buttons -->
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save me-1"></i>
                                                    Save AI Settings
                                                </button>
                                                
                                                <button type="button" wire:click="resetToGlobal" class="btn btn-outline-secondary">
                                                    <i class="fas fa-undo me-1"></i>
                                                    Reset to Global
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Current Global Settings Info -->
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h6 class="mb-0">
                                            <i class="fas fa-globe me-1"></i>
                                            Global AI Settings (Default)
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        @php
                                            $globalProvider = \App\Models\AdminSetting::get('ai_model_provider', 'openai');
                                            $globalModel = $globalProvider === 'openai'
                                                ? \App\Models\AdminSetting::get('openai_default_model', 'gpt-5-mini')
                                                : \App\Models\AdminSetting::get('llama_default_model', 'llama3.2:3b');
                                        @endphp
                                        <div class="row">
                                            <div class="col-md-4">
                                                <strong>Backend:</strong> {{ \App\Models\AdminSetting::get('ai_backend_type', 'ollama') }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Provider:</strong> {{ $globalProvider }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Model:</strong> {{ $globalModel }}
                                            </div>
                                        </div>
                                        <small class="text-muted">Organizations without custom settings will use these defaults.</small>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <i class="fas fa-robot fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Select an Organization</h5>
                                    <p class="text-muted">Choose an organization from the list to configure AI model settings</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
