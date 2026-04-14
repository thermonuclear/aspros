<?php

namespace App\Services;

use App\DTO\OrderCreateData;
use App\Enums\OrderStatus;
use App\Events\OrderConfirmed;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function createOrder(OrderCreateData $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = Order::create([
                'customer_id' => $data->customerId,
                'status' => OrderStatus::New,
                'total_amount' => 0,
            ]);

            $total = 0;

            foreach ($data->items as $itemData) {
                $product = Product::where('id', $itemData->productId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock_quantity < $itemData->quantity) {
                    throw new \InvalidArgumentException("Insufficient stock for product: {$product->name}");
                }

                $product->decrement('stock_quantity', $itemData->quantity);

                $unitPrice = (float) $product->price;
                $totalPrice = $unitPrice * $itemData->quantity;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $itemData->quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ]);

                $total += $totalPrice;
            }

            $order->update(['total_amount' => number_format($total, 2, '.', '')]);

            $this->invalidateProductCache();

            return $order->load(['customer', 'items.product']);
        });
    }

    public function changeStatus(Order $order, string $newStatus): Order
    {
        if (!OrderStatus::isValid($newStatus)) {
            abort(400, "Invalid order status: {$newStatus}");
        }

        if (!$order->canTransitionTo($newStatus)) {
            abort(409, "Cannot transition from {$order->status->value} to {$newStatus}");
        }

        $updates = ['status' => $newStatus];

        if ($newStatus === OrderStatus::Confirmed->value) {
            $updates['confirmed_at'] = now();
        }

        if ($newStatus === OrderStatus::Shipped->value) {
            $updates['shipped_at'] = now();
        }

        $order->update($updates);
        $order->refresh();

        if ($newStatus === OrderStatus::Confirmed->value) {
            event(new OrderConfirmed($order));
        }

        return $order->load(['customer', 'items.product']);
    }

    public function getProducts(array $filters = [], int $perPage = 15)
    {
        $cacheKey = $this->buildProductCacheKey($filters, $perPage);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($filters, $perPage) {
            $query = Product::query();

            if (!empty($filters['category'])) {
                $query->byCategory($filters['category']);
            }

            if (!empty($filters['search'])) {
                $query->search($filters['search']);
            }

            return $query->latest()->paginate($perPage);
        });
    }

    public function invalidateProductCache(): void
    {
        if (Cache::supportsTags()) {
            Cache::tags(['products'])->flush();
        } else {
            Cache::clear();
        }
    }

    private function buildProductCacheKey(array $filters, int $perPage): string
    {
        $parts = [
            'products:list',
            'category:' . ($filters['category'] ?? 'all'),
            'search:' . ($filters['search'] ?? ''),
            'per_page:' . $perPage,
            'page:' . (request()?->get('page', 1) ?? 1),
        ];

        return md5(implode('|', $parts));
    }
}
