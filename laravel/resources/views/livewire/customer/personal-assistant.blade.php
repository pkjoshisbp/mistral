<div class="pa-page container-fluid py-3">

    {{-- ============================================================
         PERSONAL ASSISTANT – INTRO / GET STARTED MODAL
    ============================================================ --}}
    <div class="modal fade" id="paIntroModal" tabindex="-1" aria-labelledby="paIntroModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg,#17a2b8,#0062cc); color:#fff;">
                    <h5 class="modal-title" id="paIntroModalLabel">
                        <i class="fas fa-robot mr-2"></i> Your AI Personal Assistant — Get Started
                    </h5>
                    <button type="button" class="close text-white ml-auto" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0">

                    {{-- Tab nav --}}
                    <ul class="nav nav-tabs nav-fill border-bottom-0 px-3 pt-3" id="paIntroTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-what-tab" data-toggle="tab" href="#tab-what" role="tab">
                                <i class="fas fa-magic mr-1"></i> What It Can Do
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-start-tab" data-toggle="tab" href="#tab-start" role="tab">
                                <i class="fas fa-play-circle mr-1"></i> Getting Started
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-future-tab" data-toggle="tab" href="#tab-future" role="tab">
                                <i class="fas fa-lightbulb mr-1"></i> Coming Soon
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content px-4 py-3" id="paIntroTabContent">

                        {{-- Tab 1: What It Can Do --}}
                        <div class="tab-pane fade show active" id="tab-what" role="tabpanel">
                            <p class="text-muted mb-3">Your AI Personal Assistant understands <strong>voice and text commands</strong> and helps you manage your workday hands-free.</p>
                            <div class="row">
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#17a2b8;"><i class="fas fa-microphone-alt"></i></div>
                                            <h6 class="font-weight-bold">Voice &amp; Text Commands</h6>
                                            <p class="small text-muted">Speak or type naturally. The assistant transcribes your voice, understands your intent and acts instantly.</p>
                                            <div class="text-left mt-2">
                                                <span class="badge badge-light border d-block mb-1 p-2">"Add a note about the client meeting"</span>
                                                <span class="badge badge-light border d-block mb-1 p-2">"Remind me to follow up at 3 PM"</span>
                                                <span class="badge badge-light border d-block p-2">"Create a task: send invoice Friday"</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#28a745;"><i class="fas fa-tasks"></i></div>
                                            <h6 class="font-weight-bold">Notes, Reminders &amp; Tasks</h6>
                                            <p class="small text-muted">Instantly save notes, set time-based reminders and create to-do tasks — all in one place, searchable any time.</p>
                                            <div class="text-left mt-2">
                                                <span class="badge badge-light border d-block mb-1 p-2"><i class="fas fa-sticky-note text-warning mr-1"></i> Notes</span>
                                                <span class="badge badge-light border d-block mb-1 p-2"><i class="fas fa-bell text-danger mr-1"></i> Reminders with due times</span>
                                                <span class="badge badge-light border d-block p-2"><i class="fas fa-check-square text-success mr-1"></i> Action tasks with status</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#6f42c1;"><i class="fas fa-user-graduate"></i></div>
                                            <h6 class="font-weight-bold">Personalised Voice Training</h6>
                                            <p class="small text-muted">Train the assistant on your accent, vocabulary and industry terms so it understands you accurately every time.</p>
                                            <div class="text-left mt-2">
                                                <span class="badge badge-light border d-block mb-1 p-2"><i class="fas fa-language text-primary mr-1"></i> Multi-language support</span>
                                                <span class="badge badge-light border d-block mb-1 p-2"><i class="fas fa-book text-info mr-1"></i> Custom vocabulary / brand names</span>
                                                <span class="badge badge-light border d-block p-2"><i class="fas fa-spell-check text-secondary mr-1"></i> Correction mapping</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#fd7e14;"><i class="fas fa-history"></i></div>
                                            <h6 class="font-weight-bold">Interaction History</h6>
                                            <p class="small text-muted">Every command and reply is logged so you can review what was said, check decisions and pick up where you left off.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#e83e8c;"><i class="fas fa-volume-up"></i></div>
                                            <h6 class="font-weight-bold">Text-to-Speech Replies</h6>
                                            <p class="small text-muted">The assistant can read replies aloud using your browser — ideal for hands-free or eyes-free situations.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-4">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-3" style="font-size:2.2rem; color:#20c997;"><i class="fas fa-file-upload"></i></div>
                                            <h6 class="font-weight-bold">Audio File Upload</h6>
                                            <p class="small text-muted">No mic? Record a voice memo on your phone and upload it directly to transcribe and run as a command.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2: Getting Started --}}
                        <div class="tab-pane fade" id="tab-start" role="tabpanel">
                            <p class="text-muted mb-4">Follow these steps to get the most from your assistant. The whole setup takes about 5 minutes.</p>
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#17a2b8;font-size:1.1rem;">1</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">Set Up Your Voice Profile</h6>
                                            <p class="small text-muted mb-1">Choose your preferred language, pick a TTS provider, and add custom words the assistant should recognize — product names, client names, and abbreviations.</p>
                                            <a href="#tab-what" data-toggle="tab" class="small text-primary"><i class="fas fa-arrow-right mr-1"></i> See Voice Profile panel on the left</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#6f42c1;font-size:1.1rem;">2</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">Complete Voice Training (3 samples)</h6>
                                            <p class="small text-muted mb-1">Read each provided sentence aloud, click <strong>Start Mic → Stop → Transcribe Sample</strong>, correct any errors, then <strong>Save Correction</strong>. Repeat for all 3 samples to unlock the Assistant Console.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#28a745;font-size:1.1rem;">3</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">Give Your First Voice Command</h6>
                                            <p class="small text-muted mb-1">Once training is done, go to the <strong>Assistant Console</strong> on the right. Click <strong>Start Mic</strong>, say a command, then click <strong>Stop → Transcribe → Run Command</strong>.</p>
                                            <div class="mt-2">
                                                <span class="badge badge-secondary p-2 mr-1">"Remind me at 2 PM to call supplier"</span>
                                                <span class="badge badge-secondary p-2">"Add note: client wants delivery by Monday"</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#fd7e14;font-size:1.1rem;">4</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">Review Your Saved Items</h6>
                                            <p class="small text-muted mb-1">All your notes, reminders and tasks appear in the <strong>Saved Items</strong> panel on the right. Check due dates and statuses there.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#e83e8c;font-size:1.1rem;">5</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">No Microphone? Use Audio File Upload</h6>
                                            <p class="small text-muted mb-1">Record a voice note on your mobile and click <strong>Use Audio File</strong> to upload and transcribe it. Works for both training samples and commands.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex">
                                        <div class="mr-3 flex-shrink-0">
                                            <span class="d-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width:2.5rem;height:2.5rem;background:#20c997;font-size:1.1rem;">6</span>
                                        </div>
                                        <div>
                                            <h6 class="font-weight-bold mb-1">Type Commands Too</h6>
                                            <p class="small text-muted mb-1">Prefer typing? Use <strong>Manual Command Input</strong> in the Assistant Console — just type your command and hit <strong>Run Command</strong> without any microphone.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-light border mt-2">
                                <strong><i class="fas fa-terminal mr-1 text-dark"></i> Sample commands you can try right now:</strong>
                                <div class="row mt-2">
                                    <div class="col-sm-6">
                                        <ul class="small mb-0 pl-3">
                                            <li>"Add note: project budget approved"</li>
                                            <li>"Remind me tomorrow at 9 AM to submit report"</li>
                                            <li>"Create task: follow up with client by Friday"</li>
                                            <li>"Find my recent notes about the diagnostic clinic"</li>
                                        </ul>
                                    </div>
                                    <div class="col-sm-6">
                                        <ul class="small mb-0 pl-3">
                                            <li>"Schedule a reminder for next Monday at 10 AM"</li>
                                            <li>"Note that our monthly plan starts at twelve dollars"</li>
                                            <li>"Add a task to review invoices before Friday evening"</li>
                                            <li>"Send an update email to our client about pending proposal"</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 3: Coming Soon --}}
                        <div class="tab-pane fade" id="tab-future" role="tabpanel">
                            <p class="text-muted mb-3">Here is what's planned next to make this a complete AI productivity tool for business owners.</p>
                            <div class="row">

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card border-left-primary h-100 shadow-sm" style="border-left:4px solid #0062cc !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-calendar-alt text-primary mr-2" style="font-size:1.4rem;"></i>
                                                <h6 class="font-weight-bold mb-0">Smart Calendar &amp; Scheduling</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Connect Google / Outlook calendar. Say "Schedule a meeting with Priya next Tuesday at 2 PM" and it books it automatically with conflict detection.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #28a745 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-envelope-open-text text-success mr-2" style="font-size:1.4rem;"></i>
                                                <h6 class="font-weight-bold mb-0">Email Drafting &amp; Sending</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Dictate emails hands-free. "Draft an email to Rajesh confirming tomorrow's meeting and send it" — the AI composes and dispatches.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #fd7e14 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-file-invoice-dollar text-warning mr-2" style="font-size:1.4rem;"></i>
                                                <h6 class="font-weight-bold mb-0">Invoice &amp; Expense Assistant</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Say "Create invoice for ABC Pharma for ₹45,000 — Lab Tests + Consultation" and the system generates a PDF invoice ready to send.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #6f42c1 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-chart-line text-purple mr-2" style="font-size:1.4rem; color:#6f42c1;"></i>
                                                <h6 class="font-weight-bold mb-0">Business Analytics Briefing</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Each morning ask "What's my sales summary for this week?" and get an AI-narrated briefing of leads, revenue, chat volume and top queries.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #e83e8c !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-users text-danger mr-2" style="font-size:1.4rem; color:#e83e8c;"></i>
                                                <h6 class="font-weight-bold mb-0">CRM &amp; Lead Follow-up</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Voice-log follow-up notes against leads. "Update lead Anita Sharma — called today, interested in Gold plan, call back Wednesday." Synced to your CRM.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #17a2b8 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-whatsapp text-info mr-2" style="font-size:1.4rem; color:#25D366;"></i>
                                                <h6 class="font-weight-bold mb-0">WhatsApp &amp; SMS Integration</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Send WhatsApp messages or SMS by voice. "Send WhatsApp to +91 98765 43210: Your test results are ready for collection."</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #20c997 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-file-alt text-teal mr-2" style="font-size:1.4rem; color:#20c997;"></i>
                                                <h6 class="font-weight-bold mb-0">Document Dictation &amp; Summary</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Dictate reports, meeting minutes or SOP notes. Summarise uploaded PDFs by asking "What are the key points in this document?"</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #dc3545 !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-mobile-alt text-danger mr-2" style="font-size:1.4rem;"></i>
                                                <h6 class="font-weight-bold mb-0">Mobile App / PWA</h6>
                                            </div>
                                            <p class="small text-muted mb-0">A mobile-optimised progressive web app so you can speak commands while on-site at a client, in a clinic, or on the go — without a laptop.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card h-100 shadow-sm" style="border-left:4px solid #6c757d !important;">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-bell text-secondary mr-2" style="font-size:1.4rem;"></i>
                                                <h6 class="font-weight-bold mb-0">Smart Reminder Notifications</h6>
                                            </div>
                                            <p class="small text-muted mb-0">Browser push notifications and email alerts when a saved reminder is due — so you never miss a follow-up, deadline or appointment.</p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>{{-- end tab-content --}}
                </div>

                <div class="modal-footer justify-content-between">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="paDontShowAgain">
                        <label class="custom-control-label text-muted small" for="paDontShowAgain">Don't show this again</label>
                    </div>
                    <button type="button" class="btn btn-primary" data-dismiss="modal">
                        <i class="fas fa-rocket mr-1"></i> Let's Get Started
                    </button>
                </div>
            </div>
        </div>
    </div>
    {{-- / intro modal --}}

    {{-- Page header bar with help button --}}
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3 p-3 rounded" style="background:linear-gradient(135deg,#e8f4fd,#d1ecf1);">
        <div>
            <h5 class="mb-1 text-dark font-weight-bold"><i class="fas fa-robot mr-2 text-info"></i> AI Personal Assistant</h5>
            <p class="mb-0 small text-muted">Voice &amp; text commands · Notes · Reminders · Tasks · Voice training</p>
        </div>
        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#paIntroModal">
            <i class="fas fa-question-circle mr-1"></i> What can this do?
        </button>
    </div>

    @if($hasAssistantAccess)
        <div class="alert alert-success">
            <strong>Plan Status:</strong> {{ $assistantPlanMessage }}
            @if($assistantPlanStatus === 'trial' && $assistantTrialEndsAt)
                <br><small>Trial ends at: {{ $assistantTrialEndsAt }}</small>
            @endif
        </div>
    @else
        <div class="alert alert-warning">
            <strong>Plan Status:</strong> {{ $assistantPlanMessage }}
        </div>
    @endif

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <nav class="pa-mobile-nav" aria-label="Personal assistant sections">
        @foreach(['assistant'=>['comment','Assistant'],'notes'=>['sticky-note','Notes'],'training'=>['microphone','Training'],'progress'=>['chart-bar','Progress'],'settings'=>['cog','Settings']] as $tab=>[$icon,$label])
            <button type="button" data-pa-tab="{{ $tab }}" aria-pressed="false"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></button>
        @endforeach
    </nav>
    <div class="row pa-main-row">
        <div class="col-lg-5 mb-3 pa-section-column">
            <div class="card mb-3 pa-panel-settings">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user-cog mr-2"></i> Voice Profile</h5>
                </div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        <label>Preferred Language</label>
                        <select class="form-control" wire:model="preferredLanguage">
                            <option value="en">English</option>
                            <option value="hi">Hindi</option>
                            <option value="te">Telugu</option>
                            <option value="ta">Tamil</option>
                            <option value="bn">Bengali</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label>Voice output</label>
                        <p class="small text-muted mb-0">Read results using a local browser speech voice, when available.</p>
                    </div>

                    <div class="form-group mb-3">
                        <label>Custom Vocabulary (one per line)</label>
                        <textarea class="form-control" rows="4" wire:model="customVocabularyText" placeholder="Product names, team names, brand words"></textarea>
                    </div>

                    <div class="form-group mb-3">
                        <label>Correction Map (format: wrong => correct)</label>
                        <textarea class="form-control" rows="4" wire:model="correctionMapText" placeholder="woodin => wooden&#10;calender => calendar"></textarea>
                    </div>

                    <hr>
                    <h6>Training consent</h6>
                    <label class="d-block small"><input type="checkbox" wire:model.live="voiceTrainingConsent"> Retain approved training recordings and transcripts for personalized training and authorized administrator review.</label>
                    <label class="d-block small"><input type="checkbox" wire:model.live="cloudTrainingConsent"> Also allow approved recordings to be transferred to RunPod in Europe for personalized training.</label>
                    <p class="small text-muted">Changes apply to future saves. Delete earlier recordings in Progress.</p>
                    <button type="button" class="btn btn-primary" wire:click="saveProfile">
                        <i class="fas fa-save mr-1"></i> Save Profile
                    </button>
                </div>
            </div>

            <div class="card pa-panel-training">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-graduation-cap mr-2"></i> Onboarding & Voice Training</h5>
                    <span class="badge {{ $onboardingCompleted ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $onboardingCompleted ? 'Completed' : 'In Progress' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border pa-desktop-training-intro">
                        <strong>Progress:</strong> {{ $verifiedSampleCount }} / {{ $minimumVerifiedSamples }} verified samples.
                        <br><small>Read naturally, then transcribe. Exact matches are verified automatically. Confirm any corrections before continuing.</small>
                    </div>

                    <div class="pa-mobile-training-heading">
                        @php($samplePosition = array_search($selectedTrainingText, $this->currentTrainingSamples, true))
                        <strong>Sample {{ $samplePosition === false ? 0 : $samplePosition+1 }} of {{ count($this->currentTrainingSamples) }}</strong>
                        <small>{{ ucfirst($trainingCategory === 'original' ? 'original / technical' : $trainingCategory) }} · {{ ucfirst($trainingMode) }}</small>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-pa-browse>Browse / change samples</button>
                    </div>
                    <div class="pa-training-browser">
                    <div class="form-group mb-3">
                        <label>Reading library</label>
                        <div class="btn-group pa-training-modes w-100" role="group" aria-label="Reading library">
                            <button type="button" class="btn {{ $trainingCategory === 'general' ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTrainingCategory('general')">General</button>
                            <button type="button" class="btn {{ $trainingCategory === 'original' ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTrainingCategory('original')">Original / Technical</button>
                        </div>
                        <small class="text-muted">General includes everyday life, interesting facts, motivation, travel and professional conversations. Your recorded audio and verified progress are retained when switching libraries.</small>
                    </div>
                    <div class="form-group mb-3">
                        <label>Training Mode</label>
                        <div class="btn-group pa-training-modes w-100" role="group">
                            <button type="button" class="btn {{ $trainingMode === 'sentences' ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTrainingMode('sentences')">Sentences</button>
                            <button type="button" class="btn {{ $trainingMode === 'phrases' ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTrainingMode('phrases')">Words / Phrases</button>
                            <button type="button" class="btn {{ $trainingMode === 'paragraphs' ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTrainingMode('paragraphs')">Paragraphs</button>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label>Provided Text Samples <small class="text-muted">({{ count(array_intersect($this->currentTrainingSamples, $verifiedTrainingTexts)) }} / {{ count($this->currentTrainingSamples) }} verified)</small></label>
                        <div id="pa-training-sample-list" data-selected="{{ hash('sha256', $trainingMode.'|'.$selectedTrainingText) }}" class="border rounded pa-training-sample-list">
                            @foreach($this->currentTrainingSamples as $sample)
                                @php($verified = in_array($sample, $verifiedTrainingTexts, true))
                                <button
                                    type="button"
                                    wire:key="pa-sample-{{ hash('sha256', $trainingMode.'|'.$sample) }}"
                                    class="btn btn-sm w-100 text-left pa-sample-button {{ $selectedTrainingText === $sample ? 'btn-info' : 'btn-outline-secondary' }}"
                                    data-active="{{ $selectedTrainingText === $sample ? 'true' : 'false' }}"
                                    aria-current="{{ $selectedTrainingText === $sample ? 'true' : 'false' }}"
                                    wire:click="selectTrainingText(@js($sample))"
                                >
                                    <span class="pa-sample-number">{{ $loop->iteration }}.</span>
                                    <span class="pa-sample-preview">{{ $sample }}</span>
                                    @if($verified)<i class="fas fa-check-circle {{ $selectedTrainingText === $sample ? 'text-white' : 'text-success' }}" title="Verified" aria-label="Verified"></i>@endif
                                </button>
                            @endforeach
                        </div>
                        <small class="text-muted">The list follows your current sample. Full reading text is shown below.</small>
                    </div>

                    </div>
                    @if($onboardingStatus)
                        <div class="alert alert-info py-2">
                            <strong>Status:</strong> {{ $onboardingStatus }}
                        </div>
                    @endif

                    <div id="pa-selected-reading" class="form-group mb-2">
                        <label>Read aloud naturally</label>
                        <div class="border rounded p-2 bg-light pa-reading-text">{{ $selectedTrainingText ?: 'Select a sample above.' }}</div>
                    </div>

                    <input id="onboardingAudioInput" type="file" class="d-none" wire:model="onboardingAudioFile" accept="audio/*">
                    <div class="pa-mobile-record">
                        <button type="button" id="pa-mobile-mic" class="btn btn-danger" onclick="togglePaTrainingMic()" @if(!$hasAssistantAccess) disabled @endif aria-label="Start recording"><i class="fas fa-microphone"></i></button>
                        <small id="pa-mobile-mic-label" wire:ignore>Tap to record</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-2 pa-training-actions">
                        <button type="button" class="btn btn-outline-danger pa-desktop-mic" onclick="startPaRecording('onboarding')" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-microphone mr-1"></i> Start Mic
                        </button>
                        <button type="button" class="btn btn-outline-secondary pa-desktop-mic" onclick="stopPaRecording('onboarding')" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-stop mr-1"></i> Stop
                        </button>
                        <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('onboardingAudioInput').click()" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-upload mr-1"></i> Use Audio File
                        </button>
                        <button type="button" class="btn btn-outline-primary" wire:click="transcribeOnboardingSample" wire:loading.attr="disabled" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-wave-square mr-1"></i> Transcribe Sample
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span id="pa-onboarding-live-indicator" wire:ignore class="badge bg-danger d-none pa-mic-live">
                            <span class="pa-mic-dot"></span> Recording
                        </span>
                        <small id="pa-onboarding-recording-status" wire:ignore class="text-muted mb-0" role="status">Mic idle.</small>
                    </div>
                    <div wire:loading wire:target="onboardingAudioFile,transcribeOnboardingSample" class="small text-primary mb-2"><i class="fas fa-spinner fa-spin mr-1"></i> Processing audio…</div>
                    @error('onboardingAudioFile') <small class="text-danger d-block mb-2">{{ $message }}</small> @enderror

                    <div class="form-group mb-2 {{ !$onboardingTranscript ? 'pa-empty-transcript' : '' }}">
                        <label>Sample Transcript</label>
                        <textarea class="form-control" rows="2" wire:model="onboardingTranscript" readonly></textarea>
                    </div>

                    @if(!empty($recognitionAccuracy))
                        <div class="border rounded p-3 mb-3" style="background:#f8fafc">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div><strong>Recognition accuracy</strong><div class="small text-muted">Compared with selected reading text</div></div>
                                <strong class="h3 mb-0 {{ $recognitionAccuracy['errors'] === 0 ? 'text-success' : 'text-primary' }}">{{ $recognitionAccuracy['accuracy'] }}%</strong>
                            </div>
                            <div class="progress my-2" style="height:7px"><div class="progress-bar {{ $recognitionAccuracy['errors'] === 0 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $recognitionAccuracy['accuracy'] }}%"></div></div>
                            <div class="row text-center small">
                                <div class="col-4">Incorrect<br><strong>{{ $recognitionAccuracy['substitutions'] }}</strong></div>
                                <div class="col-4">Missing<br><strong>{{ $recognitionAccuracy['deletions'] }}</strong></div>
                                <div class="col-4">Additional<br><strong>{{ $recognitionAccuracy['insertions'] }}</strong></div>
                            </div>
                            <div class="small mt-2 {{ $recognitionAccuracy['errors'] === 0 ? 'text-success' : 'text-muted' }}">
                                {{ $recognitionAccuracy['errors'] === 0 ? 'No word errors detected. Automatically verified if you read it exactly.' : 'Review the transcript against what you actually spoke.' }}
                            </div>
                            <small class="text-muted">Ignores capitalization, punctuation and supported number formats. Not a confidence score.</small>
                            @if($recognitionAccuracy['errors'] > 0 && !empty($recognitionAccuracy['alignment']))
                                <div class="border-top pt-3 mt-3">
                                    <strong class="d-block mb-2">Word-by-word comparison</strong>
                                    <div class="small mb-2 d-flex flex-wrap" style="gap:.5rem">
                                        <span class="badge badge-danger">Incorrect</span>
                                        <span class="badge badge-warning">Extra</span>
                                        <span class="badge badge-secondary">Missing</span>
                                        <span class="badge badge-success">Expected word</span>
                                    </div>
                                    <div class="rounded border bg-white p-2 mb-2" style="line-height:2;overflow-wrap:anywhere">
                                        <div class="small text-muted font-weight-bold">Expected reading</div>
                                        @foreach($recognitionAccuracy['alignment'] as $word)
                                            @if($word['type']==='match')<span>{{ $word['expected'] }}</span>
                                            @elseif($word['type']==='substitution')<span class="badge badge-success" style="font-size:inherit;white-space:normal" title="Expected word">{{ $word['expected'] }}</span>
                                            @elseif($word['type']==='deletion')<span class="badge badge-secondary" style="font-size:inherit;white-space:normal;text-decoration:line-through" title="Missing from transcription">{{ $word['expected'] }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="rounded border bg-white p-2 mb-2" style="line-height:2;overflow-wrap:anywhere">
                                        <div class="small text-muted font-weight-bold">Whisper recognized</div>
                                        @foreach($recognitionAccuracy['alignment'] as $word)
                                            @if($word['type']==='match')<span>{{ $word['recognized'] }}</span>
                                            @elseif($word['type']==='substitution')<span class="badge badge-danger" style="font-size:inherit;white-space:normal" title="Expected: {{ $word['expected'] }}">{{ $word['recognized'] }}</span>
                                            @elseif($word['type']==='insertion')<span class="badge badge-warning" style="font-size:inherit;white-space:normal" title="Extra word">{{ $word['recognized'] }}</span>
                                            @elseif($word['type']==='deletion')<span class="badge badge-secondary" style="font-size:inherit;white-space:normal" title="Missing: {{ $word['expected'] }}">[{{ $word['expected'] }} missing]</span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="small text-muted">Comparison uses normalized words; the original transcript above is unchanged. Correct the text to match what you actually said, even if you read something differently.</div>
                                </div>
                            @endif

                        </div>
                    @endif
                    @if($onboardingTranscript && ($recognitionAccuracy['errors'] ?? -1) !== 0)
                        <div class="border rounded p-2 mb-3">
                            <label>Suggested training transcript</label>
                            @if($editingGuidedTranscript)
                                <textarea class="form-control" rows="4" wire:model="onboardingEditedTranscript"></textarea>
                                <small class="text-muted">Enter the words you actually spoke, not what you intended to say.</small>
                            @else
                                <div class="bg-light rounded p-2">{{ $onboardingEditedTranscript }}</div>
                                <small class="d-block text-muted mt-1">Filled from the reading sample. Confirm only if you actually read these words.</small>
                                <button type="button" class="btn btn-outline-secondary btn-sm mt-2" wire:click="editGuidedTranscript">I spoke differently — Edit</button>
                            @endif
                        </div>
                    @endif
                    @if($onboardingTranscript)
                    <details class="pa-training-consent mb-2" @if(!$voiceTrainingConsent) open @endif>
                    <summary class="small">Training consent · {{ $voiceTrainingConsent ? ($cloudTrainingConsent ? 'Local + RunPod' : 'Local only') : 'Not selected' }}</summary>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="paTrainingConsent" wire:model.live="voiceTrainingConsent">
                        <label class="form-check-label small" for="paTrainingConsent">I agree to retain this recording and corrected text for my personalized speech recognition training, including review by authorized training administrators. Avoid recording sensitive information. I can delete saved samples below.</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="paCloudConsentguided" wire:model.live="cloudTrainingConsent">
                        <label class="form-check-label small" for="paCloudConsentguided">Optional: I also agree to transfer this recording and transcript to our RunPod GPU in Europe for personalized speech-recognition training. Do not include confidential information. Local-only storage is available if unchecked.</label>
                    </div>
                    </details>
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-2" wire:click="retryGuidedSample" wire:loading.attr="disabled">Record again</button>
                    <button type="button" class="btn btn-success mb-2 pa-save-next" wire:click="finishGuidedSample" wire:loading.attr="disabled" @if(!$hasAssistantAccess) disabled @endif>
                        <i class="fas fa-check mr-1"></i> {{ ($recognitionAccuracy['errors'] ?? -1) === 0 ? 'Save & Next' : ($editingGuidedTranscript ? 'Confirm actual words & Next' : 'I read correctly — Save & Next') }}
                    </button>
                    <small class="d-block text-muted mb-2">Your choices are remembered for future recordings. Change them at any time. Audio is retained only when local training consent is selected. Unchecking consent affects future saves, not previously saved recordings.</small>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-2" wire:click="skipGuidedSample" wire:loading.attr="disabled">Skip / Next sample</button>

                </div>
            </div>
            <div class="card mt-3 pa-panel-progress">
                <div class="card-header"><h5 class="mb-0">Training progress</h5></div>
                <div class="card-body">
                    <p><strong>{{ $verifiedSampleCount }}</strong> verified reading samples</p>
                    @if(($recognitionSummary['samples'] ?? 0) > 0)
                        <div class="alert alert-light border py-2">
                            <strong>Overall recognition accuracy: {{ $recognitionSummary['accuracy'] }}%</strong>
                            <div class="small text-muted">{{ $recognitionSummary['samples'] }} saved reading attempts · {{ $recognitionSummary['words'] }} normalized reference words · {{ $recognitionSummary['errors'] }} word errors. Based on the most recent 200 saved attempts, before corrections.</div>
                        </div>
                    @endif
                    @if($voiceDatasetStatus)<div class="alert alert-info py-2">{{ $voiceDatasetStatus }}</div>@endif
                    <div class="border rounded p-2 mb-2">
                        <strong>Training dataset:</strong> {{ $voiceDataset['count'] ?? 0 }} recordings / {{ round(($voiceDataset['seconds'] ?? 0)/60,1) }} minutes
                        @php($readiness=$voiceDataset['readiness']??[])
                        <div class="small text-muted mt-2">RunPod preparation: {{ $readiness['clips']??0 }}/40 eligible clips · {{ round(($readiness['seconds']??0)/60,1) }}/10 minutes · {{ $readiness['days']??0 }}/5 recording days. Only cloud-consented eligible samples count. Final dataset validation is required.</div>
                        <div style="max-height:180px;overflow-y:auto">
                            @foreach(($voiceDataset['recordings'] ?? []) as $sample)
                                <div class="d-flex align-items-center justify-content-between border-bottom py-1" wire:key="voice-{{ $sample['id'] }}">
                                    <small>{{ \Illuminate\Support\Str::limit($sample['corrected_transcript'],70) }}</small>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteVoiceDatasetSample('{{ $sample['id'] }}')" wire:confirm="Delete this training recording?">Delete</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3 pa-section-column">
            @if(!$onboardingCompleted)
                <div class="alert alert-info pa-panel-assistant">
                    <strong>Optional voice training</strong><br>
                    You can use the assistant now. Voice training is optional.
                </div>
            @endif

            <div class="card pa-panel-assistant">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-microphone-alt mr-2"></i> Assistant Console</h5>
                </div>
                <div class="card-body">
                    <input id="commandAudioInput" type="file" class="d-none" wire:model="audioFile" accept="audio/*">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="btn btn-outline-danger" onclick="startPaRecording('command')" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-microphone mr-1"></i> Start Mic
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="stopPaRecording('command')" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-stop mr-1"></i> Stop
                        </button>
                        <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('commandAudioInput').click()" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-upload mr-1"></i> Use Audio File
                        </button>
                        <button type="button" class="btn btn-outline-primary" wire:click="transcribeVoice" wire:loading.attr="disabled" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-wave-square mr-1"></i> Transcribe
                        </button>
                        <button type="button" class="btn btn-success" wire:click="processCommand" wire:loading.attr="disabled" @if(!$hasAssistantAccess) disabled @endif>
                            <i class="fas fa-play mr-1"></i> Run Command
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span id="pa-command-live-indicator" class="badge bg-danger d-none pa-mic-live">
                            <span class="pa-mic-dot"></span> Recording
                        </span>
                        <small id="pa-command-recording-status" class="text-muted mb-0">Mic idle.</small>
                    </div>
                    @error('audioFile') <small class="text-danger d-block mb-2">{{ $message }}</small> @enderror

                    <div class="form-group mb-3">
                        <label>Manual Command Input</label>
                        <textarea class="form-control" rows="2" wire:model="inputText" placeholder="Type command, e.g. Add reminder for tomorrow 10 AM"></textarea>
                        @error('inputText') <small class="text-danger d-block mt-1">{{ $message }}</small> @enderror
                    </div>

                    <div class="form-group mb-3">
                        <label>Transcript</label>
                        <textarea class="form-control" rows="3" wire:model="transcript" readonly></textarea>
                    </div>

                    <div class="form-group mb-3">
                        <label>Editable Transcript</label>
                        <textarea class="form-control" rows="3" wire:model="editedTranscript"></textarea>
                    </div>

                    @if($transcript)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="paDictationConsent" wire:model.live="voiceTrainingConsent">
                            <label class="form-check-label small" for="paDictationConsent">Retain this recording and corrected text for my personalized speech recognition training, including review by authorized training administrators.</label>
                        </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="paCloudConsentdictation" wire:model.live="cloudTrainingConsent">
                        <label class="form-check-label small" for="paCloudConsentdictation">Optional: I also agree to transfer this recording and transcript to our RunPod GPU in Europe for personalized speech-recognition training. Do not include confidential information. Local-only storage is available if unchecked.</label>
                    </div>
                        <small class="d-block text-muted mb-2">Your choices are remembered. Ordinary voice commands are not saved as training data unless you use the save button below.</small>
                        <button type="button" class="btn btn-outline-primary btn-sm mb-2" wire:click="saveVoiceDatasetSample('dictation')" wire:loading.attr="disabled">Save corrected recording for training</button>
                        @if($voiceDatasetStatus)<small class="d-block mb-2">{{ $voiceDatasetStatus }}</small>@endif
                    @endif
                    <div class="alert alert-info">
                        <strong>Assistant Reply:</strong><br><span style="white-space:pre-wrap">
                        {{ $assistantReply ?: 'No response yet.' }}</span>
                    </div>

                    @if($actionStatus)
                        <div class="alert alert-secondary py-2">
                            <strong>Status:</strong> {{ $actionStatus }}
                        </div>
                    @endif

                    @if($assistantReply)
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="if(window.speechSynthesis){speechSynthesis.cancel(); const u=new SpeechSynthesisUtterance(this.dataset.reply); u.lang=this.dataset.lang; const v=speechSynthesis.getVoices().find(v=>v.localService && v.lang.startsWith(u.lang)); if(v){u.voice=v; speechSynthesis.speak(u);}else{alert('No local speech voice available for this language.');}}" data-reply="{{ $assistantReply }}" data-lang="{{ $preferredLanguage }}"><i class="fas fa-volume-up"></i> Read result</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.speechSynthesis?.cancel()">Stop reading</button>
                    @endif
                </div>
            </div>

            <div class="card mt-3 pa-panel-assistant">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-history mr-2"></i> Recent Voice Interaction</h6>
                </div>
                <div class="card-body" style="max-height: 280px; overflow-y: auto;">
                    @forelse($history as $item)
                        <div class="mb-2">
                            <span class="badge {{ ($item['role'] ?? '') === 'assistant' ? 'bg-secondary' : 'bg-primary' }}">{{ ucfirst($item['role'] ?? 'user') }}</span>
                            <small class="text-muted ml-2">{{ $item['at'] ?? '' }}</small>
                            <div class="border rounded p-2 mt-1">{{ $item['text'] ?? '' }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No interactions yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card mt-3 pa-panel-notes">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-tasks mr-2"></i> Saved Items (MySQL Memory: Notes, Dictation, Reminders, Tasks)</h6>
                </div>
                <div class="card-body" style="max-height: 320px; overflow-y: auto;">
                    @forelse($savedItems as $item)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-dark text-uppercase">{{ $item['type'] }}</span>
                                <small class="text-muted">{{ $item['created_at'] ?? '' }}</small>
                            </div>
                            @if($editingItemId === ($item['id'] ?? null))
                                <div class="form-group mb-2">
                                    <label class="small mb-1">Type</label>
                                    <select class="form-control form-control-sm" wire:model="editType">
                                        <option value="note">note</option>
                                        <option value="task">task</option>
                                        <option value="reminder">reminder</option>
                                        <option value="dictation">dictation</option>
                                        <option value="email_draft">email_draft</option>
                                        <option value="email">email</option>
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="small mb-1">Title</label>
                                    <input type="text" class="form-control form-control-sm" wire:model="editTitle">
                                </div>
                                <div class="form-group mb-2">
                                    <label class="small mb-1">Content</label>
                                    <textarea class="form-control form-control-sm" rows="3" wire:model="editContent"></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-4 mb-2">
                                        <label class="small mb-1">Status</label>
                                        <select class="form-control form-control-sm" wire:model="editStatus">
                                            <option value="pending">pending</option>
                                            <option value="saved">saved</option>
                                            <option value="completed">completed</option>
                                            <option value="draft">draft</option>
                                            <option value="pending_confirmation">pending_confirmation</option>
                                            <option value="sent">sent</option>
                                            <option value="send_failed">send_failed</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-8 mb-2">
                                        <label class="small mb-1">Due At</label>
                                        <input type="datetime-local" class="form-control form-control-sm" wire:model="editDueAt">
                                    </div>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="small mb-1">Tags / Keywords (comma separated)</label>
                                    <input type="text" class="form-control form-control-sm" wire:model="editTags" placeholder="client, urgent, billing">
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-success" wire:click="saveEditedItem">
                                        <i class="fas fa-save mr-1"></i> Save
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelEditSavedItem">
                                        Cancel
                                    </button>
                                </div>
                            @else
                                <div class="font-weight-bold">{{ $item['title'] ?: 'Untitled' }}</div>
                                @if(!empty($item['content']))
                                    <div class="small mt-1">{{ $item['content'] }}</div>
                                @endif
                                <div class="mt-1">
                                    <small class="text-muted">Status: {{ $item['status'] ?? 'pending' }}</small>
                                    @if(!empty($item['due_at']))
                                        <small class="text-muted ms-2">Due: {{ $item['due_at'] }}</small>
                                    @endif
                                </div>
                                @if(!empty($item['tags']))
                                    <div class="mt-1">
                                        <small class="text-muted">Tags: {{ $item['tags'] }}</small>
                                    </div>
                                @endif
                                <div class="mt-2 d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editSavedItem({{ $item['id'] }})">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteSavedItem({{ $item['id'] }})" onclick="return confirm('Delete this saved item?')">
                                        <i class="fas fa-trash mr-1"></i> Delete
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No saved items yet. Try commands like “add note…” or “remind me tomorrow at 10”. You can edit every saved row here with keyboard and mouse.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @once
        <style>
            .pa-page { min-width: 0; overflow-wrap: anywhere; }
            .pa-mobile-nav,.pa-mobile-training-heading,.pa-mobile-record {display:none}
            @media(max-width:991.98px){
                .pa-page {padding-bottom:calc(84px + env(safe-area-inset-bottom));}
                .pa-mobile-nav {display:flex;position:fixed;bottom:0;left:0;right:0;z-index:1035;background:#fff;border-top:1px solid #ddd;padding:6px 4px calc(6px + env(safe-area-inset-bottom));box-shadow:0 -2px 12px #0001;}
                .pa-mobile-nav button {flex:1;min-width:0;border:0;background:transparent;color:#64748b;display:flex;flex-direction:column;align-items:center;gap:4px;font-size:11px;padding:6px 0;}
                .pa-mobile-nav button i {font-size:19px;}
                .pa-mobile-nav button[aria-pressed=true] {color:#1769aa;font-weight:700;background:#edf5ff;border-radius:8px;}
                body[data-pa-tab] .pa-main-row .card,body[data-pa-tab] .pa-main-row > div > .alert {display:none}
                body[data-pa-tab=assistant] .pa-main-row .pa-panel-assistant,body[data-pa-tab=notes] .pa-main-row .pa-panel-notes,body[data-pa-tab=training] .pa-main-row .pa-panel-training,body[data-pa-tab=progress] .pa-main-row .pa-panel-progress,body[data-pa-tab=settings] .pa-main-row .pa-panel-settings {display:block}
                body[data-pa-tab=assistant] .pa-section-column:first-child,body[data-pa-tab=notes] .pa-section-column:first-child,body[data-pa-tab=training] .pa-section-column:last-child,body[data-pa-tab=progress] .pa-section-column:last-child,body[data-pa-tab=settings] .pa-section-column:last-child {display:none}
                .pa-mobile-training-heading {display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;margin-bottom:12px}
                .pa-mobile-training-heading small {color:#64748b}
                .pa-training-browser {display:none}
                body.pa-browse-open .pa-training-browser {display:block}
                .pa-desktop-training-intro,.pa-empty-transcript {display:none}
                .pa-mobile-record {display:flex;flex-direction:column;align-items:center;gap:8px;margin:16px 0;}
                #pa-mobile-mic {width:72px;height:72px;border-radius:50%;font-size:30px;}
                .pa-training-actions .pa-desktop-mic {display:none}
                .pa-training-actions {justify-content:center}
                .pa-reading-text {font-size:17px;line-height:1.65;padding:16px!important}
                .pa-save-next {width:100%;min-height:44px}
                .pa-panel-notes .card-body {max-height:none!important}
            }
            .pa-page .card, .pa-page .card-body, .pa-page .d-flex > div { min-width: 0; }
            .pa-page .btn { max-width: 100%; white-space: normal; overflow-wrap: anywhere; }
            .pa-page .badge { max-width: 100%; white-space: normal; }
            .pa-page .pa-training-sample-list {
                height: 256px; overflow-y: auto; overflow-x: hidden;
                padding: 4px; overscroll-behavior-y: contain;
                scrollbar-gutter: stable; overflow-anchor: none;
            }
            .pa-page .pa-sample-button {
                text-align: left; display: flex; align-items: center;
                gap: .45rem; height: 58px; margin-bottom: 4px; overflow: hidden;
            }
            .pa-page .pa-sample-number { flex: 0 0 1.6rem; font-weight: 600; }
            .pa-page .pa-sample-preview {
                min-width: 0; flex: 1; display: -webkit-box;
                -webkit-box-orient: vertical; -webkit-line-clamp: 2;
                overflow: hidden; line-height: 1.35;
            }
            .pa-page #pa-selected-reading { scroll-margin-top: 90px; }
            .pa-page .pa-training-modes { flex-wrap: wrap; gap: .25rem; }
            .pa-page .pa-training-modes > .btn { flex: 1 1 6rem; margin-left: 0; border-radius: .25rem; }
            .pa-page .card-body input, .pa-page .card-body select, .pa-page .card-body textarea { min-width: 0; max-width: 100%; }
            @media (max-width: 575.98px) {
                .pa-page { padding-left: .5rem; padding-right: .5rem; }
                .pa-page .card-body { padding: .75rem; }
                .pa-page .modal-body .tab-content { padding-left: .75rem !important; padding-right: .75rem !important; }
                .pa-page .modal-header, .pa-page .modal-footer { flex-wrap: wrap; gap: .5rem; }
            }

            .pa-mic-live {
                display: inline-flex;
                align-items: center;
                gap: .35rem;
            }

            .pa-mic-dot {
                width: .5rem;
                height: .5rem;
                border-radius: 50%;
                background: currentColor;
                box-shadow: 0 0 0 0 rgba(255, 255, 255, .5);
                animation: paMicPulse 1.1s infinite;
            }

            @keyframes paMicPulse {
                0% { transform: scale(1); opacity: 1; }
                50% { transform: scale(1.35); opacity: .65; }
                100% { transform: scale(1); opacity: 1; }
            }
        </style>
        <script>
            // Follow selection changes after Livewire has updated the DOM.
            (() => {
                let previousSelection = null;
                let pending = false;
                function followSelection() {
                    pending = false;
                    const list = document.getElementById('pa-training-sample-list');
                    if (!list) { previousSelection = null; return; }
                    const key = list.dataset.selected;
                    if (key === previousSelection) return;
                    const active = list.querySelector('[data-active="true"]');
                    if (!active) return;
                    const initial = previousSelection === null;
                    previousSelection = key;
                    const behavior = initial || window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
                    // Keep one preceding sample and two following samples visible where possible.
                    const offset = active.getBoundingClientRect().top - list.getBoundingClientRect().top + list.scrollTop;
                    list.scrollTo({top: Math.max(0, offset - active.offsetHeight - 8), behavior});
                    if (!initial) {
                        const reading = document.getElementById('pa-selected-reading');
                        if (reading) {
                            const rect = reading.getBoundingClientRect();
                            if (rect.top < 80 || rect.top > window.innerHeight - 120) {
                                reading.scrollIntoView({block:'start', inline:'nearest', behavior});
                            }
                        }
                    }
                }
                function schedule() {
                    if (pending) return;
                    pending = true;
                    requestAnimationFrame(followSelection);
                }
                function init() {
                    const page = document.querySelector('.pa-page');
                    if (!page) return;
                    new MutationObserver(schedule).observe(page, {
                        subtree:true, childList:true, attributes:true,
                        attributeFilter:['data-selected','data-active']
                    });
                    schedule();
                }
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true});
                else init();
            })();

            (() => {
                const apply = () => {
                    const tab = document.body.dataset.paTab || 'assistant';
                    document.body.dataset.paTab = tab;
                    document.querySelectorAll('.pa-mobile-nav button[data-pa-tab]').forEach(b => { const pressed=String(b.dataset.paTab===tab); if(b.getAttribute('aria-pressed')!==pressed)b.setAttribute('aria-pressed',pressed); });
                };
                function init() {
                    if (!document.querySelector('.pa-page')) return;
                    try {document.body.dataset.paTab=sessionStorage.getItem('pa-mobile-tab')||'assistant';} catch(e){document.body.dataset.paTab='assistant';}
                    apply();
                    document.addEventListener('click', e => {
                        // The body also carries data-pa-tab for CSS; it is not a navigation button.
                        const button=e.target.closest('.pa-mobile-nav button[data-pa-tab]');
                        if(button && document.body.dataset.paTab!==button.dataset.paTab){
                            document.body.dataset.paTab=button.dataset.paTab;
                            try{sessionStorage.setItem('pa-mobile-tab',button.dataset.paTab);}catch(e){}
                            apply();window.scrollTo({top:0,behavior:'auto'});
                        }
                        if(e.target.closest('[data-pa-browse]')){
                            document.body.classList.toggle('pa-browse-open');
                            const list=document.getElementById('pa-training-sample-list');
                            if(list && document.body.classList.contains('pa-browse-open')){
                                const active=list.querySelector('[data-active=true]');
                                if(active) list.scrollTop=Math.max(0,active.offsetTop-list.offsetTop-62);
                            }
                        }
                        if(e.target.closest('.pa-sample-button') && window.innerWidth<992) document.body.classList.remove('pa-browse-open');
                    });
                    new MutationObserver(apply).observe(document.querySelector('.pa-page'),{childList:true,subtree:true});
                }
                if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
            })();
            function togglePaTrainingMic(){
                const state=window.paRecorderState;
                if(state.busy || state.starting)return;
                if(state.mediaRecorder?.state==='recording')stopPaRecording('onboarding');
                else startPaRecording('onboarding');
            }

            window.paRecorderState = {
                mediaRecorder: null,
                stream: null,
                chunks: [],
                target: null, busy: false, starting: false, timer: null, startedAt: 0,
            };

            async function startPaRecording(target) {
                const statusEl = document.getElementById(target === 'onboarding' ? 'pa-onboarding-recording-status' : 'pa-command-recording-status');
                const liveEl = document.getElementById(target === 'onboarding' ? 'pa-onboarding-live-indicator' : 'pa-command-live-indicator');
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    if (statusEl) statusEl.textContent = 'Microphone is not supported in this browser.';
                    return;
                }

                try {
                    if (window.paRecorderState.busy || window.paRecorderState.starting || (window.paRecorderState.mediaRecorder && window.paRecorderState.mediaRecorder.state === 'recording')) {
                        return;
                    }

                    window.paRecorderState.starting = true;
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    const recorder = new MediaRecorder(stream);

                    window.paRecorderState.stream = stream;
                    window.paRecorderState.mediaRecorder = recorder;
                    window.paRecorderState.chunks = [];
                    window.paRecorderState.target = target;

                    recorder.ondataavailable = (event) => {
                        if (event.data && event.data.size > 0) {
                            window.paRecorderState.chunks.push(event.data);
                        }
                    };

                    recorder.onstop = () => {
                        const state=window.paRecorderState;
                        clearInterval(state.timer);
                        stream.getTracks().forEach(track=>track.stop());
                        const mime=recorder.mimeType || 'audio/webm';
                        const ext=mime.includes('mp4')?'m4a':mime.includes('ogg')?'ogg':'webm';
                        const blob=new Blob(state.chunks,{type:mime});
                        const file=new File([blob],`pa-${target}-${Date.now()}.${ext}`,{type:mime});
                        const input=document.getElementById(target==='onboarding'?'onboardingAudioInput':'commandAudioInput');
                        const mic=document.getElementById('pa-mobile-mic');
                        const label=document.getElementById('pa-mobile-mic-label');
                        const setStatus=text=>{const el=document.getElementById(target==='onboarding'?'pa-onboarding-recording-status':'pa-command-recording-status');if(el)el.textContent=text;};
                        const finish=text=>{
                            state.busy=false;
                            if(target==='onboarding'){
                                if(mic)mic.disabled=false;
                                if(label)label.textContent='Tap to record again';
                            }
                            setStatus(text);
                        };
                        if(blob.size<100){finish('No audio captured. Please record again.');return;}
                        if(blob.size>2097152){finish('Recording exceeds 2 MB. Please record a shorter clip.');return;}
                        if(!input){finish('Audio input unavailable. Refresh and retry.');return;}
                        const component=input.closest('[wire\\:id]');
                        const wire=component && window.Livewire?.find(component.getAttribute('wire:id'));
                        if(!wire){finish('Upload unavailable. Refresh and retry.');return;}
                        state.busy=true;
                        const property=target==='onboarding'?'onboardingAudioFile':'audioFile';
                        const auto=target==='onboarding' && window.innerWidth<992;
                        if(target==='onboarding' && mic)mic.disabled=true;
                        setStatus('Uploading recording…');
                        wire.$upload(property,file,async()=>{
                            if(auto){
                                setStatus('Transcribing recording…');
                                try{await wire.$call('transcribeOnboardingSample');finish('Transcription request finished. Review the result or error below.');}
                                catch(e){finish('Transcription failed. Please retry.');}
                            }else finish('Recording uploaded. Click Transcribe.');
                        },()=>finish('Upload failed. Please record again.'),event=>{
                            setStatus('Uploading recording… '+(event.detail?.progress??0)+'%');
                        });
                    };

                    recorder.start(250);
                    window.paRecorderState.starting=false;
                    window.paRecorderState.startedAt=Date.now();
                    window.paRecorderState.timer=setInterval(()=>{
                        if(recorder.state!=='recording')return;
                        const seconds=Math.floor((Date.now()-window.paRecorderState.startedAt)/1000);
                        if(statusEl)statusEl.textContent='Recording… '+seconds+'s';
                        if(seconds>=55)stopPaRecording(target);
                    },500);
                    if(target==='onboarding'){
                        const mic=document.getElementById('pa-mobile-mic');
                        const label=document.getElementById('pa-mobile-mic-label');
                        if(mic){mic.innerHTML='<i class="fas fa-stop"></i>';mic.setAttribute('aria-label','Stop recording');}
                        if(label)label.textContent='Tap to stop';
                    }
                    if (liveEl) liveEl.classList.remove('d-none');
                    if (statusEl) statusEl.textContent = 'Recording... click Stop when done.';
                } catch (error) {
                    window.paRecorderState.starting=false;
                    if(window.paRecorderState.stream)window.paRecorderState.stream.getTracks().forEach(track=>track.stop());
                    if (liveEl) liveEl.classList.add('d-none');
                    if (statusEl) {
                        if (error && error.name === 'NotAllowedError') {
                            statusEl.textContent = 'Microphone permission was blocked. Allow microphone for this site in browser settings, then retry.';
                        } else if (error && error.name === 'NotFoundError') {
                            statusEl.textContent = 'No microphone device found. Connect a mic or use "Use Audio File".';
                        } else {
                            statusEl.textContent = 'Could not access microphone. Use "Use Audio File" or allow mic permission in browser settings.';
                        }
                    }
                }
            }

            function stopPaRecording(target) {
                const statusEl = document.getElementById(target === 'onboarding' ? 'pa-onboarding-recording-status' : 'pa-command-recording-status');
                const liveEl = document.getElementById(target === 'onboarding' ? 'pa-onboarding-live-indicator' : 'pa-command-live-indicator');
                const recorder = window.paRecorderState.mediaRecorder;
                if (!recorder || recorder.state !== 'recording' || window.paRecorderState.target !== target) {
                    if (statusEl) statusEl.textContent = 'No active recording.';
                    if (liveEl) liveEl.classList.add('d-none');
                    return;
                }

                window.paRecorderState.busy=true;
                clearInterval(window.paRecorderState.timer);
                recorder.stop();
                if(target==='onboarding'){
                    const mic=document.getElementById('pa-mobile-mic');
                    const label=document.getElementById('pa-mobile-mic-label');
                    if(mic){mic.disabled=true;mic.innerHTML='<i class="fas fa-microphone"></i>';mic.setAttribute('aria-label','Start recording');}
                    if(label)label.textContent='Processing recording…';
                }
                if (liveEl) liveEl.classList.add('d-none');
                if (statusEl) statusEl.textContent = 'Processing recording...';
            }

            // Auto-show intro modal on first visit
            document.addEventListener('DOMContentLoaded', function () {
                if (!localStorage.getItem('pa_intro_seen')) {
                    var modal = new bootstrap.Modal(document.getElementById('paIntroModal'), {});
                    // Fallback for AdminLTE (jQuery)
                    if (typeof $ !== 'undefined') {
                        $('#paIntroModal').modal('show');
                    } else {
                        modal.show();
                    }
                }

                // Mark as seen when modal is hidden
                document.getElementById('paIntroModal').addEventListener('hidden.bs.modal', function () {
                    if (document.getElementById('paDontShowAgain').checked) {
                        localStorage.setItem('pa_intro_seen', '1');
                    }
                });
                // Support jQuery modal hidden event too
                if (typeof $ !== 'undefined') {
                    $('#paIntroModal').on('hidden.bs.modal', function () {
                        if (document.getElementById('paDontShowAgain').checked) {
                            localStorage.setItem('pa_intro_seen', '1');
                        }
                    });
                }
            });
        </script>
    @endonce
</div>
