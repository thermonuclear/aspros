<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'category' => $request->query('category'),
            'search' => $request->query('search'),
        ]);

        $perPage = (int) $request->query('per_page', 15);

        $products = $this->orderService->getProducts($filters, $perPage);

        return response()->json(
            ProductResource::collection($products)
        );
    }
}
