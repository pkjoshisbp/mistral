<?php

namespace Tests\Feature;

use Tests\TestCase;

class WidgetGeoIpTest extends TestCase
{
    public function test_geoip_endpoint_uses_cloudflare_location_headers(): void
    {
        $response = $this->withHeaders([
            'CF-Connecting-IP' => '203.0.113.42',
            'CF-IPCountry' => 'IN',
            'CF-IPCity' => 'Kolkata',
            'CF-Region' => 'West Bengal',
        ])->getJson('/widget/geoip');

        $response->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJson([
                'country' => 'India',
                'countryCode' => 'IN',
                'region' => 'West Bengal',
                'city' => 'Kolkata',
            ]);
    }
}
