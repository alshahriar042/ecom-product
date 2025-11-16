<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductRepository
{
    public function findById(int $id): ?Product
    {
        return Product::with(['vendor', 'variants', 'inventory'])->find($id);
    }

    public function findBySlug(string $slug): ?Product
    {
        return Product::with(['vendor', 'variants', 'inventory'])
            ->where('slug', $slug)
            ->first();
    }

    public function findBySku(string $sku): ?Product
    {
        return Product::where('sku', $sku)->first();
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::with(['vendor', 'inventory'])
            ->active();

        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (!empty($filters['min_price'])) {
            $query->where('base_price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('base_price', '<=', $filters['max_price']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): bool
    {
        return $product->update($data);
    }

    public function delete(Product $product): bool
    {
        return $product->delete();
    }

    public function getLowStockProducts(int $vendorId = null): Collection
    {
        $query = Product::with(['inventory'])
            ->whereHas('inventory', function ($q) {
                $q->whereRaw('available_quantity <= products.low_stock_threshold');
            });

        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }

        return $query->get();
    }
}
