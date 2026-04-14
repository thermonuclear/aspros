<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = array_filter([
            'category' => $request->query('category'),
            'search' => $request->query('search'),
        ]);

        $perPage = (int) $request->query('per_page', 15);
        $page = (int) $request->query('page', 1);

        $products = $this->orderService->getProducts($filters, $perPage, $page);

        return ProductResource::collection($products);
    }
}
