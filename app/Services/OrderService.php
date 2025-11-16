<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\OrderRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\ProductRepository;
use App\Events\OrderStatusChanged;
use App\Jobs\GenerateInvoiceJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        private OrderRepository $orderRepository,
        private InventoryRepository $inventoryRepository,
        private ProductRepository $productRepository
    ) {}

    public function createOrder(array $data, int $customerId): Order
    {
        return DB::transaction(function () use ($data, $customerId) {
            // Calculate totals
            $subtotal = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                if (isset($item['variant_id'])) {
                    $variant = ProductVariant::with('product')->findOrFail($item['variant_id']);
                    $product = $variant->product;
                    $price = $variant->price;
                    $inventory = $this->inventoryRepository->findByVariant($variant->id);
                } else {
                    $product = Product::findOrFail($item['product_id']);
                    $price = $product->base_price;
                    $inventory = $this->inventoryRepository->findByProduct($product->id);
                }

                // Check inventory availability
                if (!$inventory || $inventory->available_quantity < $item['quantity']) {
                    throw new \Exception("Insufficient inventory for product: {$product->name}");
                }

                // Reserve inventory
                $this->inventoryRepository->reserve($inventory, $item['quantity']);

                $itemSubtotal = $price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $items[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $item['variant_id'] ?? null,
                    'product_name' => $product->name,
                    'variant_name' => isset($variant) ? $variant->name : null,
                    'price' => $price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemSubtotal,
                ];
            }

            $tax = $subtotal * ($data['tax_rate'] ?? 0.1);
            $shipping = $data['shipping'] ?? 0;
            $total = $subtotal + $tax + $shipping;

            // Create order
            $order = $this->orderRepository->create([
                'order_number' => Order::generateOrderNumber(),
                'customer_id' => $customerId,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Create order items
            $order->items()->createMany($items);

            return $order->load(['items.product', 'items.productVariant']);
        });
    }

    public function confirmOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                if ($item->product_variant_id) {
                    $inventory = $this->inventoryRepository->findByVariant($item->product_variant_id);
                } else {
                    $inventory = $this->inventoryRepository->findByProduct($item->product_id);
                }

                // Deduct inventory (this also releases reserved quantity)
                if (!$this->inventoryRepository->deduct($inventory, $item->quantity)) {
                    throw new \Exception("Failed to deduct inventory for order item {$item->id}");
                }
            }

            $this->orderRepository->updateStatus($order, 'processing');
            event(new OrderStatusChanged($order, 'pending', 'processing'));

            // Generate invoice
            GenerateInvoiceJob::dispatch($order);

            return true;
        });
    }

    public function updateOrderStatus(Order $order, string $status): bool
    {
        $oldStatus = $order->status;

        if ($status === $oldStatus) {
            return true;
        }

        $this->orderRepository->updateStatus($order, $status);
        event(new OrderStatusChanged($order, $oldStatus, $status));

        return true;
    }

    public function cancelOrder(Order $order): bool
    {
        if (!$order->canBeCancelled()) {
            throw new \Exception("Order cannot be cancelled in current status: {$order->status}");
        }

        return DB::transaction(function () use ($order) {
            // Restore inventory
            foreach ($order->items as $item) {
                if ($item->product_variant_id) {
                    $inventory = $this->inventoryRepository->findByVariant($item->product_variant_id);
                } else {
                    $inventory = $this->inventoryRepository->findByProduct($item->product_id);
                }

                if ($order->isPending()) {
                    // Just release reserved quantity
                    $this->inventoryRepository->release($inventory, $item->quantity);
                } else {
                    // Restore full quantity
                    $this->inventoryRepository->restore($inventory, $item->quantity);
                }
            }

            $oldStatus = $order->status;
            $this->orderRepository->updateStatus($order, 'cancelled');
            event(new OrderStatusChanged($order, $oldStatus, 'cancelled'));

            return true;
        });
    }
}
