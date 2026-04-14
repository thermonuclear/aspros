<?php

namespace App\Http\Controllers\Api;

use App\DTO\OrderCreateData;
use App\DTO\OrderItemData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Order::query()->withRelations();

        if ($request->filled('status')) {
            $query->byStatus($request->query('status'));
        }

        if ($request->filled('customer_id')) {
            $query->byCustomer((int) $request->query('customer_id'));
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->byDateRange(
                $request->query('date_from'),
                $request->query('date_to')
            );
        }

        $orders = $query->latest()->paginate(15);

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

    public function show(Order $order): OrderResource
    {
        $order->load(['customer', 'items.product']);

        return OrderResource::make($order);
    }

    public function updateStatus(Order $order, UpdateOrderStatusRequest $request): OrderResource
    {
        $order = $this->orderService->changeStatus($order, $request->validated()['status']);

        return OrderResource::make($order);
    }
}
