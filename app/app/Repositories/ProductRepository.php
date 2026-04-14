<?php

namespace App\Repositories;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function findById(int $id): ?Product
    {
        return Product::find($id);
    }

    public function findByIdForUpdate(int $id): ?Product
    {
        return Product::where('id', $id)->lockForUpdate()->first();
    }

    public function decrementStock(int $id, int $quantity): void
    {
        Product::where('id', $id)->decrement('stock_quantity', $quantity);
    }

    public function getPaginated(array $filters, int $perPage, int $page): LengthAwarePaginator
    {
        $query = Product::query();

        if (! empty($filters['category'])) {
            $query->byCategory($filters['category']);
        }

        if (! empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->latest()->paginate($perPage, ['*'], 'page', $page);
    }
}
