<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_paginated_products(): void
    {
        Product::factory(20)->create();

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'sku', 'price', 'stock_quantity', 'category'],
                ],
            ]);
    }

    public function test_filters_by_category(): void
    {
        Product::factory()->create(['category' => 'Engine']);
        Product::factory()->create(['category' => 'Brakes']);

        $response = $this->getJson('/api/v1/products?category=Engine');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Engine', $response->json('data.0.category'));
    }

    public function test_searches_by_name(): void
    {
        Product::factory()->create(['name' => 'Brake Pad Premium']);
        Product::factory()->create(['name' => 'Oil Filter']);

        $response = $this->getJson('/api/v1/products?search=Brake');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_searches_by_sku(): void
    {
        Product::factory()->create(['sku' => 'ABC-12345']);
        Product::factory()->create(['sku' => 'XYZ-67890']);

        $response = $this->getJson('/api/v1/products?search=ABC');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_respects_per_page_parameter(): void
    {
        Product::factory(10)->create();

        $response = $this->getJson('/api/v1/products?per_page=5');

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
    }
}
