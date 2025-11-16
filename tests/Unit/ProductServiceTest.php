<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\User;
use App\Models\Inventory;
use App\Repositories\ProductRepository;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductService $productService;
    private ProductRepository $productRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->productService = app(ProductService::class);
        $this->productRepository = app(ProductRepository::class);
    }

    public function test_create_product_generates_slug()
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $product = $this->productService->createProduct([
            'name' => 'Test Product',
            'description' => 'Test description',
            'base_price' => 99.99,
            'sku' => 'TEST-001',
        ], $vendor->id);

        $this->assertEquals('test-product', $product->slug);
        $this->assertDatabaseHas('inventory', [
            'product_id' => $product->id,
        ]);
    }

    public function test_create_product_generates_unique_slug()
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        Product::factory()->create([
            'vendor_id' => $vendor->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
            'sku' => 'TEST-001',
        ]);

        $product = $this->productService->createProduct([
            'name' => 'Test Product',
            'base_price' => 99.99,
            'sku' => 'TEST-002',
        ], $vendor->id);

        $this->assertEquals('test-product-1', $product->slug);
    }

    public function test_update_inventory_updates_quantity()
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);
        $inventory = Inventory::factory()->create([
            'product_id' => $product->id,
            'quantity' => 50,
        ]);

        $result = $this->productService->updateInventory($product, 100);

        $this->assertTrue($result);
        $inventory->refresh();
        $this->assertEquals(100, $inventory->quantity);
    }

    public function test_search_finds_products_by_name()
    {
        Product::factory()->create(['name' => 'Laptop Computer', 'is_active' => true]);
        Product::factory()->create(['name' => 'Desktop Computer', 'is_active' => true]);
        Product::factory()->create(['name' => 'Mouse', 'is_active' => true]);

        $results = $this->productService->search('computer');

        $this->assertCount(2, $results->items());
    }
}
