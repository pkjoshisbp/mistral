<?php

namespace Tests\Unit;

use App\Models\OrganizationAction;
use App\Services\ActionExecutorService;
use App\Services\ActionService;
use App\Services\AiAgentService;
use App\Services\IntentDetectionService;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class ActionServiceQueryUnderstandingTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_shopify_product_action_requires_shopify_product_target_when_understanding_is_available(): void
    {
        $service = new ActionService(
            Mockery::mock(AiAgentService::class),
            Mockery::mock(IntentDetectionService::class),
            Mockery::mock(ActionExecutorService::class)
        );
        $action = new OrganizationAction([
            'source_type' => 'api',
            'source_config' => ['body' => ['query_type' => 'products']],
        ]);
        $method = new ReflectionMethod($service, 'queryUnderstandingAllowsShopifyAction');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke($service, $action, [
            'intent' => 'support',
            'search_targets' => ['actions', 'website', 'faq'],
        ]));
        $this->assertTrue($method->invoke($service, $action, [
            'intent' => 'product_search',
            'search_targets' => ['shopify_products'],
        ]));

        $orderAction = new OrganizationAction([
            'source_type' => 'api',
            'source_config' => ['body' => ['query_type' => 'order']],
        ]);
        $this->assertFalse($method->invoke($service, $orderAction, [
            'intent' => 'support',
            'search_targets' => ['faq'],
        ]));
        $this->assertTrue($method->invoke($service, $orderAction, [
            'intent' => 'order_status',
            'search_targets' => ['shopify_orders'],
        ]));

        $ordinaryAction = new OrganizationAction([
            'source_type' => 'google_sheets',
            'source_config' => [],
        ]);
        $this->assertFalse($method->invoke($service, $ordinaryAction, [
            'intent' => 'general_info',
            'search_targets' => ['faq', 'website'],
        ]));
        $this->assertTrue($method->invoke($service, $ordinaryAction, [
            'intent' => 'booking',
            'search_targets' => ['actions'],
        ]));
    }
}
