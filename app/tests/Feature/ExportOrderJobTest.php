<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\ExportOrderJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderExport;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ExportOrderJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_dispatches_on_order_confirmed(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::New,
            'total_amount' => 100,
        ]);

        $order->update(['status' => OrderStatus::Confirmed, 'confirmed_at' => now()]);

        event(new \App\Events\OrderConfirmed($order));

        Queue::assertPushed(ExportOrderJob::class);
    }

    public function test_job_sends_http_request(): void
    {
        Http::fake([
            'httpbin.org/*' => Http::response(['success' => true], 200),
        ]);

        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'total_amount' => 100,
            'confirmed_at' => now(),
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'total_price' => 100,
        ]);

        $job = new ExportOrderJob($order);
        $job->handle();

        Http::assertSent(function ($request) {
            return $request->url() === config('services.export_order.url');
        });

        $this->assertDatabaseHas('order_exports', [
            'order_id' => $order->id,
            'status' => 'success',
        ]);
    }

    public function test_job_records_failure(): void
    {
        Http::fake([
            'httpbin.org/*' => Http::response(['error' => 'Internal Server Error'], 500),
        ]);

        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'total_amount' => 100,
            'confirmed_at' => now(),
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'total_price' => 100,
        ]);

        $job = new ExportOrderJob($order);

        $this->expectException(\RuntimeException::class);

        $job->handle();
    }
}
