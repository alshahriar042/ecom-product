<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Inventory;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderService = app(OrderService::class);
    }

    public function test_create_order_reserves_inventory()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'base_price' => 100]);
        $inventory = Inventory::factory()->create([
            'product_id' => $product->id,
            'quantity' => 50,
            'reserved_quantity' => 0,
        ]);

        $order = $this->orderService->createOrder([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5]
            ],
            'shipping_address' => '123 Main St',
            'tax_rate' => 0.1,
            'shipping' => 10,
        ], $customer->id);

        $inventory->refresh();
        $this->assertEquals(5, $inventory->reserved_quantity);
        $this->assertEquals('pending', $order->status);
    }

    public function test_confirm_order_deducts_inventory()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create([
            'product_id' => $product->id,
            'quantity' => 50,
            'reserved_quantity' => 10,
        ]);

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

        $this->orderService->confirmOrder($order);

        $inventory->refresh();
        $this->assertEquals(40, $inventory->quantity);
        $this->assertEquals(0, $inventory->reserved_quantity);
        $this->assertEquals('processing', $order->fresh()->status);
    }

    public function test_cancel_pending_order_releases_reserved_inventory()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create([
            'product_id' => $product->id,
            'quantity' => 50,
            'reserved_quantity' => 10,
        ]);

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

        $this->orderService->cancelOrder($order);

        $inventory->refresh();
        $this->assertEquals(50, $inventory->quantity);
        $this->assertEquals(0, $inventory->reserved_quantity);
        $this->assertEquals('cancelled', $order->fresh()->status);
    }

    public function test_cancel_processing_order_restores_inventory()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create([
            'product_id' => $product->id,
            'quantity' => 40,
            'reserved_quantity' => 0,
        ]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'processing',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100,
            'quantity' => 10,
            'subtotal' => 1000,
        ]);

        $this->orderService->cancelOrder($order);

        $inventory->refresh();
        $this->assertEquals(50, $inventory->quantity);
        $this->assertEquals('cancelled', $order->fresh()->status);
    }

    public function test_cannot_cancel_shipped_order()
    {
        $this->expectException(\Exception::class);

        $order = Order::factory()->create(['status' => 'shipped']);

        $this->orderService->cancelOrder($order);
    }
}
