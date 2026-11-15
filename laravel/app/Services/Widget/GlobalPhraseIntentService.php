<?php

namespace App\Services\Widget;

class GlobalPhraseIntentService
{
    // Shared aliases are intent labels only; tenant data stays in tenant collections.
    private const GREETINGS = [
        'hi', 'hii', 'hiii', 'hiiii', 'hy', 'hello', 'helo',
        'helloo', 'hellooo', 'hlo', 'halo', 'hey', 'heyy', 'heyyy', 'heyyyy', 'hye', 'hyy',
        'namaste', 'namaskar',
    ];
    private const SUFFIXES = ['sir', 'madam', 'mam', 'maam', 'team', 'everyone', 'there'];
    private const DAYPARTS = ['morning', 'afternoon', 'evening'];

    public function normalize(string $message): string
    {
        $s = mb_strtolower(trim(strip_tags($message)));
        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s) ?? $s;
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    public function greeting(string $message): bool
    {
        $s = $this->normalize($message);
        if ($s === '' || mb_strlen($s) > 42) return false;
        if (in_array($s, ['hi hello', 'hello namaste', 'hi how are you',
            'hello sir madam', 'hello sir mam', 'good morning sir madam'], true)) return true;
        $words = explode(' ', $s);
        if (in_array($words[0], self::GREETINGS, true)) {
            array_shift($words);
            if (!$words || (count($words) === 1 && in_array($words[0], self::SUFFIXES, true))) return true;
            if ($words && $words[0] === 'good') {
                array_shift($words);
                if ($words && in_array(array_shift($words), self::DAYPARTS, true)
                    && (!$words || (count($words) === 1 && in_array($words[0], self::SUFFIXES, true)))) return true;
            }
        }
        if ($words[0] === 'good' && count($words) >= 2 && in_array($words[1], self::DAYPARTS, true)) {
            return count($words) === 2 || (count($words) === 3 && in_array($words[2], self::SUFFIXES, true));
        }
        return false;
    }

    /**
     * Optional shared Qdrant hint only if the existing classifier was unable
     * to classify. A vector label is never an answer or an action by itself.
     */
    public function vectorIntentHint(string $message, ?array $existing, \App\Services\AiAgentService $ai): ?array
    {
        $intent = strtolower((string) ($existing['intent'] ?? 'unknown'));
        if (!in_array($intent, ['', 'unknown'], true) || $this->greeting($message)) return null;
        $q = $this->normalize($message);
        $words = preg_split('/\s+/u', $q) ?: [];
        if (count($words) < 3 || count($words) > 12 || mb_strlen($q) > 130) return null;
        // Evidence from the ORIGINAL query must corroborate any vector hint.
        $guards = [
            'pricing' => '/\b(prices?|pricing|rates?|costs?|fees?|charges?)\b/u',
            'job_query' => '/\b(jobs?|careers?|hiring|vacanc\w*|vaccanc\w*|recruit\w*|employment)\b/u',
            'contact_request' => '/\b(contact|phone|email|address|reach|contact number)\b/u',
            'booking' => '/\b(appointments?|reserv\w*|schedul\w*|book(?:ing)?)\b/u',
        ];
        if (!array_filter($guards, static fn ($re) => preg_match($re, $q))) return null;
        // Product/order requests must retain their own organization's commerce routes.
        if (preg_match('/\b(?:product|item|sku|model|order|stock|inventory|painting|equipment)\b/u', $q)) return null;
        try {
            $results = $ai->enhancedSearch('platform-global-intents', $q, 3, ['skip_expansion' => true]);
            $ranked = $results['results'] ?? [];
            if (!is_array($ranked) || count($ranked) < 2) return null;
            $top = $ranked[0];
            $label = strtolower((string) ($top['payload']['title'] ?? ''));
            $score = (float) ($top['semantic_score'] ?? 0);
            $runnerUp = (float) ($ranked[1]['semantic_score'] ?? 0);
            if (!isset($guards[$label]) || !preg_match($guards[$label], $q)
                || $score < 0.56 || $score - $runnerUp < 0.10) return null;
            return [
                'intent' => $label === 'contact_request' ? 'contact' : $label,
                'confidence' => min(0.72, $score), 'is_follow_up' => false,
                'rewritten_query' => $message, 'entities' => [],
                'search_targets' => ['faq', 'website', 'organization_data'],
                'method' => 'global_qdrant_corroborated',
            ];
        } catch (\Throwable $error) {
            return null; // No global index or embedding outage may break local retrieval.
        }
    }
}
