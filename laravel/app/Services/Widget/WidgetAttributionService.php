<?php

namespace App\Services\Widget;

use App\Models\Organization;
use Illuminate\Http\Request;

class WidgetAttributionService
{
    private const SOURCE_PARAMETER = 'widget_source';

    private const EXPIRES_PARAMETER = 'widget_source_expires';

    private const SIGNATURE_PARAMETER = 'widget_source_signature';

    public function attributionUrl(Organization $organization): string
    {
        $slug = strtolower(trim((string) $organization->slug));
        $expires = now()->addDays(7)->getTimestamp();
        $signature = $this->signature($slug, $expires);
        if ($signature === null) {
            return url('/');
        }

        return url('/?'.http_build_query([
            self::SOURCE_PARAMETER => $slug,
            self::EXPIRES_PARAMETER => $expires,
            self::SIGNATURE_PARAMETER => $signature,
        ]));
    }

    public function verifiedSourceSlug(Request $request): ?string
    {
        $urls = array_filter([
            (string) $request->input('page_url', ''),
            (string) $request->input('referrer', ''),
            (string) $request->header('referer', ''),
        ]);

        foreach ($urls as $url) {
            $parameters = $this->queryParameters($url);
            $slug = strtolower(trim((string) ($parameters[self::SOURCE_PARAMETER] ?? '')));
            $expires = (int) ($parameters[self::EXPIRES_PARAMETER] ?? 0);
            $signature = strtolower(trim((string) ($parameters[self::SIGNATURE_PARAMETER] ?? '')));

            if (! preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/', $slug)
                || $expires < now()->getTimestamp()
                || ! preg_match('/^[a-f0-9]{64}$/', $signature)) {
                continue;
            }

            $expectedSignature = $this->signature($slug, $expires);
            if ($expectedSignature !== null && hash_equals($expectedSignature, $signature)) {
                return $slug;
            }
        }

        return null;
    }

    private function queryParameters(string $url): array
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);
        if ($query === '') {
            return [];
        }

        parse_str($query, $parameters);

        return is_array($parameters) ? $parameters : [];
    }

    private function signature(string $slug, int $expires): ?string
    {
        $key = trim((string) config('app.key'));

        return $key !== ''
            ? hash_hmac('sha256', $slug.'|'.$expires, $key)
            : null;
    }
}
