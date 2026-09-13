<?php

namespace Tests\Unit;

use App\Services\LocationService;
use Illuminate\Http\Request;
use Tests\TestCase;

class LocationServiceTest extends TestCase
{
    public function test_it_prefers_cloudflare_client_ip_and_country_headers(): void
    {
        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '172.70.10.10',
            'HTTP_CF_CONNECTING_IP' => '203.0.113.42',
            'HTTP_CF_IPCOUNTRY' => 'IN',
        ]);

        $location = app(LocationService::class)->getRequestLocation($request, [], false);

        $this->assertSame('203.0.113.42', $location['ip']);
        $this->assertSame('IN', $location['country_code']);
        $this->assertSame('India', $location['country']);
    }

    public function test_cloudflare_headers_override_widget_supplied_location(): void
    {
        $request = Request::create('/', 'POST', [], [], [], [
            'REMOTE_ADDR' => '172.70.10.10',
            'HTTP_CF_IPCOUNTRY' => 'US',
            'HTTP_CF_IPCITY' => 'New York',
            'HTTP_CF_REGION' => 'New York',
        ]);

        $location = app(LocationService::class)->getRequestLocation($request, [
            'country' => 'France',
            'region' => 'Ile-de-France',
            'city' => 'Paris',
        ], false);

        $this->assertSame('United States', $location['country']);
        $this->assertSame('New York', $location['region']);
        $this->assertSame('New York', $location['city']);
        $this->assertSame('New York', $location['location']);
    }

    public function test_it_uses_widget_location_when_cloudflare_location_is_absent(): void
    {
        $request = Request::create('/', 'POST', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.25',
        ]);

        $location = app(LocationService::class)->getRequestLocation($request, [
            'countryCode' => 'GB',
            'region' => 'England',
            'city' => 'London',
            'timezone' => 'Europe/London',
        ], false);

        $this->assertSame('198.51.100.25', $location['ip']);
        $this->assertSame('GB', $location['country_code']);
        $this->assertSame('United Kingdom', $location['country']);
        $this->assertSame('England', $location['region']);
        $this->assertSame('London', $location['city']);
        $this->assertSame('Europe/London', $location['timezone']);
    }
}
