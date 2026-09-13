<?php

namespace App\Services\Widget\Behaviors;

use App\Models\Organization;
use App\Models\OrganizationFaq;
use App\Services\Widget\OrganizationWidgetBehavior;

class VedicInternationalSchoolWidgetBehavior implements OrganizationWidgetBehavior
{
    private const ORGANIZATION_SLUG = 'vedic-international-school';

    private const CAREERS_MATCH_SOURCE = 'organization_behavior:vedic-international-school:careers';

    public function supports(Organization $organization): bool
    {
        return strtolower(trim((string) $organization->slug)) === self::ORGANIZATION_SLUG;
    }

    public function preferredFaqMatch(Organization $organization, string $message): ?array
    {
        if (! $this->isCareersIntent($message)) {
            return null;
        }

        $faqs = OrganizationFaq::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->get(['id', 'question', 'answer', 'follow_up', 'keywords', 'category', 'updated_at']);

        $best = null;
        foreach ($faqs as $faq) {
            $question = $this->normalize((string) $faq->question);
            $keywords = $this->normalize((string) ($faq->keywords ?? ''));
            $category = $this->normalize((string) ($faq->category ?? ''));
            $candidate = trim("{$question} {$keywords} {$category}");

            if (! $this->isCareersFaq($candidate, $category)) {
                continue;
            }

            $answer = trim((string) $faq->answer);
            if ($answer === '') {
                continue;
            }

            $score = 3.0;
            $score += str_contains($category, 'career') ? 1.5 : 0.0;
            $score += (bool) preg_match('/\b(job|jobs|vacancy|vacancies|recruitment|resume|cv|hr)\b/u', $question) ? 1.2 : 0.0;
            $score += (bool) preg_match('/\b(teacher|teachers|staff|faculty)\b/u', $candidate) ? 0.8 : 0.0;

            if ($best !== null
                && ($score < $best['score']
                    || ($score === $best['score'] && (string) $faq->updated_at <= $best['updated_at']))) {
                continue;
            }

            $best = [
                'score' => $score,
                'updated_at' => (string) $faq->updated_at,
                'response' => $answer,
                'payload' => [
                    'item_id' => 'faq_'.$faq->id,
                    'data_type' => 'faq',
                    'type' => 'faq',
                    'title' => $faq->question,
                    'content' => $answer,
                    'follow_up' => $faq->follow_up,
                    'category' => $faq->category,
                    'keywords' => $faq->keywords,
                ],
                'match_debug' => [
                    'organization_behavior' => self::ORGANIZATION_SLUG,
                    'careers_intent' => true,
                ],
            ];
        }

        if ($best === null) {
            return null;
        }

        unset($best['updated_at']);
        $best['match_source'] = self::CAREERS_MATCH_SOURCE;

        return $best;
    }

    public function isRelatedFollowUp(
        string $message,
        ?string $lastUserMessage,
        ?string $lastAssistantMessage,
        array $previousContextPayloads,
        ?array $pendingFollowUpState
    ): bool {
        return false;
    }

    public function enrichFollowUpSearchQuery(
        string $message,
        ?string $lastUserMessage,
        ?string $lastAssistantMessage,
        bool $isAffirmativeFollowUp
    ): ?string {
        return null;
    }

    public function shouldSkipFaqPolish(?array $match): bool
    {
        return is_array($match) && (($match['match_source'] ?? '') === self::CAREERS_MATCH_SOURCE);
    }

    public function shouldPreserveFaqContacts(?array $match): bool
    {
        return $this->shouldSkipFaqPolish($match);
    }

    public function shouldSuppressPromotionResponse(string $message): bool
    {
        return false;
    }

    public function answerFamilyLabels(string $text): array
    {
        return [];
    }

    public function catalogBudgetResponse(
        Organization $organization,
        string $message,
        string $searchQuery,
        array $orderedResults = []
    ): ?string {
        return null;
    }

    public function isCareersIntent(string $message): bool
    {
        $query = $this->normalize($message);
        if ($query === '') {
            return false;
        }

        if (preg_match('/\bcarrier\b/u', $query)
            && preg_match('/\b(track|tracking|shipment|shipping|courier|parcel|delivery|network|mobile|telecom)\b/u', $query)) {
            return false;
        }

        if (preg_match('/\b(career|careers|carrier|carriers|carees|carrer|carrers|carier|cariar|job|jobs|vacancy|vacancies|recruitment|hiring|employment|resume|cv|biodata|naukri|chakri)\b/u', $query)) {
            return true;
        }

        return (bool) preg_match(
            '/\b(teacher|teachers|staff|faculty|lecturer|principal)\b.*\b(apply|application|join|joining|post|posts|khali|opening|openings)\b|\b(apply|application|join|joining|post|posts|khali|opening|openings)\b.*\b(teacher|teachers|staff|faculty|lecturer|principal)\b/u',
            $query
        );
    }

    private function isCareersFaq(string $candidate, string $category): bool
    {
        return str_contains($category, 'career')
            || (bool) preg_match('/\b(job|jobs|vacancy|vacancies|recruitment|hiring|employment|resume|cv|biodata|hr)\b/u', $candidate);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(strip_tags($value));
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $value) ?? $value;

        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}
