<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use App\Repositories\InventoryRepository;
use App\Jobs\CheckLowStockJob;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    public function __construct(
        private ProductRepository $productRepository,
        private InventoryRepository $inventoryRepository
    ) {}

    public function createProduct(array $data, int $vendorId): Product
    {
        return DB::transaction(function () use ($data, $vendorId) {
            $data['vendor_id'] = $vendorId;
            $data['slug'] = $this->generateUniqueSlug($data['name']);

            $product = $this->productRepository->create($data);

            // Create inventory record
            $this->inventoryRepository->getOrCreateForProduct($product->id);

            return $product->load(['variants', 'inventory']);
        });
    }

    public function updateProduct(Product $product, array $data): Product
    {
        if (isset($data['name']) && $data['name'] !== $product->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $product->id);
        }

        $this->productRepository->update($product, $data);

        return $product->fresh(['variants', 'inventory']);
    }

    public function deleteProduct(Product $product): bool
    {
        return $this->productRepository->delete($product);
    }

    public function createVariant(Product $product, array $data): ProductVariant
    {
        return DB::transaction(function () use ($product, $data) {
            $data['product_id'] = $product->id;

            $variant = ProductVariant::create($data);

            // Create inventory for variant
            $this->inventoryRepository->getOrCreateForVariant($variant->id);

            return $variant->load('inventory');
        });
    }

    public function updateInventory(Product $product, int $quantity, ?int $variantId = null): bool
    {
        return DB::transaction(function () use ($product, $quantity, $variantId) {
            if ($variantId) {
                $inventory = $this->inventoryRepository->findByVariant($variantId);
            } else {
                $inventory = $this->inventoryRepository->findByProduct($product->id);
            }

            if (!$inventory) {
                return false;
            }

            $this->inventoryRepository->update($inventory, ['quantity' => $quantity]);

            // Check for low stock
            if ($product->hasLowStock()) {
                CheckLowStockJob::dispatch($product);
            }

            return true;
        });
    }

    public function bulkImport(string $filePath, int $vendorId): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $file = fopen($filePath, 'r');
        $headers = fgetcsv($file);

        while (($row = fgetcsv($file)) !== false) {
            try {
                $data = array_combine($headers, $row);

                DB::transaction(function () use ($data, $vendorId) {
                    $product = $this->productRepository->create([
                        'vendor_id' => $vendorId,
                        'name' => $data['name'],
                        'slug' => $this->generateUniqueSlug($data['name']),
                        'description' => $data['description'] ?? null,
                        'base_price' => $data['price'],
                        'sku' => $data['sku'],
                        'is_active' => $data['is_active'] ?? true,
                        'low_stock_threshold' => $data['low_stock_threshold'] ?? 10,
                    ]);

                    // Create inventory
                    $this->inventoryRepository->create([
                        'product_id' => $product->id,
                        'quantity' => $data['quantity'] ?? 0,
                        'reserved_quantity' => 0,
                    ]);
                });

                $results['success']++;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Row {$results['success']}: {$e->getMessage()}";
            }
        }

        fclose($file);

        return $results;
    }

    public function search(string $term, array $filters = [], int $perPage = 15)
    {
        $filters['search'] = $term;
        return $this->productRepository->getAll($filters, $perPage);
    }

    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;

        while (true) {
            $exists = Product::where('slug', $slug)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->exists();

            if (!$exists) {
                break;
            }

            $slug = $originalSlug . '-' . $count++;
        }

        return $slug;
    }
}
