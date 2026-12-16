<?php

namespace App\Livewire\Customer;

use App\Models\PersonalAssistantItem;
use App\Models\PersonalAssistantProfile;
use App\Models\AdminSetting;
use App\Services\AiAgentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class PersonalAssistant extends Component
{
    public function boot(): void
    {
        abort_if(session()->has('impersonator_id'),403,'Private assistant is unavailable during administrator impersonation.');
    }

    use WithFileUploads;

    public $audioFile;
    public bool $voiceTrainingConsent = false;
    public bool $cloudTrainingConsent = false;
    public array $voiceDataset = [];
    public string $voiceDatasetStatus = '';

    public $inputText = '';
    public $transcript = '';
    public $editedTranscript = '';
    public $assistantReply = '';
    public $audioReplyBase64 = '';
    public $audioReplyMimeType = 'audio/wav';

    public $preferredLanguage = 'en';
    public $onboardingAudioFile;
    public $onboardingTranscript = '';
    public $onboardingEditedTranscript = '';
    public $ttsProvider = 'xtts';
    public $customVocabularyText = '';
    public $correctionMapText = '';
    public $onboardingSample = '';

    public $history = [];
    public $savedItems = [];
    public $editingItemId = null;
    public $editType = 'note';
    public $editTitle = '';
    public $editContent = '';
    public $editStatus = 'pending';
    public $editDueAt = '';
    public $editTags = '';
    public $actionStatus = '';
    public $onboardingStatus = '';
    public $isProcessing = false;
    public $assistantPlanStatus = 'trial';
    public $trainingMode = 'sentences';
    public string $trainingCategory = 'general';
    public $selectedTrainingText = '';
    public $verifiedSampleCount = 0;
    public $onboardingCompleted = false;
    public $trainingRuns = [];
    public array $recognitionAccuracy = [];
    public bool $editingGuidedTranscript = false;
    public array $recognitionSummary = [];
    public array $verifiedTrainingTexts = [];
    #[\Livewire\Attributes\Locked]
    public string $guidedAttemptKey = '';
    public bool $guidedAttemptRecorded = false;
    public $minimumVerifiedSamples = 3;
    public $assistantTrialEndsAt = null;
    public $assistantTrialDaysLeft = 0;
    public $hasAssistantAccess = true;
    public $assistantPlanMessage = '';
    public $assistantMonthlyPrice = '12';

    protected $rules = [
        'preferredLanguage' => 'required|string|max:16',
        'ttsProvider' => 'required|string|max:32',
        'customVocabularyText' => 'nullable|string|max:4000',
        'correctionMapText' => 'nullable|string|max:4000',
    ];

    public function mount()
    {
        $this->loadProfile();
        $this->loadSavedItems();
        $this->setDefaultTrainingSample();
        $this->persistTrainingUiState();
        $this->loadVoiceDataset();
    }

    public function loadProfile(): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $profile = PersonalAssistantProfile::firstOrCreate(
            [
                'user_id' => $user->id,
                'organization_id' => $organization?->id,
            ],
            [
                'preferred_language' => 'en',
                'tts_provider' => 'xtts',
                'custom_vocabulary' => [],
                'correction_map' => [],
                'training_samples' => [],
                'settings' => [
                    'enable_voice_output' => true,
                    'enable_learning' => true,
                ],
            ]
        );

        $this->voiceTrainingConsent = ($profile->settings['voice_training_consent_v1'] ?? false) === true;
        $this->cloudTrainingConsent = ($profile->settings['cloud_training_consent_v1'] ?? false) === true;
        $this->preferredLanguage = $profile->preferred_language ?: 'en';
        $this->ttsProvider = $profile->tts_provider ?: 'xtts';
        $this->customVocabularyText = implode("\n", $profile->custom_vocabulary ?? []);

        $this->trainingRuns = array_slice($profile->settings['onboarding_runs'] ?? [], -40);
        $this->recognitionSummary = \App\Services\VoiceRecognitionAccuracy::aggregate($profile->settings['onboarding_runs'] ?? []);
        $this->verifiedTrainingTexts = array_keys(array_filter($profile->settings['verified_samples'] ?? []));
        $this->verifiedSampleCount = (int) ($profile->settings['verified_sample_count'] ?? 0);
        $this->onboardingCompleted = (bool) ($profile->settings['onboarding_completed'] ?? false);
        $savedMode = (string) ($profile->settings['training_mode'] ?? 'sentences');
        $this->trainingMode = in_array($savedMode, ['sentences', 'phrases', 'paragraphs'], true) ? $savedMode : 'sentences';
        $this->selectedTrainingText = (string) ($profile->settings['selected_training_text'] ?? '');
        $savedCategory = $profile->settings['training_category'] ?? null;
        if (in_array($savedCategory, ['general','original'], true)) {
            $this->trainingCategory = $savedCategory;
        } else {
            // Existing readers retain their exact selected sample and library.
            $this->trainingCategory = in_array($this->selectedTrainingText, $this->originalTrainingSamples(), true)
                && ($this->verifiedSampleCount > 0 || !empty($profile->settings['onboarding_runs']))
                ? 'original' : 'general';
        }

        $corrections = [];
        foreach (($profile->correction_map ?? []) as $source => $target) {
            $corrections[] = trim((string) $source) . ' => ' . trim((string) $target);
        }
        $this->correctionMapText = implode("\n", $corrections);
        $this->history = array_slice($profile->settings['recent_history'] ?? [], -20);
        $this->initializePlanStatus($profile);
    }

    public function updatedVoiceTrainingConsent(): void
    {
        $this->persistVoiceConsent('voice_training_consent_v1', $this->voiceTrainingConsent);
    }

    public function updatedCloudTrainingConsent(): void
    {
        $this->persistVoiceConsent('cloud_training_consent_v1', $this->cloudTrainingConsent);
    }

    private function persistVoiceConsent(string $key, bool $value): void
    {
        $user = Auth::user();
        abort_unless($user && !session()->has('impersonator_id'), 403);
        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $key, $value) {
            $profile = PersonalAssistantProfile::where('user_id', $user->id)
                ->where('organization_id', $user->primaryOrganization()?->id)
                ->lockForUpdate()->firstOrFail();
            $settings = $profile->settings ?? [];
            $settings[$key] = $value;
            $settings[$key.'_updated_at'] = now()->toISOString();
            $profile->settings = $settings;
            $profile->save();
        });
    }

    public function setTrainingCategory(string $category): void
    {
        if (!in_array($category, ['general','original'], true) || $category === $this->trainingCategory) return;
        $this->resetGuidedAttempt();
        $this->trainingCategory = $category;
        $this->selectedTrainingText = '';
        $this->setDefaultTrainingSample();
        $this->persistTrainingUiState();
    }

    public function setTrainingMode(string $mode): void
    {
        $this->resetGuidedAttempt();
        $this->trainingMode = in_array($mode, ['sentences', 'phrases', 'paragraphs'], true) ? $mode : 'sentences';
        $this->setDefaultTrainingSample();
        $this->persistTrainingUiState();
    }

    public function selectTrainingText(string $text): void
    {
        if (!in_array(trim($text), $this->currentTrainingSamples, true)) return;
        $this->resetGuidedAttempt();
        $this->selectedTrainingText = trim($text);
        $this->persistTrainingUiState();
    }

    public function saveProfile(): void
    {
        $this->validate();

        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $customVocabulary = collect(preg_split('/[\r\n,]+/', (string) $this->customVocabularyText) ?: [])
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->unique()
            ->values()
            ->all();

        $correctionMap = [];
        $lines = preg_split('/\r\n|\r|\n/', (string) $this->correctionMapText) ?: [];
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || !str_contains($line, '=>')) {
                continue;
            }
            [$source, $target] = array_map('trim', explode('=>', $line, 2));
            if ($source !== '' && $target !== '') {
                $correctionMap[$source] = $target;
            }
        }

        $profile = PersonalAssistantProfile::firstOrNew([
            'user_id' => $user->id,
            'organization_id' => $organization?->id,
        ]);

        $profile->preferred_language = $this->preferredLanguage;
        $profile->tts_provider = $this->ttsProvider;
        $profile->custom_vocabulary = $customVocabulary;
        $profile->correction_map = $correctionMap;
        $profile->settings = array_merge($profile->settings ?? [], [
            'enable_voice_output' => true,
            'enable_learning' => true,
        ]);

        if (trim($this->onboardingSample) !== '') {
            $samples = $profile->training_samples ?? [];
            $samples[] = [
                'type' => 'free_speech',
                'text' => trim($this->onboardingSample),
                'captured_at' => now()->toISOString(),
            ];
            $profile->training_samples = array_slice($samples, -25);
        }

        $profile->save();

        session()->flash('success', 'Personal assistant profile saved successfully.');
    }

    private function localVoiceTranscribe($file): string
    {
        $service = app(\App\Services\PersonalVoiceService::class);
        $result = $service->request((int) Auth::id(),'transcribe',[
            'language'=>$service->language($this->preferredLanguage),
            'audio'=>$service->audio($file),
        ]);
        $text = trim((string)($result['transcript']??''));
        if ($text === '') throw new \RuntimeException('No speech was recognized. Please retry.');
        return $text;
    }

    public function transcribeVoice(AiAgentService $aiAgentService): void
    {
        $this->resetErrorBag();
        $this->loadProfile();
        if (!$this->hasAssistantAccess) { $this->addError('audioFile','Assistant access is inactive.'); return; }
        $this->isProcessing = true;
        try {
            $this->transcript = $this->localVoiceTranscribe($this->audioFile);
            $this->editedTranscript = $this->applyCorrections($this->transcript);
        } catch (\Throwable $e) {
            $this->transcript = $this->editedTranscript = '';
            $this->addError('audioFile',$e instanceof \RuntimeException ? $e->getMessage() : 'Voice transcription failed.');
        } finally { $this->isProcessing = false; }
    }

    private function resetGuidedAttempt(): void
    {
        $this->recognitionAccuracy = [];
        $this->editingGuidedTranscript = false;
        $this->onboardingTranscript = $this->onboardingEditedTranscript = '';
        $this->guidedAttemptKey = '';
        $this->guidedAttemptRecorded = false;
        $this->onboardingAudioFile = null;
        $this->onboardingStatus = '';
    }

    public function updatedOnboardingAudioFile(): void
    {
        $this->recognitionAccuracy = [];
        $this->editingGuidedTranscript = false;
        $this->onboardingTranscript = $this->onboardingEditedTranscript = '';
        $this->guidedAttemptKey = '';
        $this->guidedAttemptRecorded = false;
        $this->onboardingStatus = '';
    }

    public function transcribeOnboardingSample(AiAgentService $aiAgentService): void
    {
        $this->recognitionAccuracy = [];
        $this->editingGuidedTranscript = false;
        $this->guidedAttemptKey = '';
        $this->guidedAttemptRecorded = false;
        $this->resetErrorBag();
        $this->loadProfile();
        if (!$this->hasAssistantAccess) { $this->addError('onboardingAudioFile','Assistant access is inactive.'); return; }
        if (!in_array($this->selectedTrainingText, $this->currentTrainingSamples, true)) {
            $this->addError('onboardingAudioFile','Select a reading sample first.'); return;
        }
        $this->isProcessing = true;
        try {
            $this->onboardingTranscript = $this->localVoiceTranscribe($this->onboardingAudioFile);
            $this->guidedAttemptKey = hash('sha256', $this->selectedTrainingText . '|' . hash_file('sha256', $this->onboardingAudioFile->getRealPath()));
            // The reading text is a proposed ground truth, not a verified transcript.
            $this->onboardingEditedTranscript = $this->selectedTrainingText;
            $this->recognitionAccuracy = \App\Services\VoiceRecognitionAccuracy::compare($this->selectedTrainingText, $this->onboardingTranscript, true);
            if (($this->recognitionAccuracy['errors'] ?? -1) === 0 && $this->saveOnboardingCorrection()) {
                $this->onboardingStatus = 'Verified automatically. No correction needed. Continue when ready.';
            } else {
                $this->onboardingStatus = 'Confirm you read the displayed text exactly, or edit it to match what you actually said.';
            }
        } catch (\Throwable $e) {
            $this->onboardingTranscript = $this->onboardingEditedTranscript = '';
            $this->guidedAttemptKey = '';
            $this->addError('onboardingAudioFile',$e instanceof \RuntimeException ? $e->getMessage() : 'Voice transcription failed.');
        } finally { $this->isProcessing = false; }
    }

    public function editGuidedTranscript(): void
    {
        if (!$this->guidedAttemptKey || !$this->onboardingTranscript) return;
        $this->editingGuidedTranscript = true;
    }

    public function retryGuidedSample(): void
    {
        $this->resetGuidedAttempt();
        $this->resetErrorBag();
    }

    public function finishGuidedSample(): void
    {
        $this->resetErrorBag();
        $this->loadProfile();
        if (!$this->hasAssistantAccess || !$this->guidedAttemptKey || !$this->onboardingAudioFile) {
            $this->addError('onboardingAudioFile','Transcribe a sample first.'); return;
        }
        if (!$this->saveOnboardingCorrection()) return;
        $retained = false;
        if ($this->voiceTrainingConsent) {
            if (!$this->saveVoiceDatasetSample('guided')) return;
            $retained = true;
        }
        $this->advanceGuidedSample();
        $this->onboardingStatus = $retained
            ? 'Sample recorded and audio saved for training.'
            : 'Reading result recorded. Audio not retained.';
    }

    public function skipGuidedSample(): void
    {
        $this->advanceGuidedSample();
        $this->onboardingStatus = 'Moved to another reading sample.';
    }

    private function advanceGuidedSample(): void
    {
        $samples = $this->currentTrainingSamples;
        $index = array_search($this->selectedTrainingText, $samples, true);
        $next = null;
        for ($offset=1; $offset<=count($samples); $offset++) {
            $candidate = $samples[(($index === false ? -1 : $index) + $offset) % count($samples)];
            if ($candidate !== $this->selectedTrainingText && !in_array($candidate, $this->verifiedTrainingTexts, true)) {
                $next = $candidate; break;
            }
        }
        $this->resetGuidedAttempt();
        if ($next !== null) $this->selectedTrainingText = $next;
        else {
            foreach (['sentences','phrases','paragraphs'] as $mode) {
                $this->trainingMode = $mode;
                foreach ($this->currentTrainingSamples as $sample) {
                    if (!in_array($sample, $this->verifiedTrainingTexts, true) && $sample !== $this->selectedTrainingText) {
                        $this->selectedTrainingText = $sample;
                        $this->persistTrainingUiState();
                        return;
                    }
                }
            }
            $this->setDefaultTrainingSample();
        }
        $this->persistTrainingUiState();
    }

    public function loadVoiceDataset(): void
    {
        try {
            $this->voiceDataset = app(\App\Services\PersonalVoiceService::class)->request((int)Auth::id(),'list');
        } catch (\Throwable $e) {
            $this->voiceDataset = [];
        }
    }

    public function saveVoiceDatasetSample(string $mode): bool
    {
        $this->voiceDatasetStatus = '';
        $this->loadProfile();
        if (!$this->hasAssistantAccess || !$this->voiceTrainingConsent) {
            $this->voiceDatasetStatus = 'Active assistant access and explicit training consent are required.';
            return false;
        }
        if (!in_array($mode,['guided','dictation'],true)) return false;
        $guided = $mode === 'guided';
        $file = $guided ? $this->onboardingAudioFile : $this->audioFile;
        $raw = $guided ? $this->onboardingTranscript : $this->transcript;
        $corrected = $guided ? $this->onboardingEditedTranscript : $this->editedTranscript;
        if (trim($raw)==='' || trim($corrected)==='') {
            $this->voiceDatasetStatus = 'Transcribe and review this recording first.';
            return false;
        }
        try {
            $service = app(\App\Services\PersonalVoiceService::class);
            $service->request((int)Auth::id(),'save',[
                'language'=>$service->language($this->preferredLanguage),
                'audio'=>$service->audio($file),
                'session_id'=>(string)Str::uuid(),
                'mode'=>$mode,'original_transcript'=>$raw,
                'corrected_transcript'=>$corrected,'consent'=>true,
                'cloud_training_consent'=>$this->cloudTrainingConsent,
            ]);
            $this->voiceDatasetStatus = 'Recording and approved transcript saved for future personalized training.';
            $this->loadVoiceDataset();
            return true;
        } catch (\Throwable $e) {
            $this->voiceDatasetStatus = $e instanceof \RuntimeException ? $e->getMessage() : 'Could not save training recording.';
            return false;
        }
    }

    public function deleteVoiceDatasetSample(string $id): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$id)) return;
        try {
            app(\App\Services\PersonalVoiceService::class)->request((int)Auth::id(),'delete',['id'=>$id]);
            $this->voiceDatasetStatus = 'Training recording removed.';
            $this->loadVoiceDataset();
        } catch (\Throwable $e) {
            $this->voiceDatasetStatus = 'Could not remove recording.';
        }
    }

    public function saveOnboardingCorrection(): bool
    {
        if (!$this->guidedAttemptKey || !$this->onboardingAudioFile) return false;
        $this->onboardingStatus = '';

        $sourceText = trim((string) $this->selectedTrainingText);
        $raw = trim((string) $this->onboardingTranscript);
        $corrected = trim((string) $this->onboardingEditedTranscript);

        if ($sourceText === '' || $raw === '' || $corrected === '') {
            $this->addError('onboardingAudioFile', 'Select sample, transcribe, then edit/correct before saving.');
            return false;
        }

        $user = Auth::user();
        $organization = $user?->primaryOrganization();
        $profile = PersonalAssistantProfile::where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$profile) {
            $this->addError('onboardingAudioFile', 'Profile not found. Please reload the page.');
            return false;
        }

        $settings = $profile->settings ?? [];
        $runs = $settings['onboarding_runs'] ?? [];
        foreach ($runs as $run) {
            if (($run['attempt_key'] ?? '') === $this->guidedAttemptKey) {
                $this->guidedAttemptRecorded = true;
                return true;
            }
        }
        $normalizedExpected = $this->normalizeComparisonText($sourceText);
        $normalizedCorrected = $this->normalizeComparisonText($corrected);
        $correctedScore = \App\Services\VoiceRecognitionAccuracy::compare($sourceText, $corrected);
        $isMatch = !empty($correctedScore) && $correctedScore['errors'] === 0;

        $rawScore = \App\Services\VoiceRecognitionAccuracy::compare($sourceText, $raw);
        $runs[] = [
            'attempt_key' => $this->guidedAttemptKey,
            'recognition_accuracy' => $rawScore,
            'mode' => $this->trainingMode,
            'sample_text' => $sourceText,
            'transcript' => $raw,
            'corrected' => $corrected,
            'matched' => $isMatch,
            'created_at' => now()->toISOString(),
        ];
        $runs = array_slice($runs, -200);

        $verified = $settings['verified_samples'] ?? [];
        if ($isMatch) {
            $verified[$sourceText] = true;
        }

        $corrections = $profile->correction_map ?? [];
        if ($raw !== $corrected && (\App\Services\VoiceRecognitionAccuracy::compare($corrected, $raw)['errors'] ?? 1) > 0) {
            $corrections[$raw] = $corrected;
            $profile->correction_map = $corrections;
            $this->correctionMapText = collect($corrections)
                ->map(fn ($target, $source) => trim((string) $source) . ' => ' . trim((string) $target))
                ->implode("\n");
        }

        $verifiedCount = count(array_filter($verified));
        $onboardingCompleted = $verifiedCount >= $this->minimumVerifiedSamples;

        $settings['onboarding_runs'] = $runs;
        $settings['verified_samples'] = $verified;
        $settings['verified_sample_count'] = $verifiedCount;
        $settings['onboarding_completed'] = $onboardingCompleted;
        $settings['training_mode'] = $this->trainingMode;
        $settings['training_category'] = $this->trainingCategory;
        $settings['selected_training_text'] = $this->selectedTrainingText;

        $profile->settings = $settings;
        $profile->save();

        $this->trainingRuns = array_slice($runs, -40);
        $this->recognitionSummary = \App\Services\VoiceRecognitionAccuracy::aggregate($runs);
        $this->verifiedTrainingTexts = array_keys(array_filter($verified));
        $this->guidedAttemptRecorded = true;
        $this->verifiedSampleCount = $verifiedCount;
        $this->onboardingCompleted = $onboardingCompleted;

        $this->onboardingStatus = $isMatch
            ? 'Training saved. This sample is now verified.'
            : 'Reading attempt saved; it differs from the selected text.';
        return true;
    }

    public function processCommand(AiAgentService $aiAgentService): void
    {
        $this->resetErrorBag();
        $this->actionStatus = '';
        $this->loadProfile();

        if (!$this->hasAssistantAccess) {
            $this->addError('inputText', $this->assistantPlanMessage ?: 'Your personal assistant access is currently inactive.');
            return;
        }


        $text = trim($this->editedTranscript !== '' ? $this->editedTranscript : $this->inputText);
        if ($text === '') {
            $this->addError('inputText', 'Type a command or transcribe voice first.');
            return;
        }

        $this->isProcessing = true;

        try {
            $user = Auth::user();
            $organization = $user?->primaryOrganization();

            $this->learnCorrectionFromCommandEdit($user->id, $organization?->id);

            $context = collect($this->history)->take(-6)->map(function ($item) {
                return ($item['role'] ?? 'user') . ': ' . ($item['text'] ?? '');
            })->values()->all();

            if (preg_match('/^(?:save (?:a )?note|add (?:a )?note|take (?:a )?note|note|remember)(?:\s*:\s*|\s+)(.+)$/isu', $text, $match)) {
                $result = ['intent'=>'notes','entities'=>['content'=>trim($match[1])]];
            } elseif (preg_match('/^(?:remind me|add (?:a )?reminder|create (?:a )?task|add (?:a )?task|send (?:an )?email|daily brief)\b/i', $text)) {
                $parsed = $aiAgentService->parseAssistantCommand($text, [
                    'language' => $this->preferredLanguage, 'context' => $context,
                ]);
                $result = is_array($parsed['result'] ?? null) ? $parsed['result'] : [];
            } else {
                $query = preg_replace('/^(?:find|search(?: for)?|show|read)(?: my)?(?: notes)?(?: about| on| for| tagged)?\s+/i', '', $text);
                $result = ['intent'=>'quick_search','entities'=>['query'=>trim($query)]];
            }
            $execution = $this->executeParsedCommand($result, $text);

            $reply = trim((string) ($execution['reply'] ?? ($result['reply'] ?? 'I understood your request.')));
            if ($reply === '') {
                $reply = 'I understood your request. Please confirm if you want me to proceed.';
            }

            $this->assistantReply = $reply;
            $this->actionStatus = (string) ($execution['status'] ?? '');
            $this->history[] = ['role' => 'user', 'text' => $text, 'at' => now()->toDateTimeString()];
            $this->history[] = ['role' => 'assistant', 'text' => $reply, 'at' => now()->toDateTimeString(), 'intent' => $result['intent'] ?? 'unknown'];
            $this->history = array_slice($this->history, -20);

            $this->audioReplyBase64 = '';
            $this->audioReplyMimeType = 'audio/wav';

            $this->inputText = $this->transcript = $this->editedTranscript = '';
            $this->persistLastUsed();
            $this->persistRecentHistory();
            $this->loadSavedItems();
        } catch (\Throwable $e) {
            $this->assistantReply = 'I could not process that command right now. Please try again.';
            $this->actionStatus = 'Error: ' . $e->getMessage();
        } finally {
            $this->isProcessing = false;
        }
    }

    private function executeParsedCommand(array $result, string $rawText): array
    {
        $intent = strtolower((string) ($result['intent'] ?? 'unknown'));
        $action = strtolower((string) ($result['action'] ?? ''));
        $entities = is_array($result['entities'] ?? null) ? $result['entities'] : [];
        $needsConfirmation = (bool) ($result['needs_confirmation'] ?? true);

        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $content = trim((string) ($entities['content'] ?? $entities['text'] ?? $rawText));
        $title = trim((string) ($entities['title'] ?? $entities['subject'] ?? Str::limit($content, 80, '')));
        $isShoppingList = str_contains(strtolower($rawText), 'shopping list') || str_contains(strtolower($rawText), 'grocery');
        $memoryKeywords = $this->extractMemoryKeywords($content . ' ' . $title);

        if (in_array($intent, ['notes', 'dictation'], true) || str_contains($action, 'note')) {
            $item = PersonalAssistantItem::create([
                'user_id' => $user->id,
                'organization_id' => $organization?->id,
                'type' => 'note',
                'title' => $title !== '' ? $title : ($isShoppingList ? 'Shopping list' : 'Quick note'),
                'content' => $content,
                'status' => 'saved',
                'meta' => [
                    'source' => 'voice_assistant',
                    'memory' => true,
                    'memory_type' => $isShoppingList ? 'shopping_list' : 'note',
                    'keywords' => $memoryKeywords,
                ],
            ]);
            $this->syncPersonalItemToVector($item);

            return [
                'handled' => true,
                'status' => 'Saved note #' . $item->id,
                'reply' => $isShoppingList
                    ? 'Saved your shopping list: ' . ($item->title ?: 'Shopping list') . '.'
                    : 'Saved your note: ' . ($item->title ?: 'Quick note') . '.',
            ];
        }

        if ($intent === 'reminder' || str_contains($action, 'remind')) {
            $dueAt = $this->parseReminderDate($entities);
            $item = PersonalAssistantItem::create([
                'user_id' => $user->id,
                'organization_id' => $organization?->id,
                'type' => 'reminder',
                'title' => $title !== '' ? $title : 'Reminder',
                'content' => $content,
                'due_at' => $dueAt,
                'status' => 'pending',
                'meta' => [
                    'source' => 'voice_assistant',
                    'memory' => true,
                    'memory_type' => 'reminder',
                    'keywords' => $memoryKeywords,
                ],
            ]);
            $this->syncPersonalItemToVector($item);

            $dueText = $dueAt ? $dueAt->format('M d, Y H:i:s') : 'without a specific time';

            return [
                'handled' => true,
                'status' => 'Saved reminder #' . $item->id,
                'reply' => 'Reminder created ' . $dueText . ': ' . ($item->title ?: 'Reminder') . '.',
            ];
        }

        if ($intent === 'task' || str_contains($action, 'task')) {
            $dueAt = $this->parseReminderDate($entities);
            $item = PersonalAssistantItem::create([
                'user_id' => $user->id,
                'organization_id' => $organization?->id,
                'type' => 'task',
                'title' => $title !== '' ? $title : 'Task',
                'content' => $content,
                'due_at' => $dueAt,
                'status' => 'pending',
                'meta' => [
                    'source' => 'voice_assistant',
                    'memory' => true,
                    'memory_type' => $isShoppingList ? 'shopping_list' : 'task',
                    'keywords' => $memoryKeywords,
                ],
            ]);
            $this->syncPersonalItemToVector($item);

            return [
                'handled' => true,
                'status' => 'Saved task #' . $item->id,
                'reply' => 'Task added: ' . ($item->title ?: 'Task') . '.',
            ];
        }

        if ($intent === 'daily_brief') {
            return [
                'handled' => true,
                'status' => 'Generated daily brief',
                'reply' => $this->buildDailyBrief($user->id, $organization?->id),
            ];
        }

        if ($intent === 'quick_search') {
            $query = trim((string) ($entities['query'] ?? $entities['term'] ?? $this->extractSearchQuery($rawText)));

            return [
                'handled' => true,
                'status' => 'Quick search completed',
                'reply' => $this->buildQuickSearchReply($user->id, $organization?->id, $query),
            ];
        }

        if ($intent === 'send_email' || str_contains($action, 'email')) {
            return $this->executeEmailAction($entities, $rawText, $needsConfirmation, $user->id, $organization?->id);
        }

        if (in_array($intent, ['send_email', 'calendar', 'appointment'], true)) {
            return [
                'handled' => true,
                'status' => 'Parsed action (integration pending)',
                'reply' => 'I parsed your ' . $intent . ' request. Live integration for this action is the next step, so I saved nothing yet. Please confirm details and I will prepare it for execution.',
            ];
        }

        return [
            'handled' => false,
            'status' => 'No local action executed',
        ];
    }

    private function executeEmailAction(array $entities, string $rawText, bool $needsConfirmation, int $userId, ?int $organizationId): array
    {
        $recipient = $this->extractEmailRecipient($entities);
        $subject = trim((string) ($entities['subject'] ?? $entities['title'] ?? 'Voice Assistant Draft'));
        $body = trim((string) ($entities['body'] ?? $entities['content'] ?? $rawText));

        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $draft = PersonalAssistantItem::create([
                'user_id' => $userId,
                'organization_id' => $organizationId,
                'type' => 'email_draft',
                'title' => $subject !== '' ? $subject : 'Email draft',
                'content' => $body,
                'status' => 'draft',
                'meta' => [
                    'recipient' => $recipient,
                    'source' => 'voice_assistant',
                    'missing' => 'recipient',
                ],
            ]);
            $this->syncPersonalItemToVector($draft);

            return [
                'handled' => true,
                'status' => 'Saved email draft #' . $draft->id,
                'reply' => 'I prepared an email draft, but I need a valid recipient email address before sending.',
            ];
        }

        if ($body === '') {
            $draft = PersonalAssistantItem::create([
                'user_id' => $userId,
                'organization_id' => $organizationId,
                'type' => 'email_draft',
                'title' => $subject !== '' ? $subject : 'Email draft',
                'content' => '',
                'status' => 'draft',
                'meta' => [
                    'recipient' => $recipient,
                    'source' => 'voice_assistant',
                    'missing' => 'body',
                ],
            ]);
            $this->syncPersonalItemToVector($draft);

            return [
                'handled' => true,
                'status' => 'Saved email draft #' . $draft->id,
                'reply' => 'I captured the recipient. Please provide the email message content to send.',
            ];
        }

        if ($needsConfirmation) {
            $draft = PersonalAssistantItem::create([
                'user_id' => $userId,
                'organization_id' => $organizationId,
                'type' => 'email_draft',
                'title' => $subject,
                'content' => $body,
                'status' => 'pending_confirmation',
                'meta' => [
                    'recipient' => $recipient,
                    'source' => 'voice_assistant',
                ],
            ]);
            $this->syncPersonalItemToVector($draft);

            return [
                'handled' => true,
                'status' => 'Email draft #' . $draft->id . ' pending confirmation',
                'reply' => 'I drafted the email to ' . $recipient . '. Please confirm if I should send it now.',
            ];
        }

        try {
            Mail::raw($body, function ($message) use ($recipient, $subject) {
                $message->to($recipient)
                    ->subject($subject !== '' ? $subject : 'Voice Assistant Message');
            });

            $sent = PersonalAssistantItem::create([
                'user_id' => $userId,
                'organization_id' => $organizationId,
                'type' => 'email',
                'title' => $subject,
                'content' => $body,
                'status' => 'sent',
                'meta' => [
                    'recipient' => $recipient,
                    'source' => 'voice_assistant',
                    'sent_at' => now()->toISOString(),
                ],
            ]);
            $this->syncPersonalItemToVector($sent);

            return [
                'handled' => true,
                'status' => 'Email sent #' . $sent->id,
                'reply' => 'Email sent to ' . $recipient . ' successfully.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Personal assistant email send failed', [
                'error_type' => get_class($e),
            ]);

            $failed = PersonalAssistantItem::create([
                'user_id' => $userId,
                'organization_id' => $organizationId,
                'type' => 'email_draft',
                'title' => $subject,
                'content' => $body,
                'status' => 'send_failed',
                'meta' => [
                    'recipient' => $recipient,
                    'source' => 'voice_assistant',
                    'error' => $e->getMessage(),
                ],
            ]);
            $this->syncPersonalItemToVector($failed);

            return [
                'handled' => true,
                'status' => 'Email send failed, draft #' . $failed->id . ' saved',
                'reply' => 'I could not send the email right now, but I saved it as a draft so you can retry.',
            ];
        }
    }

    private function extractEmailRecipient(array $entities): string
    {
        $candidate = $entities['to'] ?? $entities['recipient'] ?? $entities['email'] ?? '';

        if (is_array($candidate)) {
            $candidate = (string) ($candidate[0] ?? '');
        }

        return trim((string) $candidate);
    }

    private function parseReminderDate(array $entities): ?Carbon
    {
        $candidates = [
            $entities['due_at'] ?? null,
            $entities['reminder_at'] ?? null,
            $entities['datetime'] ?? null,
            $entities['date_time'] ?? null,
            $entities['date'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            try {
                return Carbon::parse($candidate);
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function buildDailyBrief(int $userId, ?int $organizationId): string
    {
        $todayStart = now()->startOfDay();
        $nextWeek = now()->copy()->addDays(7)->endOfDay();

        $reminders = PersonalAssistantItem::query()
            ->where('user_id', $userId)
            ->where('organization_id', $organizationId)
            ->where('type', 'reminder')
            ->where('status', 'pending')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$todayStart, $nextWeek])
            ->orderBy('due_at')
            ->limit(3)
            ->get();

        $tasks = PersonalAssistantItem::query()
            ->where('user_id', $userId)
            ->where('organization_id', $organizationId)
            ->where('type', 'task')
            ->where('status', 'pending')
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->limit(3)
            ->get();

        $parts = [];
        if ($reminders->isNotEmpty()) {
            $reminderLines = $reminders->map(function ($item) {
                return '- ' . ($item->title ?: 'Reminder') . ' at ' . $item->due_at?->format('M d, H:i');
            })->implode("\n");
            $parts[] = "Upcoming reminders:\n" . $reminderLines;
        }

        if ($tasks->isNotEmpty()) {
            $taskLines = $tasks->map(function ($item) {
                return '- ' . ($item->title ?: 'Task');
            })->implode("\n");
            $parts[] = "Pending tasks:\n" . $taskLines;
        }

        if (empty($parts)) {
            return 'You have no pending reminders or tasks for the coming week.';
        }

        return "Here is your brief:\n\n" . implode("\n\n", $parts);
    }

    private function buildQuickSearchReply(int $userId, ?int $organizationId, string $query): string
    {
        return app(\App\Services\PersonalMemorySearch::class)->reply($query, $userId, $organizationId);
    }

    private function extractSearchQuery(string $text): string
    {
        $clean = preg_replace('/^(find|search|look up|lookup)\s+/i', '', trim($text));
        return trim((string) $clean);
    }

    private function extractMemoryKeywords(string $text): array
    {
        $hashtags = [];
        preg_match_all('/#([\p{L}\p{N}_-]{2,40})/u', $text, $matches);
        if (!empty($matches[1])) {
            $hashtags = collect($matches[1])
                ->map(fn ($tag) => mb_strtolower(trim((string) $tag)))
                ->filter(fn ($tag) => $tag !== '')
                ->unique()
                ->values()
                ->all();
        }

        $words = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)) ?: [])
            ->map(fn ($word) => trim((string) $word))
            ->filter(fn ($word) => mb_strlen($word) >= 3)
            ->reject(fn ($word) => in_array($word, [
                'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your', 'you', 'are', 'was', 'were',
                'have', 'has', 'had', 'will', 'would', 'should', 'can', 'could', 'not', 'but', 'about',
                'into', 'onto', 'over', 'under', 'after', 'before', 'tomorrow', 'today', 'task', 'note',
                'reminder', 'list', 'shopping', 'grocery',
            ], true))
            ->unique()
            ->take(12)
            ->values()
            ->all();

        return array_values(array_unique(array_merge($hashtags, $words)));
    }

    public function editSavedItem(int $itemId): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $itemId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$item) {
            $this->actionStatus = 'Item not found.';
            return;
        }

        $this->editingItemId = $item->id;
        $this->editType = (string) $item->type;
        $this->editTitle = (string) ($item->title ?? '');
        $this->editContent = (string) ($item->content ?? '');
        $this->editStatus = (string) ($item->status ?: 'pending');
        $this->editDueAt = $item->due_at ? $item->due_at->format('Y-m-d\TH:i') : '';
        $this->editTags = collect((array) data_get($item->meta, 'keywords', []))
            ->filter(fn ($tag) => trim((string) $tag) !== '')
            ->implode(', ');
    }

    public function cancelEditSavedItem(): void
    {
        $this->editingItemId = null;
        $this->editType = 'note';
        $this->editTitle = '';
        $this->editContent = '';
        $this->editStatus = 'pending';
        $this->editDueAt = '';
        $this->editTags = '';
    }

    public function saveEditedItem(): void
    {
        if (!$this->editingItemId) {
            return;
        }

        $this->validate([
            'editType' => 'required|string|max:24',
            'editTitle' => 'nullable|string|max:255',
            'editContent' => 'nullable|string|max:10000',
            'editStatus' => 'required|string|max:24',
            'editDueAt' => 'nullable|date',
            'editTags' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $this->editingItemId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$item) {
            $this->actionStatus = 'Item not found for update.';
            $this->cancelEditSavedItem();
            return;
        }

        $tags = collect(preg_split('/[\r\n,]+/', (string) $this->editTags) ?: [])
            ->map(fn ($tag) => mb_strtolower(trim((string) $tag)))
            ->filter(fn ($tag) => $tag !== '')
            ->unique()
            ->values()
            ->all();

        $dueAt = null;
        if (trim((string) $this->editDueAt) !== '') {
            try {
                $dueAt = Carbon::parse($this->editDueAt);
            } catch (\Throwable $e) {
                $dueAt = null;
            }
        }

        $meta = is_array($item->meta) ? $item->meta : [];
        $meta['keywords'] = $tags;
        $meta['memory'] = true;
        $meta['updated_via'] = 'manual_editor';

        $item->update([
            'type' => trim((string) $this->editType) !== '' ? trim((string) $this->editType) : 'note',
            'title' => trim((string) $this->editTitle),
            'content' => trim((string) $this->editContent),
            'status' => trim((string) $this->editStatus) !== '' ? trim((string) $this->editStatus) : 'pending',
            'due_at' => $dueAt,
            'meta' => $meta,
        ]);
        $this->syncPersonalItemToVector($item->fresh());

        $this->actionStatus = 'Saved changes for item #' . $item->id;
        $this->cancelEditSavedItem();
        $this->loadSavedItems();
    }

    public function deleteSavedItem(int $itemId): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $item = PersonalAssistantItem::query()
            ->where('id', $itemId)
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$item) {
            $this->actionStatus = 'Item not found for deletion.';
            return;
        }

        $item->delete();
        $this->deletePersonalItemFromVector($itemId);
        $this->actionStatus = 'Deleted item #' . $itemId;
        if ((int) $this->editingItemId === (int) $itemId) {
            $this->cancelEditSavedItem();
        }
        $this->loadSavedItems();
    }







    public function getCurrentTrainingSamplesProperty(): array
    {
        if ($this->trainingCategory === 'general') {
            return \App\Services\GeneralVoiceSamples::forMode($this->trainingMode);
        }
        return $this->originalTrainingSamples();
    }

    private function originalTrainingSamples(): array
    {
        return \App\Services\VoiceSampleLibrary::samples('original',$this->trainingMode);
    }

    private function setDefaultTrainingSample(): void
    {
        $samples = $this->currentTrainingSamples;
        if (trim((string) $this->selectedTrainingText) === '' || !in_array($this->selectedTrainingText, $samples, true)) {
            $this->selectedTrainingText = collect($samples)->first(fn($sample) => !in_array($sample, $this->verifiedTrainingTexts, true)) ?? ($samples[0] ?? '');
        }
    }

    private function persistTrainingUiState(): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $profile = PersonalAssistantProfile::where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$profile) {
            return;
        }

        $settings = $profile->settings ?? [];
        $settings['training_mode'] = $this->trainingMode;
        $settings['training_category'] = $this->trainingCategory;
        $settings['selected_training_text'] = $this->selectedTrainingText;
        $profile->settings = $settings;
        $profile->save();
    }

    private function normalizeComparisonText(string $text): string
    {
        $normalized = mb_strtolower(trim($text));
        $normalized = preg_replace('/[^a-z0-9\s]/i', '', $normalized);
        $normalized = preg_replace('/\s+/', ' ', (string) $normalized);
        return trim((string) $normalized);
    }

    private function buildOnboardingPrompt(string $expectedText): string
    {
        $parts = [];

        $expectedText = trim($expectedText);
        if ($expectedText !== '') {
            $parts[] = 'Expected sample text: ' . $expectedText;
        }

        $vocabularyPrompt = $this->buildTranscriptionPrompt();
        if ($vocabularyPrompt !== '') {
            $parts[] = $vocabularyPrompt;
        }

        if (!empty($this->trainingRuns)) {
            $recentCorrections = collect($this->trainingRuns)
                ->reverse()
                ->take(5)
                ->map(function ($run) {
                    $from = trim((string) ($run['transcript'] ?? ''));
                    $to = trim((string) ($run['corrected'] ?? ''));
                    return ($from !== '' && $to !== '' && $from !== $to) ? ($from . ' => ' . $to) : null;
                })
                ->filter()
                ->values()
                ->all();

            if (!empty($recentCorrections)) {
                $parts[] = 'Recent corrections: ' . implode('; ', $recentCorrections);
            }
        }

        return implode(' | ', $parts);
    }

    private function buildTranscriptionPrompt(): string
    {
        $words = collect(preg_split('/[\r\n,]+/', (string) $this->customVocabularyText) ?: [])
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->take(30)
            ->values()
            ->all();

        if (empty($words)) {
            return '';
        }

        return 'Prefer these business terms when transcribing: ' . implode(', ', $words);
    }

    private function applyCorrections(string $text): string
    {
        $output = $text;
        $lines = preg_split('/\r\n|\r|\n/', (string) $this->correctionMapText) ?: [];

        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || !str_contains($line, '=>')) {
                continue;
            }

            [$source, $target] = array_map('trim', explode('=>', $line, 2));
            if ($source === '' || $target === '') {
                continue;
            }

            $output = str_ireplace($source, $target, $output);
        }

        return $output;
    }

    private function learnCorrectionFromCommandEdit(int $userId, ?int $organizationId): void
    {
        $raw = trim((string) $this->transcript);
        $edited = trim((string) $this->editedTranscript);

        if ($raw === '' || $edited === '' || $raw === $edited) {
            return;
        }

        if ($this->normalizeComparisonText($raw) === $this->normalizeComparisonText($edited)) {
            return;
        }

        $profile = PersonalAssistantProfile::where('user_id', $userId)
            ->where('organization_id', $organizationId)
            ->first();

        if (!$profile) {
            return;
        }

        $corrections = is_array($profile->correction_map) ? $profile->correction_map : [];
        $settings = is_array($profile->settings) ? $profile->settings : [];
        $history = is_array($settings['auto_correction_pairs'] ?? null) ? $settings['auto_correction_pairs'] : [];

        $corrections[$raw] = $edited;
        $history[] = [
            'from' => $raw,
            'to' => $edited,
            'at' => now()->toISOString(),
            'source' => 'command_console',
        ];

        if (count($corrections) > 300) {
            $corrections = array_slice($corrections, -300, null, true);
        }

        $settings['auto_correction_pairs'] = array_slice($history, -300);

        $profile->correction_map = $corrections;
        $profile->settings = $settings;
        $profile->save();

        $this->correctionMapText = collect($corrections)
            ->map(fn ($target, $source) => trim((string) $source) . ' => ' . trim((string) $target))
            ->implode("\n");
    }

    private function persistLastUsed(): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        PersonalAssistantProfile::where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->update(['last_used_at' => now()]);
    }

    private function persistRecentHistory(): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $profile = PersonalAssistantProfile::where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->first();

        if (!$profile) {
            return;
        }

        $settings = $profile->settings ?? [];
        $settings['recent_history'] = array_slice($this->history, -20);
        $profile->settings = $settings;
        $profile->save();
    }

    private function initializePlanStatus(PersonalAssistantProfile $profile): void
    {
        $settings = $profile->settings ?? [];
        $configuredTrialDays = (int) AdminSetting::get('assistant_trial_days', 14);
        $configuredMonthlyPrice = (string) AdminSetting::get('assistant_monthly_price_usd', '12');
        $this->assistantMonthlyPrice = $configuredMonthlyPrice;
        $changed = false;

        if (empty($settings['assistant_plan_status'])) {
            $settings['assistant_plan_status'] = 'trial';
            $changed = true;
        }

        if (empty($settings['assistant_trial_started_at'])) {
            $settings['assistant_trial_started_at'] = now()->toISOString();
            $changed = true;
        }

        if (empty($settings['assistant_trial_ends_at'])) {
            $settings['assistant_trial_ends_at'] = now()->addDays($configuredTrialDays)->toISOString();
            $changed = true;
        }

        if ($changed) {
            $profile->settings = $settings;
            $profile->save();
        }

        $this->assistantPlanStatus = (string) ($settings['assistant_plan_status'] ?? 'trial');
        $trialEnds = $settings['assistant_trial_ends_at'] ?? null;
        $trialEndAt = $trialEnds ? Carbon::parse($trialEnds) : null;

        $this->assistantTrialEndsAt = $trialEndAt ? $trialEndAt->toDateTimeString() : null;
        $this->assistantTrialDaysLeft = $trialEndAt ? max(0, now()->diffInDays($trialEndAt, false)) : 0;

        if ($this->assistantPlanStatus === 'active') {
            $this->hasAssistantAccess = true;
            $this->assistantPlanMessage = 'Personal Assistant subscription is active at $' . $this->assistantMonthlyPrice . '/month.';
            return;
        }

        if ($this->assistantPlanStatus === 'trial') {
            $trialActive = $trialEndAt && now()->lte($trialEndAt);
            $this->hasAssistantAccess = (bool) $trialActive;
            $this->assistantPlanMessage = $trialActive
                ? 'Free trial active. Days left: ' . $this->assistantTrialDaysLeft . '. Monthly price after trial: $' . $this->assistantMonthlyPrice . '/month.'
                : 'Free trial expired. Please activate monthly subscription ($' . $this->assistantMonthlyPrice . '/month) to continue using Personal Assistant.';
            return;
        }

        $this->hasAssistantAccess = false;
        $this->assistantPlanMessage = 'Personal Assistant is currently unavailable for your plan.';
    }

    private function loadSavedItems(): void
    {
        $user = Auth::user();
        $organization = $user?->primaryOrganization();

        $this->savedItems = PersonalAssistantItem::query()
            ->where('user_id', $user->id)
            ->where('organization_id', $organization?->id)
            ->latest()
            ->get()
            ->map(function (PersonalAssistantItem $item) {
                return [
                    'id' => $item->id,
                    'type' => $item->type,
                    'title' => $item->title,
                    'content' => $item->content,
                    'status' => $item->status,
                    'due_at' => $item->due_at?->toDateTimeString(),
                    'due_at_local' => $item->due_at?->format('Y-m-d\TH:i'),
                    'created_at' => $item->created_at?->toDateTimeString(),
                    'tags' => collect((array) data_get($item->meta, 'keywords', []))
                        ->filter(fn ($tag) => trim((string) $tag) !== '')
                        ->implode(', '),
                ];
            })
            ->values()
            ->all();
    }

    private function syncPersonalItemToVector(PersonalAssistantItem $item): void
    {
        app(\App\Services\PrivatePersonalVector::class)->sync($item);
    }

    private function deletePersonalItemFromVector(int $itemId): void
    {
        if (Auth::id()) app(\App\Services\PrivatePersonalVector::class)->delete((int)Auth::id(),$itemId);
    }

    public function render()
    {
        return view('livewire.customer.personal-assistant')->layout('layouts.customer', [
            'title' => 'Personal Assistant',
        ]);
    }
}
