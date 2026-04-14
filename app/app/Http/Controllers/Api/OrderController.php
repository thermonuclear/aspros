<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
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

        $orders = $this->orderService->listOrders($filters, $perPage);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request)
    {
        $order = $this->orderService->createOrderFromRequest($request->validated());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $orderId)
    {
        $order = $this->orderService->findOrder($orderId);

        return OrderResource::make($order);
    }

    public function updateStatus(int $orderId, UpdateOrderStatusRequest $request)
    {
        $order = $this->orderService->changeStatus($orderId, $request->validated('status'));

        return OrderResource::make($order);
    }
}
