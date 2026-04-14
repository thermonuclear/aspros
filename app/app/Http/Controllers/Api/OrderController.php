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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(Request $request): JsonResponse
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

        return response()->json(OrderResource::collection($orders));
    }

    public function store(StoreOrderRequest $request): JsonResponse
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

        return response()->json(OrderResource::make($order), 201);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer', 'items.product']);

        return response()->json(OrderResource::make($order));
    }

    public function updateStatus(Order $order, UpdateOrderStatusRequest $request): JsonResponse
    {
        $order = $this->orderService->changeStatus($order, $request->validated()['status']);

        return response()->json(OrderResource::make($order));
    }
}
