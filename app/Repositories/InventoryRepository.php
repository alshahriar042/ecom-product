<?php

namespace App\Repositories;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;

class InventoryRepository
{
    public function findByProduct(int $productId): ?Inventory
    {
        return Inventory::where('product_id', $productId)
            ->whereNull('product_variant_id')
            ->first();
    }

    public function findByVariant(int $variantId): ?Inventory
    {
        return Inventory::where('product_variant_id', $variantId)->first();
    }

    public function create(array $data): Inventory
    {
        return Inventory::create($data);
    }

    public function update(Inventory $inventory, array $data): bool
    {
        return $inventory->update($data);
    }

    public function reserve(Inventory $inventory, int $quantity): bool
    {
        return $inventory->reserve($quantity);
    }

    public function release(Inventory $inventory, int $quantity): bool
    {
        return $inventory->release($quantity);
    }

    public function deduct(Inventory $inventory, int $quantity): bool
    {
        return $inventory->deduct($quantity);
    }

    public function restore(Inventory $inventory, int $quantity): bool
    {
        return $inventory->restore($quantity);
    }

    public function getOrCreateForProduct(int $productId): Inventory
    {
        return Inventory::firstOrCreate(
            ['product_id' => $productId, 'product_variant_id' => null],
            ['quantity' => 0, 'reserved_quantity' => 0]
        );
    }

    public function getOrCreateForVariant(int $variantId): Inventory
    {
        return Inventory::firstOrCreate(
            ['product_variant_id' => $variantId, 'product_id' => null],
            ['quantity' => 0, 'reserved_quantity' => 0]
        );
    }
}
