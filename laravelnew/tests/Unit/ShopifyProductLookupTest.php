<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\ShopifyDataController;
use App\Models\Integration;
use App\Services\ShopifyApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery;
use ReflectionClass;
use Tests\TestCase;

class ShopifyProductLookupTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_exact_sku_lookup_uses_shopify_index_and_maps_full_product_details(): void
    {
        Cache::flush();
        Http::fake([
            'https://large-store.myshopify.com/admin/api/2025-01/graphql.json' => Http::response([
                'data' => [
                    'shop' => ['currencyCode' => 'USD'],
                    'productVariants' => [
                        'nodes' => [[
                            'sku' => 'MCS31F',
                            'title' => 'Default Title',
                            'price' => '7.77',
                            'inventoryQuantity' => 1100,
                            'availableForSale' => true,
                            'product' => [
                                'id' => 'gid://shopify/Product/123',
                                'title' => 'Plain Frosted Slides',
                                'handle' => 'plain-frosted-slides',
                                'descriptionHtml' => '<p>75X25mm (3&quot;X1&quot;), 1-1.2mm thick, 72 pcs.</p>',
                                'onlineStoreUrl' => 'https://example.com/products/plain-frosted-slides',
                                'productType' => 'Microscope Slides',
                                'vendor' => 'Example Vendor',
                                'status' => 'ACTIVE',
                                'featuredImage' => ['url' => 'https://cdn.example.com/slide.jpg'],
                                'variants' => [
                                    'nodes' => [[
                                        'id' => 'gid://shopify/ProductVariant/456',
                                        'title' => 'Default Title',
                                        'sku' => 'MCS31F',
                                        'price' => '7.77',
                                        'inventoryQuantity' => 1100,
                                        'availableForSale' => true,
                                        'selectedOptions' => [['name' => 'Title', 'value' => 'Default Title']],
                                    ]],
                                ],
                            ],
                        ]],
                    ],
                ],
            ]),
        ]);

        $service = new ShopifyApiService(new Integration([
            'shop' => 'large-store.myshopify.com',
            'access_token' => 'test-token',
        ]));

        $products = $service->findProductsByExactSku('MCS31F');

        $this->assertCount(1, $products);
        $this->assertSame('Plain Frosted Slides', $products[0]['title']);
        $this->assertStringContainsString('75X25mm', $products[0]['description']);
        $this->assertSame(['MCS31F'], $products[0]['skus']);
        $this->assertSame(1100, $products[0]['inventory']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://large-store.myshopify.com/admin/api/2025-01/graphql.json'
                && $request['variables']['query'] === 'sku:MCS31F';
        });
    }

    public function test_explicit_missing_sku_does_not_fall_through_to_fuzzy_catalog_results(): void
    {
        $service = Mockery::mock(ShopifyApiService::class);
        $service->shouldReceive('findProductsByExactSku')->once()->with('MISSING1')->andReturn([]);
        $service->shouldNotReceive('searchProducts');
        $service->shouldNotReceive('getAllProducts');

        $controller = new ShopifyDataController($service);
        $reflection = new ReflectionClass($controller);
        $method = $reflection->getMethod('handleProductQuery');
        $method->setAccessible(true);

        $result = $method->invoke($controller, 'Please check SKU: MISSING1');

        $this->assertSame([], $result['results']);
        $this->assertFalse($result['specific_match']);
    }
}
