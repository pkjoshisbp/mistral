<?php

namespace Tests\Unit;

use App\Models\Organization;
use App\Services\Widget\WidgetAttributionService;
use Illuminate\Http\Request;
use Tests\TestCase;

class WidgetAttributionServiceTest extends TestCase
{
    public function test_signed_attribution_identifies_the_source_organization(): void
    {
        config(['app.key' => 'attribution-test-key']);
        $service = new WidgetAttributionService;
        $organization = new Organization(['slug' => 'indian-art-zone']);
        $url = $service->attributionUrl($organization);
        $request = Request::create('/widget/ai-chat-support/chat', 'POST', ['page_url' => $url]);

        $this->assertSame('indian-art-zone', $service->verifiedSourceSlug($request));
    }

    public function test_tampered_or_expired_attribution_is_rejected(): void
    {
        config(['app.key' => 'attribution-test-key']);
        $service = new WidgetAttributionService;
        $url = $service->attributionUrl(new Organization(['slug' => 'indian-art-zone']));
        $tamperedUrl = str_replace('widget_source=indian-art-zone', 'widget_source=another-org', $url);
        $tamperedRequest = Request::create('/widget/ai-chat-support/chat', 'POST', ['page_url' => $tamperedUrl]);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $parameters);
        $parameters['widget_source_expires'] = now()->subMinute()->getTimestamp();
        $expiredUrl = url('/?'.http_build_query($parameters));
        $expiredRequest = Request::create('/widget/ai-chat-support/chat', 'POST', ['page_url' => $expiredUrl]);

        $this->assertNull($service->verifiedSourceSlug($tamperedRequest));
        $this->assertNull($service->verifiedSourceSlug($expiredRequest));
    }

    public function test_attribution_fails_closed_without_an_application_key(): void
    {
        config(['app.key' => '']);
        $service = new WidgetAttributionService;
        $url = $service->attributionUrl(new Organization(['slug' => 'indian-art-zone']));

        $this->assertSame(url('/'), $url);
        $this->assertNull($service->verifiedSourceSlug(
            Request::create('/widget/ai-chat-support/chat', 'POST', ['page_url' => $url])
        ));
    }
}
