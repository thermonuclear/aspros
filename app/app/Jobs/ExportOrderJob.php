<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class ExportOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public function __construct(
        public Order $order,
    ) {
    }

    public function handle(): void
    {
        $orderExport = OrderExport::create([
            'order_id' => $this->order->id,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $payload = [
            'order_id' => $this->order->id,
            'customer_id' => $this->order->customer_id,
            'status' => $this->order->status->value,
            'total_amount' => $this->order->total_amount,
            'items' => $this->order->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
            ])->toArray(),
            'confirmed_at' => $this->order->confirmed_at?->toISOString(),
        ];

        $response = Http::timeout(30)->post(
            config('services.export_order.url'),
            $payload
        );

        if ($response->successful()) {
            $orderExport->update([
                'status' => 'success',
                'payload' => $payload,
                'attempts' => $orderExport->attempts + 1,
                'exported_at' => now(),
            ]);
        } else {
            throw new \RuntimeException("Export failed with status: {$response->status()}");
        }
    }

    public function failed(\Throwable $exception): void
    {
        OrderExport::where('order_id', $this->order->id)
            ->where('status', 'pending')
            ->latest()
            ->first()
            ?->update([
                'status' => 'failed',
                'failed_at' => now(),
                'error_message' => $exception->getMessage(),
            ]);
    }
}
