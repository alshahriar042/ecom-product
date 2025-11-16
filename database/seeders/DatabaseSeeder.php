<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\ProductVariant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // Create Vendor User
        $vendor = User::factory()->create([
            'name' => 'Vendor User',
            'email' => 'vendor@example.com',
            'password' => Hash::make('password123'),
            'role' => 'vendor',
        ]);

        // Create Customer User
        $customer = User::factory()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        // Create Products for Vendor
        $products = [
            [
                'name' => 'Laptop Computer',
                'description' => 'High-performance laptop with 16GB RAM and 512GB SSD',
                'base_price' => 999.99,
                'sku' => 'LAP-001',
                'quantity' => 50,
            ],
            [
                'name' => 'Gaming Mouse',
                'description' => 'RGB gaming mouse with 7 programmable buttons',
                'base_price' => 49.99,
                'sku' => 'MOUSE-001',
                'quantity' => 100,
            ],
            [
                'name' => 'Mechanical Keyboard',
                'description' => 'Cherry MX switches mechanical keyboard with RGB',
                'base_price' => 149.99,
                'sku' => 'KEYB-001',
                'quantity' => 75,
            ],
            [
                'name' => '4K Monitor',
                'description' => '27-inch 4K IPS monitor with HDR support',
                'base_price' => 399.99,
                'sku' => 'MON-001',
                'quantity' => 30,
            ],
            [
                'name' => 'Wireless Headset',
                'description' => 'Bluetooth wireless headset with active noise cancellation',
                'base_price' => 79.99,
                'sku' => 'HEAD-001',
                'quantity' => 60,
            ],
        ];

        foreach ($products as $productData) {
            $quantity = $productData['quantity'];
            unset($productData['quantity']);

            $product = Product::factory()->create([
                'vendor_id' => $vendor->id,
                ...$productData,
                'is_active' => true,
                'low_stock_threshold' => 10,
            ]);

            // Create inventory
            Inventory::create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'reserved_quantity' => 0,
            ]);

            // Create variants for first product
            if ($product->sku === 'LAP-001') {
                $variants = [
                    ['name' => 'Size: 13-inch', 'attributes' => ['size' => '13-inch'], 'price_diff' => 0],
                    ['name' => 'Size: 15-inch', 'attributes' => ['size' => '15-inch'], 'price_diff' => 100],
                    ['name' => 'Size: 17-inch', 'attributes' => ['size' => '17-inch'], 'price_diff' => 200],
                ];

                foreach ($variants as $index => $variantData) {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $variantData['name'],
                        'sku' => $product->sku . '-V' . ($index + 1),
                        'price' => $product->base_price + $variantData['price_diff'],
                        'attributes' => $variantData['attributes'],
                    ]);

                    // Create inventory for variant
                    Inventory::create([
                        'product_variant_id' => $variant->id,
                        'quantity' => 20,
                        'reserved_quantity' => 0,
                    ]);
                }
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Test Users:');
        $this->command->info('Admin: admin@example.com / password123');
        $this->command->info('Vendor: vendor@example.com / password123');
        $this->command->info('Customer: customer@example.com / password123');
    }
}

