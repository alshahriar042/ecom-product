<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateUser($role = 'customer')
    {
        $user = User::factory()->create(['role' => $role]);
        $authService = app(\App\Services\AuthService::class);
        $tokens = $authService->generateTokens($user);

        return [
            'user' => $user,
            'token' => $tokens['access_token']
        ];
    }

    public function test_customer_can_create_order()
    {
        $auth = $this->authenticateUser('customer');
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'base_price' => 100]);
        Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 50]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson('/api/v1/orders', [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ]
            ],
            'shipping_address' => '123 Main St, City, State 12345',
            'billing_address' => '123 Main St, City, State 12345',
            'tax_rate' => 0.1,
            'shipping' => 10,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'order_number', 'status', 'total']
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $auth['user']->id,
            'status' => 'pending',
        ]);
    }

    public function test_order_reserves_inventory()
    {
        $auth = $this->authenticateUser('customer');
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'base_price' => 100]);
        $inventory = Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 50]);

        $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson('/api/v1/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5]
            ],
            'shipping_address' => '123 Main St',
        ]);

        $inventory->refresh();
        $this->assertEquals(5, $inventory->reserved_quantity);
    }

    public function test_order_fails_with_insufficient_inventory()
    {
        $auth = $this->authenticateUser('customer');
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 5]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson('/api/v1/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10]
            ],
            'shipping_address' => '123 Main St',
        ]);

        $response->assertStatus(400);
    }

    public function test_admin_can_confirm_order()
    {
        $auth = $this->authenticateUser('admin');
        $customer = User::factory()->create(['role' => 'customer']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 50, 'reserved_quantity' => 10]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100,
            'quantity' => 10,
            'subtotal' => 1000,
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson("/api/v1/orders/{$order->id}/confirm");

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'processing',
        ]);

        $inventory->refresh();
        $this->assertEquals(40, $inventory->quantity);
    }

    public function test_customer_can_cancel_own_order()
    {
        $auth = $this->authenticateUser('customer');
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create(['product_id' => $product->id, 'quantity' => 40, 'reserved_quantity' => 10]);

        $order = Order::factory()->create([
            'customer_id' => $auth['user']->id,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100,
            'quantity' => 10,
            'subtotal' => 1000,
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
        ]);

        $inventory->refresh();
        $this->assertEquals(0, $inventory->reserved_quantity);
    }

    public function test_customer_cannot_cancel_other_customer_order()
    {
        $auth = $this->authenticateUser('customer');
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $order = Order::factory()->create([
            'customer_id' => $otherCustomer->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->postJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(403);
    }

    public function test_customer_can_view_own_orders()
    {
        $auth = $this->authenticateUser('customer');
        Order::factory()->count(3)->create(['customer_id' => $auth['user']->id]);
        Order::factory()->count(2)->create(); // Other customer orders

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->getJson('/api/v1/orders');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_admin_can_update_order_status()
    {
        $auth = $this->authenticateUser('admin');
        $order = Order::factory()->create(['status' => 'processing']);

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$auth['token']}"
        ])->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'shipped',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'shipped',
        ]);
    }
}
