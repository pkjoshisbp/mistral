<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;

class LocationService
{
    /**
     * Resolve the best available client IP for a request.
     */
    public function getClientIp(?Request $request = null): ?string
    {
        $request ??= request();

        foreach (['CF-Connecting-IP', 'True-Client-IP'] as $header) {
            $ip = trim((string) $request->header($header, ''));
            if ($this->isValidIp($ip)) {
                return $ip;
            }
        }

        $ip = $request->ip() ?: $request->getClientIp();

        return $this->isValidIp((string) $ip) ? (string) $ip : null;
    }

    /**
     * Resolve full request location from trusted proxy/CDN headers, supplied
     * widget data, and finally an IP geolocation lookup.
     */
    public function getRequestLocation(?Request $request = null, array $provided = [], bool $allowExternalLookup = true): array
    {
        $request ??= request();

        $providedLocation = $this->normalizeProvidedLocation($provided);
        $headerLocation = $this->getLocationFromHeaders($request);
        $ip = $this->getClientIp($request);

        $location = [
            'ip' => $ip,
            'country' => $headerLocation['country'] ?? $providedLocation['country'] ?? null,
            'country_code' => $headerLocation['country_code'] ?? $providedLocation['country_code'] ?? null,
            'region' => $headerLocation['region'] ?? $providedLocation['region'] ?? null,
            'city' => $headerLocation['city'] ?? $providedLocation['city'] ?? null,
            'location' => $headerLocation['location'] ?? $providedLocation['location'] ?? null,
            'timezone' => $headerLocation['timezone'] ?? $providedLocation['timezone'] ?? null,
        ];

        if ($allowExternalLookup && $ip && !$this->isLocalIP($ip) && $this->hasMissingLocationParts($location)) {
            $lookup = $this->lookupIpLocation($ip);
            foreach (['country', 'country_code', 'region', 'city', 'location', 'timezone'] as $key) {
                if (empty($location[$key]) && !empty($lookup[$key])) {
                    $location[$key] = $lookup[$key];
                }
            }
        }

        if (empty($location['location']) && !empty($location['city'])) {
            $location['location'] = $location['city'];
        }
        if (empty($location['city']) && !empty($location['location'])) {
            $location['city'] = $location['location'];
        }

        return array_filter($location, static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Get user's country from IP address
     */
    public function getUserCountry($ip = null)
    {
        $cfCountry = strtoupper((string) (
            request()->header('CF-IPCountry')
            ?? request()->server('HTTP_CF_IPCOUNTRY')
            ?? ''
        ));
        if (preg_match('/^[A-Z]{2}$/', $cfCountry)) {
            return $cfCountry;
        }

        $proxyCountry = strtoupper((string) (
            request()->header('X-Country-Code')
            ?? request()->server('HTTP_X_COUNTRY_CODE')
            ?? ''
        ));
        if (preg_match('/^[A-Z]{2}$/', $proxyCountry)) {
            return $proxyCountry;
        }

        if (!$ip) {
            $ip = $this->getClientIp();
        }

        // Skip for local IPs
        if ($this->isLocalIP($ip)) {
            return 'US'; // Default for local development
        }

        $cacheKey = "location_" . md5($ip);
        
        return Cache::remember($cacheKey, now()->addDays(7), function () use ($ip) {
            try {
                // Use ipapi.co for location detection (free tier)
                $response = Http::timeout(5)->get("https://ipapi.co/{$ip}/country/");
                
                if ($response->successful()) {
                    $country = $response->body();
                    return $country;
                }
                
                // Fallback to ip-api.com
                $response = Http::timeout(5)->get("http://ip-api.com/json/{$ip}?fields=countryCode");
                
                if ($response->successful()) {
                    $data = $response->json();
                    $country = $data['countryCode'] ?? 'US';
                    return $country;
                }
                
                return 'US'; // Default fallback
                
            } catch (\Exception $e) {
                \Log::warning('Location detection failed: ' . $e->getMessage());
                return 'US'; // Default fallback
            }
        });
    }

    /**
     * Check if IP is local/private
     */
    private function isLocalIP($ip)
    {
        return in_array($ip, ['127.0.0.1', '::1']) || 
               filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function hasMissingLocationParts(array $location): bool
    {
        return empty($location['country']) || empty($location['region']) || empty($location['city']);
    }

    private function getLocationFromHeaders(Request $request): array
    {
        $countryCode = strtoupper((string) (
            $request->header('CF-IPCountry')
            ?? $request->server('HTTP_CF_IPCOUNTRY')
            ?? $request->header('X-Country-Code')
            ?? $request->server('HTTP_X_COUNTRY_CODE')
            ?? ''
        ));

        $location = [];
        if (preg_match('/^[A-Z]{2}$/', $countryCode)) {
            $location['country_code'] = $countryCode;
            $location['country'] = $this->countryNameFromCode($countryCode);
        }

        $region = $this->cleanLocationValue(
            $request->header('CF-Region')
            ?? $request->header('CF-Region-Code')
            ?? $request->header('X-Region')
            ?? $request->header('X-Region-Code')
        );
        if ($region) {
            $location['region'] = $region;
        }

        $city = $this->cleanLocationValue(
            $request->header('CF-IPCity')
            ?? $request->header('X-City')
            ?? $request->header('X-Geo-City')
        );
        if ($city) {
            $location['city'] = $city;
            $location['location'] = $city;
        }

        $timezone = $this->cleanLocationValue(
            $request->header('CF-Timezone')
            ?? $request->header('X-Timezone')
        );
        if ($timezone) {
            $location['timezone'] = $timezone;
        }

        return $location;
    }

    private function normalizeProvidedLocation(array $provided): array
    {
        $country = $this->cleanLocationValue($provided['country'] ?? null);
        $countryCode = strtoupper((string) ($provided['country_code'] ?? $provided['countryCode'] ?? ''));

        if (!$country && preg_match('/^[A-Z]{2}$/', $countryCode)) {
            $country = $this->countryNameFromCode($countryCode);
        } elseif ($country && preg_match('/^[A-Za-z]{2}$/', $country)) {
            $countryCode = strtoupper($country);
            $country = $this->countryNameFromCode($countryCode);
        }

        $city = $this->cleanLocationValue($provided['city'] ?? null);
        $location = $this->cleanLocationValue($provided['location'] ?? null) ?: $city;

        return array_filter([
            'country' => $country,
            'country_code' => preg_match('/^[A-Z]{2}$/', $countryCode) ? $countryCode : null,
            'region' => $this->cleanLocationValue($provided['region'] ?? null),
            'city' => $city ?: $location,
            'location' => $location ?: $city,
            'timezone' => $this->cleanLocationValue($provided['timezone'] ?? null),
        ], static fn ($value) => $value !== null && $value !== '');
    }

    private function lookupIpLocation(string $ip): array
    {
        $cacheKey = 'location_full_' . md5($ip);

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($ip) {
            try {
                $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,country,countryCode,regionName,city,timezone',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (($data['status'] ?? '') === 'success') {
                        $city = $this->cleanLocationValue($data['city'] ?? null);

                        return array_filter([
                            'country' => $this->cleanLocationValue($data['country'] ?? null),
                            'country_code' => $this->cleanLocationValue($data['countryCode'] ?? null),
                            'region' => $this->cleanLocationValue($data['regionName'] ?? null),
                            'city' => $city,
                            'location' => $city,
                            'timezone' => $this->cleanLocationValue($data['timezone'] ?? null),
                        ], static fn ($value) => $value !== null && $value !== '');
                    }
                }
            } catch (\Throwable $e) {
                \Log::warning('Full location detection failed: ' . $e->getMessage());
            }

            return [];
        });
    }

    private function cleanLocationValue($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 255);
    }

    private function countryNameFromCode(string $countryCode): string
    {
        $countryCode = strtoupper($countryCode);

        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-' . $countryCode, 'en');
            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return $countryCode;
    }

    /**
     * Check if user is from India
     */
    public function isFromIndia($ip = null)
    {
        return $this->getUserCountry($ip) === 'IN';
    }    /**
     * Get user's currency based on location
     */
    public function getUserCurrency($ip = null)
    {
        return $this->isFromIndia($ip) ? 'INR' : 'USD';
    }

    /**
     * Convert USD to INR (multiply by 100 as requested)
     */
    public function convertToINR($usdAmount)
    {
        return $usdAmount * 100;
    }

    /**
     * Format price based on currency
     */
    public function formatPrice($amount, $currency = null, $ip = null)
    {
        if (!$currency) {
            $currency = $this->getUserCurrency($ip);
        }

        if ($currency === 'INR') {
            return '₹' . number_format($amount, 0);
        }

        return '$' . number_format($amount, 0);
    }
}
