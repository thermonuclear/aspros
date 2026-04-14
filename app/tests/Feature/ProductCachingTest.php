<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cache_is_invalidated_on_order_creation(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $response1 = $this->getJson('/api/v1/products');
        $this->assertEquals(10, $response1->json('data.0.stock_quantity'));

        $customer = Customer::factory()->create();
        $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $response2 = $this->getJson('/api/v1/products');
        $this->assertEquals(7, $response2->json('data.0.stock_quantity'));
    }

    public function test_cache_returns_same_data_on_subsequent_requests(): void
    {
        Product::factory(3)->create();

        $response1 = $this->getJson('/api/v1/products');
        $response2 = $this->getJson('/api/v1/products');

        $this->assertEquals($response1->json(), $response2->json());
    }

    public function test_cache_respects_page_parameter(): void
    {
        Product::factory(20)->create();

        $response1 = $this->getJson('/api/v1/products?page=1&per_page=5');
        $response2 = $this->getJson('/api/v1/products?page=2&per_page=5');

        $this->assertCount(5, $response1->json('data'));
        $this->assertCount(5, $response2->json('data'));
        $this->assertNotEquals(
            $response1->json('data.0.id'),
            $response2->json('data.0.id')
        );
    }

    public function test_cache_respects_category_filter(): void
    {
        Product::factory()->create(['category' => 'Engine']);
        Product::factory()->create(['category' => 'Brakes']);

        $response1 = $this->getJson('/api/v1/products?category=Engine');
        $response2 = $this->getJson('/api/v1/products?category=Brakes');

        $this->assertCount(1, $response1->json('data'));
        $this->assertCount(1, $response2->json('data'));
        $this->assertEquals('Engine', $response1->json('data.0.category'));
        $this->assertEquals('Brakes', $response2->json('data.0.category'));
    }
}
