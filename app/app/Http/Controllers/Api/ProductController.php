<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\OrderService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $filters = array_filter([
            'category' => $request->validated('category'),
            'search' => $request->validated('search'),
        ]);

        $perPage = (int) $request->validated('per_page', 15);
        $page = (int) $request->validated('page', 1);

        $products = $this->orderService->getProducts($filters, $perPage, $page);

        return ProductResource::collection($products);
    }
}
