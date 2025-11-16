<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateUser($role = 'vendor')
    {
        $user = User::factory()->create(['role' => $role]);
        $authService = app(\App\Services\AuthService::class);
        $tokens = $authService->generateTokens($user);

        return [
            'user' => $user,
            'token' => $tokens['access_token']
        ];
    }

    public function test_guest_can_view_products()
    {
        Product::factory()->count(5)->create(['is_active' => true]);

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'base_price', 'sku']
                ],
                'meta'
            ]);
    }

    public function test_vendor_can_create_product()
    {
        $auth = $this->authenticateUser('vendor');

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson('/api/v1/products', [
            'name' => 'Test Product',
            'description' => 'Test description',
            'base_price' => 99.99,
            'sku' => 'TEST-SKU-001',
            'is_active' => true,
            'low_stock_threshold' => 10,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'name', 'slug', 'base_price']
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-SKU-001',
            'vendor_id' => $auth['user']->id,
        ]);
    }

    public function test_customer_cannot_create_product()
    {
        $auth = $this->authenticateUser('customer');

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson('/api/v1/products', [
            'name' => 'Test Product',
            'base_price' => 99.99,
            'sku' => 'TEST-SKU-001',
        ]);

        $response->assertStatus(403);
    }

    public function test_vendor_can_update_own_product()
    {
        $auth = $this->authenticateUser('vendor');
        $product = Product::factory()->create(['vendor_id' => $auth['user']->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Product Name',
            'base_price' => 149.99,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
            'base_price' => 149.99,
        ]);
    }

    public function test_vendor_cannot_update_other_vendor_product()
    {
        $auth = $this->authenticateUser('vendor');
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $otherVendor->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Product Name',
        ]);

        $response->assertStatus(403);
    }

    public function test_vendor_can_update_inventory()
    {
        $auth = $this->authenticateUser('vendor');
        $product = Product::factory()->create(['vendor_id' => $auth['user']->id]);
        Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 50]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson("/api/v1/products/{$product->id}/inventory", [
            'quantity' => 100,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('inventory', [
            'product_id' => $product->id,
            'quantity' => 100,
        ]);
    }

    public function test_can_search_products()
    {
        Product::factory()->create(['name' => 'Laptop Computer', 'is_active' => true]);
        Product::factory()->create(['name' => 'Gaming Mouse', 'is_active' => true]);
        Product::factory()->create(['name' => 'Keyboard', 'is_active' => true]);

        $response = $this->getJson('/api/v1/products/search?q=laptop');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Laptop Computer']);
    }

    public function test_vendor_can_create_product_variant()
    {
        $auth = $this->authenticateUser('vendor');
        $product = Product::factory()->create(['vendor_id' => $auth['user']->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson("/api/v1/products/{$product->id}/variants", [
            'name' => 'Size: Large, Color: Red',
            'sku' => 'VAR-001',
            'price' => 129.99,
            'attributes' => ['size' => 'L', 'color' => 'red'],
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'VAR-001',
        ]);
    }
}
