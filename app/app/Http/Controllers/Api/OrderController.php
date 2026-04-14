<?php

namespace App\Http\Controllers\Api;

use App\DTO\OrderCreateData;
use App\DTO\OrderItemData;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\OrderService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderRepositoryInterface $orderRepo,
    ) {}

    public function index(IndexOrderRequest $request): AnonymousResourceCollection
    {
        $filters = array_filter([
            'status' => $request->validated('status'),
            'customer_id' => $request->validated('customer_id'),
            'date_from' => $request->validated('date_from'),
            'date_to' => $request->validated('date_to'),
        ]);

        $perPage = (int) $request->validated('per_page', 15);

        $orders = $this->orderRepo->getPaginated($filters, $perPage);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request)
    {
        $items = collect($request->validated()['items'])
            ->map(fn (array $item) => new OrderItemData(
                productId: (int) $item['product_id'],
                quantity: (int) $item['quantity'],
            ))
            ->toArray();

        $data = new OrderCreateData(
            customerId: (int) $request->validated()['customer_id'],
            items: $items,
        );

        $order = $this->orderService->createOrder($data);

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $orderId)
    {
        $order = $this->orderRepo->findById($orderId);

        if (! $order) {
            abort(404, 'Order not found');
        }

        $order->load(['customer', 'items.product']);

        return OrderResource::make($order);
    }

    public function updateStatus(int $orderId, UpdateOrderStatusRequest $request)
    {
        $order = $this->orderRepo->findById($orderId);

        if (! $order) {
            abort(404, 'Order not found');
        }

        $order = $this->orderService->changeStatus($order, $request->validated()['status']);

        return OrderResource::make($order);
    }
}
