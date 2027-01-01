<?php

namespace App\Services\Widget;

use App\Models\ChatConversation;
use App\Models\Organization;
use App\Services\Widget\Behaviors\IndianArtZoneWidgetBehavior;
use App\Services\Widget\Behaviors\VedicInternationalSchoolWidgetBehavior;

class OrganizationWidgetBehaviorRegistry
{
    private const PLATFORM_ORGANIZATION_SLUG = 'ai-chat-support';

    /** @var array<int, OrganizationWidgetBehavior> */
    private array $behaviors;

    public function __construct(
        IndianArtZoneWidgetBehavior $indianArtZoneBehavior,
        ?VedicInternationalSchoolWidgetBehavior $vedicInternationalSchoolBehavior = null
    ) {
        $this->behaviors = [
            $indianArtZoneBehavior,
            $vedicInternationalSchoolBehavior ?? new VedicInternationalSchoolWidgetBehavior,
        ];
    }

    public function routeIncomingOrganization(
        Organization $requestedOrganization,
        string $message,
        string $sessionId,
        ?string $sourceOrganizationSlug = null
    ): ?Organization {
        if (strtolower(trim((string) $requestedOrganization->slug)) !== self::PLATFORM_ORGANIZATION_SLUG) {
            return null;
        }

        $sourceSlug = strtolower(trim((string) $sourceOrganizationSlug));
        if ($sourceSlug === '' || $sourceSlug === self::PLATFORM_ORGANIZATION_SLUG) {
            return null;
        }

        $sourceOrganization = Organization::query()
            ->where('slug', $sourceSlug)
            ->where('is_active', true)
            ->first();

        if (! $sourceOrganization || $sourceOrganization->id === $requestedOrganization->id) {
            return null;
        }

        if (trim($sessionId) !== '' && ChatConversation::query()
            ->where('organization_id', $sourceOrganization->id)
            ->where('conversation_id', $sessionId)
            ->exists()) {
            return $sourceOrganization;
        }

        return $this->shouldRouteAttributedMessageToSource($message)
            ? $sourceOrganization
            : null;
    }

    public function platformBillingInstruction(Organization $organization, string $message, array $userInfo): string
    {
        return app(PlatformBillingContext::class)->instruction($organization, $message, $userInfo);
    }

    public function predefinedResponse(Organization $organization, string $message, array $history): ?string
    {
        if (strtolower(trim((string) $organization->slug)) !== 'kissaquatics') {
            return null;
        }

        return (new \App\Services\Widget\Behaviors\KissAquaticsLoginRecovery)->response($message, $history, (bool) config('services.kiss_guest_email_recovery_enabled', false));
    }

    public function supportsCompactConversationContext(Organization $organization): bool
    {
        return strtolower(trim((string) $organization->slug)) === 'kissaquatics';
    }

    public function conversationContextPolicy(Organization $organization, string $message, array $history, array $visitor): array
    {
        if (!$this->supportsCompactConversationContext($organization)) {
            return ['compact'=>false, 'mode'=>'default', 'text'=>''];
        }

        $compact = ($organization->settings['conversation_v2_compact_context'] ?? false) === true;
        return (new \App\Services\Widget\Behaviors\KissAquaticsContextPolicy)
            ->instructions($message, $history, $visitor, $compact) + ['compact'=>$compact];
    }

    public function supportsAnonymousLoginHelp(Organization $organization): bool
    {
        return (bool) config('services.kiss_guest_email_recovery_enabled',false) &&
            strtolower(trim((string) $organization->slug)) === 'kissaquatics';
    }

    /** Contact-policy exception for recovery-only guest entry points. */
    public function allowsAnonymousLoginHelp(Organization $organization, string $pageUrl, bool $guestFlutter = false): bool
    {
        if (!$this->supportsAnonymousLoginHelp($organization)) return false;
        $parts=parse_url($pageUrl);
        if ($parts===false || ($parts['scheme']??'')!=='https') return false;
        $host=strtolower($parts['host']??'');
        $path=rtrim($parts['path']??'','/');
        if (in_array($host,['kissaquatics.com','www.kissaquatics.com'],true)) {
            return in_array($path,['/login','/forgot-password','/login-assistance','/login-assistance/email'],true);
        }
        return $guestFlutter && $host==='ai-chat.support' && $path==='/flutter-chat.html';
    }

    public function preferredFaqMatch(Organization $organization, string $message): ?array
    {
        return $this->behaviorFor($organization)?->preferredFaqMatch($organization, $message);
    }

    public function isRelatedFollowUp(
        Organization $organization,
        string $message,
        ?string $lastUserMessage,
        ?string $lastAssistantMessage,
        array $previousContextPayloads,
        ?array $pendingFollowUpState
    ): bool {
        return $this->behaviorFor($organization)?->isRelatedFollowUp(
            $message,
            $lastUserMessage,
            $lastAssistantMessage,
            $previousContextPayloads,
            $pendingFollowUpState
        ) ?? false;
    }

    public function enrichFollowUpSearchQuery(
        Organization $organization,
        string $message,
        ?string $lastUserMessage,
        ?string $lastAssistantMessage,
        bool $isAffirmativeFollowUp
    ): ?string {
        return $this->behaviorFor($organization)?->enrichFollowUpSearchQuery(
            $message,
            $lastUserMessage,
            $lastAssistantMessage,
            $isAffirmativeFollowUp
        );
    }

    public function shouldSkipFaqPolish(Organization $organization, ?array $match): bool
    {
        return $this->behaviorFor($organization)?->shouldSkipFaqPolish($match) ?? false;
    }

    public function shouldPreserveFaqContacts(Organization $organization, ?array $match): bool
    {
        return $this->behaviorFor($organization)?->shouldPreserveFaqContacts($match) ?? false;
    }

    public function shouldSuppressPromotionResponse(Organization $organization, string $message): bool
    {
        return $this->behaviorFor($organization)?->shouldSuppressPromotionResponse($message) ?? false;
    }

    public function answerFamilyLabels(Organization $organization, string $text): array
    {
        return $this->behaviorFor($organization)?->answerFamilyLabels($text) ?? [];
    }

    public function catalogBudgetResponse(
        Organization $organization,
        string $message,
        string $searchQuery,
        array $orderedResults = []
    ): ?string {
        return $this->behaviorFor($organization)?->catalogBudgetResponse(
            $organization,
            $message,
            $searchQuery,
            $orderedResults
        );
    }

    private function behaviorFor(Organization $organization): ?OrganizationWidgetBehavior
    {
        foreach ($this->behaviors as $behavior) {
            if ($behavior->supports($organization)) {
                return $behavior;
            }
        }

        return null;
    }

    private function shouldRouteAttributedMessageToSource(string $message): bool
    {
        $query = mb_strtolower(trim(strip_tags($message)));
        $query = trim((string) preg_replace('/\s+/', ' ', $query));
        if ($query === '') {
            return false;
        }

        if (preg_match('/^(?:hi+|hello+|hey+|good\s+(?:morning|afternoon|evening)|thanks?|thank\s+you|bye|goodbye)[!.\s]*$/u', $query)) {
            return false;
        }

        return ! (bool) preg_match(
            '/\b(ai\s+chat\s+support|chatbot|chat\s+bot|chat\s+widget|customer\s+panel|admin\s+panel|api\s+integration|install(?:ing|ation)?\s+(?:the\s+)?widget|widget\s+(?:setup|installation|integration)|subscription|token\s+credits?|usage\s+credits?|pricing\s+plans?)\b/u',
            $query
        );
    }
}
