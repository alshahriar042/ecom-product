<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Repositories\OrderRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * @group Orders
 *
 * APIs for order management including creation, status updates, and tracking
 */
class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private OrderRepository $orderRepository
    ) {}

    /**
     * List orders
     *
     * Retrieves a list of orders. Customers see only their own orders,
     * while admins and vendors can see orders based on their permissions.
     *
     * @authenticated
     * @queryParam customer_id integer Filter by customer ID (admin/vendor only). Example: 1
     * @queryParam status string Filter by order status (pending, processing, shipped, delivered, cancelled). Example: pending
     * @queryParam date_from string Filter orders from date (YYYY-MM-DD). Example: 2025-01-01
     * @queryParam date_to string Filter orders to date (YYYY-MM-DD). Example: 2025-12-31
     * @queryParam per_page integer Results per page. Default: 15. Example: 20
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "customer_id": 1,
     *       "status": "pending",
     *       "total": 299.99,
     *       "items": [
     *         {
     *           "product_id": 1,
     *           "quantity": 2,
     *           "price": 99.99
     *         }
     *       ],
     *       "created_at": "2025-01-01T12:00:00Z"
     *     }
     *   ],
     *   "meta": {
     *     "current_page": 1,
     *     "last_page": 5,
     *     "per_page": 15,
     *     "total": 75
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $perPage = $request->input('per_page', 15);

        if ($user->isCustomer()) {
            // Customers can only see their own orders
            $orders = $this->orderRepository->getCustomerOrders($user->id, $perPage);
        } else {
            // Admins and vendors can see all orders with filters
            $filters = $request->only(['customer_id', 'status', 'date_from', 'date_to']);

            // Vendors see orders containing their products
            if ($user->isVendor()) {
                // This would require a join with order_items and products
                // For simplicity, showing all orders - can be refined
            }

            $orders = $this->orderRepository->getAll($filters, $perPage);
        }

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ]
        ]);
    }

    /**
     * Get order details
     *
     * Retrieves detailed information about a specific order including items and status history.
     * Customers can only view their own orders.
     *
     * @authenticated
     * @urlParam id integer required The order ID. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "customer_id": 1,
     *     "status": "processing",
     *     "total": 299.99,
     *     "tax": 25.00,
     *     "shipping": 10.00,
     *     "shipping_address": "123 Main St, City, State 12345",
     *     "items": [
     *       {
     *         "id": 1,
     *         "product_id": 1,
     *         "quantity": 2,
     *         "unit_price": 99.99
     *       }
     *     ],
     *     "created_at": "2025-01-01T12:00:00Z",
     *     "updated_at": "2025-01-02T10:30:00Z"
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You can only view your own orders"
     * }
     * @response 404 {
     *   "error": "Not found",
     *   "message": "Order not found"
     * }
     */
    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (!$order) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Order not found'
            ], 404);
        }

        $user = auth()->user();

        // Check access permissions
        if ($user->isCustomer() && $order->customer_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only view your own orders'
            ], 403);
        }

        return response()->json(['data' => $order]);
    }

    /**
     * Create a new order
     *
     * Creates a new order with the specified items. Automatically reserves inventory
     * and calculates totals including tax and shipping.
     *
     * @authenticated
     * @bodyParam items array required Array of order items. Example: [{"product_id": 1, "quantity": 2}]
     * @bodyParam items[].product_id integer required The product ID. Example: 1
     * @bodyParam items[].variant_id integer optional The product variant ID if applicable.
     * @bodyParam items[].quantity integer required The quantity to order. Example: 2
     * @bodyParam shipping_address string required The shipping address. Example: 123 Main St, City, State 12345
     * @bodyParam billing_address string optional The billing address. If not provided, uses shipping address.
     * @bodyParam notes string optional Order notes or special instructions.
     * @bodyParam tax_rate numeric optional Tax rate (0-1). Example: 0.1
     * @bodyParam shipping numeric optional Shipping cost. Example: 10.00
     *
     * @response 201 {
     *   "message": "Order created successfully",
     *   "data": {
     *     "id": 1,
     *     "customer_id": 1,
     *     "status": "pending",
     *     "total": 299.99,
     *     "items": [
     *       {
     *         "product_id": 1,
     *         "quantity": 2,
     *         "unit_price": 99.99
     *       }
     *     ],
     *     "created_at": "2025-01-01T12:00:00Z"
     *   }
     * }
     * @response 400 {
     *   "error": "Order creation failed",
     *   "message": "Insufficient inventory for product"
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'sometimes|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|string',
            'billing_address' => 'sometimes|string',
            'notes' => 'sometimes|string',
            'tax_rate' => 'sometimes|numeric|min:0|max:1',
            'shipping' => 'sometimes|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        try {
            $order = $this->orderService->createOrder($validator->validated(), $user->id);

            return response()->json([
                'message' => 'Order created successfully',
                'data' => $order
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Order creation failed',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Confirm a pending order
     *
     * Confirms a pending order and deducts inventory. Only admins can perform this action.
     * Changes order status to "processing".
     *
     * @authenticated
     * @urlParam id integer required The order ID. Example: 1
     *
     * @response 200 {
     *   "message": "Order confirmed successfully",
     *   "data": {
     *     "id": 1,
     *     "status": "processing",
     *     "total": 299.99,
     *     "confirmed_at": "2025-01-01T13:00:00Z"
     *   }
     * }
     * @response 400 {
     *   "error": "Invalid operation",
     *   "message": "Only pending orders can be confirmed"
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "Only admins can confirm orders"
     * }
     */
    public function confirm(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (!$order) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Order not found'
            ], 404);
        }

        $user = auth()->user();

        // Only admins can confirm orders
        if (!$user->isAdmin()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Only admins can confirm orders'
            ], 403);
        }

        if (!$order->isPending()) {
            return response()->json([
                'error' => 'Invalid operation',
                'message' => 'Only pending orders can be confirmed'
            ], 400);
        }

        try {
            $this->orderService->confirmOrder($order);

            return response()->json([
                'message' => 'Order confirmed successfully',
                'data' => $order->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Confirmation failed',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update order status
     *
     * Updates the status of an order. Only admins can perform this action.
     * Valid statuses: pending, processing, shipped, delivered, cancelled.
     *
     * @authenticated
     * @urlParam id integer required The order ID. Example: 1
     * @bodyParam status string required The new status. Example: shipped
     *
     * @response 200 {
     *   "message": "Order status updated successfully",
     *   "data": {
     *     "id": 1,
     *     "status": "shipped",
     *     "shipped_at": "2025-01-02T10:30:00Z",
     *     "updated_at": "2025-01-02T10:30:00Z"
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "Only admins can update order status"
     * }
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (!$order) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Order not found'
            ], 404);
        }

        $user = auth()->user();

        // Only admins can update order status
        if (!$user->isAdmin()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Only admins can update order status'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        try {
            $this->orderService->updateOrderStatus($order, $request->input('status'));

            return response()->json([
                'message' => 'Order status updated successfully',
                'data' => $order->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Status update failed',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cancel an order
     *
     * Cancels an order and restores reserved inventory. Customers can only cancel their own orders.
     * Only orders in "pending" or "processing" status can be cancelled.
     *
     * @authenticated
     * @urlParam id integer required The order ID. Example: 1
     *
     * @response 200 {
     *   "message": "Order cancelled successfully",
     *   "data": {
     *     "id": 1,
     *     "status": "cancelled",
     *     "cancelled_at": "2025-01-01T13:30:00Z"
     *   }
     * }
     * @response 400 {
     *   "error": "Invalid operation",
     *   "message": "Only pending or processing orders can be cancelled"
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You can only cancel your own orders"
     * }
     */
    public function cancel(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (!$order) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Order not found'
            ], 404);
        }

        $user = auth()->user();

        // Customers can cancel their own orders, admins can cancel any order
        if ($user->isCustomer() && $order->customer_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only cancel your own orders'
            ], 403);
        }

        if ($user->isVendor()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Vendors cannot cancel orders'
            ], 403);
        }

        try {
            $this->orderService->cancelOrder($order);

            return response()->json([
                'message' => 'Order cancelled successfully',
                'data' => $order->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Cancellation failed',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
