<?php
namespace App\Services\StructuredData;

use App\Models\Organization;
use App\Models\PricingPlan;
use App\Services\LocationService;

class PricingCatalogProvider implements StructuredDataProvider
{
    public function supports(Organization $organization): bool
    {
        return in_array($organization->slug, ['ai-chat-support', 'platform'], true)
            || data_get($organization->settings, 'structured_pricing_provider') === 'platform_catalog';
    }

    public function respondsTo(string $query): bool
    {
        return (bool) preg_match('/\b(pric(?:e|es|ing)|cost|fees?|plans?|subscriptions?|prepaid|credits?|tokens?|packages?|affordable|cheapest|budget|free trial)\b/iu', $query);
    }

    /**
     * Resolve an explicitly named plan from the live catalog, including a plan
     * supplied as the answer to a prior promotion question. Never infer discounts.
     */
    public function answerNamedPlan(Organization $organization, string $message, string $previousUser = ''): ?string
    {
        if (!$this->supports($organization)) return null;
        $normalized = mb_strtolower(trim($message));
        if (!preg_match('/\b(plan|subscribe|subscription|buy|purchase|signup|sign up|pricing|price|cost)\b/i', $message)
            && !preg_match('/\b(promo|coupon|discount|offer)\b/i', $previousUser)) return null;

        $plans = PricingPlan::active()->where('plan_type', 'subscription')->orderBy('sort_order')->get();
        $matches = $plans->filter(function ($plan) use ($normalized) {
            $name = trim(mb_strtolower((string) $plan->name));
            $slug = trim(mb_strtolower((string) ($plan->metadata['original_slug'] ?? $plan->slug ?? '')));
            $candidates = array_filter([$name, str_replace('-', ' ', $slug)]);
            foreach ($candidates as $candidate) {
                if (mb_strlen($candidate) < 3) continue;
                if (preg_match('/(?<![\pL\pN])'.preg_quote($candidate, '/').'(?![\pL\pN])/iu', $normalized)) return true;
            }
            return false;
        });
        if ($matches->isEmpty()) return null;
        $selectedName = (string) $matches->first()->name;
        $location = app(LocationService::class);
        $currency = $location->getUserCurrency();
        $lines = ['The '. $selectedName .' subscription plan is available with these current options:'];
        foreach ($matches as $plan) {
            $amount = $currency === 'INR' ? $location->convertToINR((float)$plan->price) : (float)$plan->price;
            $price = $location->formatPrice($amount, $currency);
            $lines[] = '- '.ucfirst((string)$plan->billing_period).': '.$price.'; '.number_format((int)$plan->token_cap).' tokens/month.';
        }
        if (preg_match('/\b(promo|coupon|discount|offer)\b/i', $previousUser.' '.$message)) {
            $lines[] = 'I cannot confirm an active promotional code for this plan from the pricing catalog. Please contact support@ai-chat.support to check for an applicable offer.';
        }
        $lines[] = 'You can review and select the plan at https://ai-chat.support/#pricing.';
        return implode("\n", $lines);
    }

    public function answer(Organization $organization, string $query): ?string
    {
        if (!$this->supports($organization) || !$this->respondsTo($query)) return null;
        $plans = PricingPlan::active()->whereIn('plan_type', ['subscription', 'credit'])->get();
        $free = PricingPlan::active()->where('slug', 'free-one-time')->first();
        if ($plans->isEmpty() && !$free) return null;
        $location = app(LocationService::class);
        $inr = $location->getUserCurrency() === 'INR';
        $format = static fn(float $value) => ($inr ? '₹' : '$').number_format($value, 0);
        $lines = ['Current AI Chat Support pricing options:'];
        if ($free) {
            $lines[] = '- Free: no payment, '.number_format((int)$free->token_cap).' tokens one-time, valid '.(int)$free->credit_validity_months.' month.';
        }
        $lines[] = 'Monthly subscriptions (allowance renews each month):';
        foreach ($plans->where('plan_type','subscription')->where('billing_period','monthly')->sortBy('price') as $plan) {
            $amount = $inr ? $location->convertToINR((float)$plan->price) : (float)$plan->price;
            $lines[] = '- '.$plan->name.': '.$format($amount).'/month; '.number_format((int)$plan->token_cap).' tokens/month.';
        }
        $lines[] = 'One-time prepaid credit packages:';
        foreach ($plans->where('plan_type','credit')->sortBy('price') as $plan) {
            $amount = $inr ? $plan->getPriceForCurrency('INR') : (float)$plan->price;
            if ($amount === null) continue;
            $lines[] = '- '.$plan->name.': '.$format((float)$amount).' once; '.number_format((int)$plan->credits).' tokens; valid '.(int)$plan->credit_validity_months.' months.';
        }
        $lines[] = 'Difference: subscriptions bill regularly with a recurring monthly token allowance; prepaid credits are bought once and used over their validity period.';
        $lines[] = 'Recommendation: try Free first; choose prepaid credits for irregular usage or monthly Basic for regular business traffic. Actual usage depends on message length.';
        $lines[] = 'Subscriptions: https://ai-chat.support/#pricing';
        $lines[] = 'Prepaid credits: https://ai-chat.support/credits-and-services';
        return implode("\n", $lines);
    }
}
