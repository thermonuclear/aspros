<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function findById(int $id): ?Product;

    public function findByIdForUpdate(int $id): ?Product;

    public function decrementStock(int $id, int $quantity): void;

    public function getPaginated(array $filters, int $perPage, int $page): LengthAwarePaginator;
}
