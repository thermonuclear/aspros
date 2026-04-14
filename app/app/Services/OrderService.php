<?php

namespace App\Services;

use App\DTO\OrderCreateData;
use App\DTO\OrderItemData;
use App\Enums\OrderStatus;
use App\Events\OrderConfirmed;
use App\Models\Order;
use App\Repositories\Contracts\OrderItemRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;

class OrderService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepo,
        private readonly OrderRepositoryInterface $orderRepo,
        private readonly OrderItemRepositoryInterface $orderItemRepo,
    ) {}

    public function listOrders(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->orderRepo->getPaginated($filters, $perPage);
    }

    public function findOrder(int $orderId): Order
    {
        $order = $this->orderRepo->findById($orderId);

        if (! $order) {
            throw new ModelNotFoundException('Order not found');
        }

        return $order->load(['customer', 'items.product']);
    }

    public function createOrderFromRequest(array $validated): Order
    {
        $items = collect($validated['items'])
            ->map(fn (array $item) => new OrderItemData(
                productId: (int) $item['product_id'],
                quantity: (int) $item['quantity'],
            ))
            ->toArray();

        $data = new OrderCreateData(
            customerId: (int) $validated['customer_id'],
            items: $items,
        );

        return $this->createOrder($data);
    }

    public function createOrder(OrderCreateData $data): Order
    {
        return \DB::transaction(function () use ($data) {
            $order = $this->orderRepo->create([
                'customer_id' => $data->customerId,
                'status' => OrderStatus::New,
                'total_amount' => 0,
            ]);

            $total = 0;

            foreach ($data->items as $itemData) {
                $product = $this->productRepo->findByIdForUpdate($itemData->productId);

                if (! $product) {
                    throw new ModelNotFoundException("Product not found: {$itemData->productId}");
                }

                if ($product->stock_quantity < $itemData->quantity) {
                    throw new \InvalidArgumentException("Insufficient stock for product: {$product->name}");
                }

                $this->productRepo->decrementStock($product->id, $itemData->quantity);

                $unitPrice = (float) $product->price;
                $totalPrice = $unitPrice * $itemData->quantity;

                $this->orderItemRepo->create([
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

    public function changeStatus(int $orderId, string $newStatus): Order
    {
        $order = $this->findOrder($orderId);

        if (! OrderStatus::isValid($newStatus)) {
            abort(400, "Invalid order status: {$newStatus}");
        }

        if (! $order->canTransitionTo($newStatus)) {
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

    public function getProducts(array $filters = [], int $perPage = 15, int $page = 1)
    {
        $cacheKey = $this->buildProductCacheKey($filters, $perPage, $page);

        return Cache::tags(['products'])->remember($cacheKey, now()->addMinutes(10), function () use ($filters, $perPage, $page) {
            return $this->productRepo->getPaginated($filters, $perPage, $page);
        });
    }

    public function invalidateProductCache(): void
    {
        Cache::tags(['products'])->flush();
    }

    private function buildProductCacheKey(array $filters, int $perPage, int $page): string
    {
        $parts = [
            'products:list',
            'category:'.($filters['category'] ?? 'all'),
            'search:'.($filters['search'] ?? ''),
            'per_page:'.$perPage,
            'page:'.$page,
        ];

        return md5(implode('|', $parts));
    }
}
