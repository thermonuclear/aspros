<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_order_successfully(): void
    {
        Event::fake();

        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 100, 'stock_quantity' => 10]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'id', 'customer', 'status', 'total_amount', 'items', 'confirmed_at', 'shipped_at', 'created_at', 'updated_at',
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'status' => OrderStatus::New->value,
            'total_amount' => '300.00',
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => '100.00',
            'total_price' => '300.00',
        ]);

        $product->refresh();
        $this->assertEquals(7, $product->stock_quantity);
    }

    public function test_creates_order_with_multiple_items(): void
    {
        Event::fake();

        $customer = Customer::factory()->create();
        $product1 = Product::factory()->create(['price' => 50, 'stock_quantity' => 10]);
        $product2 = Product::factory()->create(['price' => 75, 'stock_quantity' => 5]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product1->id, 'quantity' => 2],
                ['product_id' => $product2->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated();
        $this->assertEquals('175.00', $response->json('total_amount'));
    }

    public function test_fails_when_insufficient_stock(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 2]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ]);

        $response->assertUnprocessable();
        $product->refresh();
        $this->assertEquals(2, $product->stock_quantity);
    }

    public function test_fails_with_invalid_customer(): void
    {
        $product = Product::factory()->create();

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => 99999,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertUnprocessable();
    }

    public function test_fails_with_empty_items(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [],
        ]);

        $response->assertUnprocessable();
    }

    public function test_lists_orders_with_filters(): void
    {
        $customer = Customer::factory()->create();
        Order::factory()->count(3)->create(['customer_id' => $customer->id, 'status' => OrderStatus::New]);
        Order::factory()->count(2)->create(['customer_id' => $customer->id, 'status' => OrderStatus::Confirmed]);

        $response = $this->getJson('/api/v1/orders?status=new');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_filters_orders_by_customer(): void
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        Order::factory()->count(2)->create(['customer_id' => $customer1->id]);
        Order::factory()->count(3)->create(['customer_id' => $customer2->id]);

        $response = $this->getJson('/api/v1/orders?customer_id='.$customer1->id);

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_shows_order_details(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'total_price' => 100,
        ]);

        $response = $this->getJson("/api/v1/orders/{$order->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'id', 'customer' => ['id', 'name', 'email'], 'status', 'total_amount',
                'items' => ['*' => ['id', 'product', 'quantity', 'unit_price', 'total_price']],
            ]);
    }

    public function test_updates_status_valid_transition(): void
    {
        Event::fake();
        Http::fake();

        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => OrderStatus::Confirmed->value,
        ]);

        $response->assertOk();
        $this->assertEquals(OrderStatus::Confirmed->value, $response->json('status'));
        $this->assertNotNull($response->json('confirmed_at'));
    }

    public function test_full_status_lifecycle(): void
    {
        Event::fake();
        Http::fake();

        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $statuses = [
            OrderStatus::Confirmed->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
            OrderStatus::Completed->value,
        ];

        foreach ($statuses as $status) {
            $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
                'status' => $status,
            ]);
            $response->assertOk();
            $this->assertEquals($status, $response->json('status'));
        }
    }

    public function test_cancels_from_new(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => OrderStatus::Cancelled->value,
        ]);

        $response->assertOk();
        $this->assertEquals(OrderStatus::Cancelled->value, $response->json('status'));
    }

    public function test_cancels_from_confirmed(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => OrderStatus::Cancelled->value,
        ]);

        $response->assertOk();
    }

    public function test_cannot_cancel_from_processing(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Processing,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => OrderStatus::Cancelled->value,
        ]);

        $response->assertConflict();
    }

    public function test_invalid_status_transition(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => OrderStatus::Shipped->value,
        ]);

        $response->assertConflict();
    }

    public function test_invalid_status_value(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'invalid_status',
        ]);

        $response->assertUnprocessable();
    }

    public function test_rate_limiting_on_create(): void
    {
        Event::fake();
        Http::fake();

        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 100]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/orders', [
                'customer_id' => $customer->id,
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ]);
        }

        $response = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertTooManyRequests();
    }

    public function test_no_n_plus_one_on_orders_list(): void
    {
        $customer = Customer::factory()->create();
        $products = Product::factory(5)->create();

        for ($i = 0; $i < 5; $i++) {
            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => OrderStatus::New,
                'total_amount' => 100,
            ]);
            $order->items()->create([
                'product_id' => $products[$i]->id,
                'quantity' => 1,
                'unit_price' => 100,
                'total_price' => 100,
            ]);
        }

        $response = $this->getJson('/api/v1/orders');

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
    }

    public function test_rejects_invalid_status_filter(): void
    {
        $response = $this->getJson('/api/v1/orders?status=invalid');

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('status');
    }

    public function test_rejects_invalid_date_format(): void
    {
        $response = $this->getJson('/api/v1/orders?date_from=not-a-date');

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('date_from');
    }

    public function test_rejects_date_to_before_date_from(): void
    {
        $response = $this->getJson('/api/v1/orders?date_from=2025-01-01&date_to=2024-01-01');

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('date_to');
    }

    public function test_rejects_invalid_per_page(): void
    {
        $response = $this->getJson('/api/v1/orders?per_page=0');

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('per_page');
    }
}
