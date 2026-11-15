<?php

namespace App\Services\Widget;

/** Shared routing invariants, independent of the tenant and AI provider. */
class WidgetQueryRouting
{
    public function requestsHuman(string $message): bool
    {
        $message = trim(preg_replace('/\s+/u', ' ', $message) ?? $message);
        // A negated request or a question about escalation is not a handoff command.
        if (preg_match('/\b(?:do not|don\x{2019}t|don\x{0027}t|never|no need to)\s+(?:escalate|transfer|connect|contact|call)|\b(?:don\x{0027}t|do not)\s+(?:want|need)\s+(?:a\s+)?(?:human|agent)/iu', $message)) {
            return false;
        }

        // A short, misspelled escalation command should not fall into product search.
        // Restrict fuzzy matching to standalone commands (not product descriptions).
        if (preg_match('/^(?:please\s+)?([a-z]{5,12})(?:\s+please)?[.!?]*$/i', $message, $shortCommand)
            && levenshtein(strtolower($shortCommand[1]), 'escalate') <= 2) {
            return true;
        }

        foreach ([
            '/^(?:please\s+)?(?:escalate|handoff|hand\s+off|human|live\s+agent|agent|representative)(?:\s+(?:please|now|asap|this|this\s+(?:chat|issue|conversation)|my\s+(?:issue|case)))?[.!?]*$/iu',
            '/\b(?:please\s+escalate|(?:can|could|would)\s+you\s+(?:please\s+)?escalate|escalate\s+(?:this|my)\s+(?:issue|case|chat|conversation))\b/iu',
            '/\b(?:speak|talk|chat|connect|transfer|escalate|reach|get)\s+(?:me\s+)?(?:(?:to|with)\s+)?(?:(?:a|an|the)\s+)?(?:human|agent|person|representative|staff|support staff|live agent|real person|manager)\b/iu',
            '/\b(?:want|need|prefer|request|require|like)\s+(?:a\s+)?(?:human|agent|person|live agent|real person)\b/iu',
            '/\b(?:human|agent|person|representative)\s+(?:please|now|asap|immediately|urgently)\b/iu',
            '/\bnot\s+(?:talking|speaking|chatting)\s+(?:to\s+)?(?:a\s+)?(?:bot|ai|robot|machine|computer)\b/iu',
            '/\b(?:stop|quit)\s+(?:bot|ai|robot|automated)\b/iu',
        ] as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }

    public function handoffAnalysis(string $query): array
    {
        return [
            'intent' => 'human_handoff', 'confidence' => 1.0, 'method' => 'deterministic_handoff',
            'is_follow_up' => false, 'rewritten_query' => $query, 'entities' => [],
            'search_targets' => ['none'],
            'route' => ['primary_route' => 'human_handoff', 'signals' => [], 'requires_product_resolution' => false, 'policy_only' => false],
        ];
    }

    public function allowsShopifyTarget(?array $analysis, string $target, array $fallbackRoute = [], string $query = ''): bool
    {
        if ($this->requestsHuman($query)) {
            return false;
        }
        $intent = strtolower((string) ($analysis['intent'] ?? 'unknown'));
        if (in_array($intent, ['human_handoff', 'contact', 'callback_request', 'job_query', 'booking'], true)) {
            return false;
        }
        if (is_array($analysis) && array_key_exists('search_targets', $analysis)) {
            $targets = is_array($analysis['search_targets']) ? $analysis['search_targets'] : [];
            return $intent !== 'unknown' && !in_array('none', $targets, true)
                && in_array($target, $targets, true);
        }

        // Classifier outages must not turn arbitrary text into a catalog query.
        // A synthetic product_candidate alone is not evidence of shopping intent.
        if ($target === 'shopify_orders') {
            return $intent === 'order_status'
                || (bool) preg_match('/\b(?:track(?:ing)?\s+(?:my\s+)?order|order\s+(?:status|number|history)|where\s+is\s+my\s+order)\b|#\d{3,}/iu', $query);
        }
        if ($fallbackRoute['policy_only'] ?? false) {
            return false;
        }
        return in_array($intent, ['product_search', 'pricing'], true)
            || (bool) preg_match('/\b(?:buy|purchase|products|catalog|sku)\b/iu', $query)
            || ((bool) ($fallbackRoute['requires_product_resolution'] ?? false)
                && !empty(array_intersect($fallbackRoute['signals'] ?? [], ['availability_checks', 'pricing_requests'])));
    }
}
