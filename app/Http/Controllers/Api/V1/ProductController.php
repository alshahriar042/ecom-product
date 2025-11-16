<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use App\Repositories\ProductRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * @group Products
 *
 * APIs for product management including CRUD operations, variants, and inventory
 */
class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private ProductRepository $productRepository
    ) {}

    /**
     * List all products
     *
     * Retrieves a paginated list of all available products with optional filters.
     *
     * @queryParam vendor_id integer Filter products by vendor. Example: 1
     * @queryParam search string Search products by name or description. Example: laptop
     * @queryParam min_price numeric Filter products by minimum price. Example: 100
     * @queryParam max_price numeric Filter products by maximum price. Example: 1000
     * @queryParam per_page integer Number of results per page. Default: 15. Example: 20
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Product Name",
     *       "description": "Product description",
     *       "base_price": 99.99,
     *       "sku": "SKU001",
     *       "vendor_id": 2,
     *       "is_active": true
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
        $filters = $request->only(['vendor_id', 'search', 'min_price', 'max_price']);
        $perPage = $request->input('per_page', 15);

        $products = $this->productRepository->getAll($filters, $perPage);

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ]
        ]);
    }

    /**
     * Get product details
     *
     * Retrieves detailed information about a specific product including variants and inventory.
     *
     * @urlParam id integer required The product ID. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "Product Name",
     *     "description": "Product description",
     *     "base_price": 99.99,
     *     "sku": "SKU001",
     *     "vendor_id": 2,
     *     "is_active": true,
     *     "variants": [],
     *     "inventory": {
     *       "quantity": 100,
     *       "reserved": 5
     *     }
     *   }
     * }
     * @response 404 {
     *   "error": "Not found",
     *   "message": "Product not found"
     * }
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->findById($id);

        if (!$product) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Product not found'
            ], 404);
        }

        return response()->json(['data' => $product]);
    }

    /**
     * Create a new product
     *
     * Creates a new product. Only admins and vendors can create products.
     * Admins can create products for any vendor, while vendors can only create their own.
     *
     * @authenticated
     * @bodyParam name string required The product name. Example: Laptop
     * @bodyParam description string optional Product description. Example: A high-performance laptop
     * @bodyParam base_price numeric required The base price of the product. Example: 999.99
     * @bodyParam sku string required Unique stock keeping unit. Example: LAPTOP-001
     * @bodyParam is_active boolean optional Whether the product is active. Default: true. Example: true
     * @bodyParam low_stock_threshold integer optional Threshold for low stock alerts. Example: 10
     * @bodyParam vendor_id integer optional (Admin only) The vendor ID. If not provided, uses authenticated user.
     *
     * @response 201 {
     *   "message": "Product created successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "Laptop",
     *     "base_price": 999.99,
     *     "sku": "LAPTOP-001",
     *     "vendor_id": 2,
     *     "created_at": "2025-01-01T12:00:00Z"
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "Customers cannot create products"
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'sku' => 'required|string|unique:products,sku',
            'is_active' => 'sometimes|boolean',
            'low_stock_threshold' => 'sometimes|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        // Only vendors and admins can create products
        if ($user->isCustomer()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Customers cannot create products'
            ], 403);
        }

        $vendorId = $user->isAdmin() && $request->has('vendor_id')
            ? $request->input('vendor_id')
            : $user->id;

        $product = $this->productService->createProduct($validator->validated(), $vendorId);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product
        ], 201);
    }

    /**
     * Update a product
     *
     * Updates an existing product. Vendors can only update their own products, admins can update any product.
     *
     * @authenticated
     * @urlParam id integer required The product ID. Example: 1
     * @bodyParam name string optional The product name.
     * @bodyParam description string optional Product description.
     * @bodyParam base_price numeric optional The base price.
     * @bodyParam sku string optional Unique stock keeping unit.
     * @bodyParam is_active boolean optional Whether the product is active.
     * @bodyParam low_stock_threshold integer optional Threshold for low stock alerts.
     *
     * @response 200 {
     *   "message": "Product updated successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "Updated Laptop",
     *     "base_price": 1099.99,
     *     "sku": "LAPTOP-001",
     *     "updated_at": "2025-01-01T12:30:00Z"
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You can only update your own products"
     * }
     * @response 404 {
     *   "error": "Not found",
     *   "message": "Product not found"
     * }
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $product = $this->productRepository->findById($id);

        if (!$product) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Product not found'
            ], 404);
        }

        $user = auth()->user();

        // Check ownership for vendors
        if ($user->isVendor() && $product->vendor_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only update your own products'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'sometimes|numeric|min:0',
            'sku' => 'sometimes|string|unique:products,sku,' . $id,
            'is_active' => 'sometimes|boolean',
            'low_stock_threshold' => 'sometimes|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $product = $this->productService->updateProduct($product, $validator->validated());

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $product
        ]);
    }

    /**
     * Delete a product
     *
     * Deletes a product. Vendors can only delete their own products, admins can delete any product.
     *
     * @authenticated
     * @urlParam id integer required The product ID. Example: 1
     *
     * @response 200 {
     *   "message": "Product deleted successfully"
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You can only delete your own products"
     * }
     * @response 404 {
     *   "error": "Not found",
     *   "message": "Product not found"
     * }
     */
    public function destroy(int $id): JsonResponse
    {
        $product = $this->productRepository->findById($id);

        if (!$product) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Product not found'
            ], 404);
        }

        $user = auth()->user();

        // Check ownership for vendors
        if ($user->isVendor() && $product->vendor_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only delete your own products'
            ], 403);
        }

        $this->productService->deleteProduct($product);

        return response()->json([
            'message' => 'Product deleted successfully'
        ]);
    }

    /**
     * Update product inventory
     *
     * Updates the inventory quantity for a product or specific variant.
     * Vendors can only update inventory for their own products.
     *
     * @authenticated
     * @urlParam id integer required The product ID. Example: 1
     * @bodyParam quantity integer required The quantity to set. Example: 100
     * @bodyParam variant_id integer optional The product variant ID. If provided, updates variant inventory.
     *
     * @response 200 {
     *   "message": "Inventory updated successfully",
     *   "data": {
     *     "product_id": 1,
     *     "quantity": 100,
     *     "reserved": 5
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You can only update inventory for your own products"
     * }
     */
    public function updateInventory(Request $request, int $id): JsonResponse
    {
        $product = $this->productRepository->findById($id);

        if (!$product) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Product not found'
            ], 404);
        }

        $user = auth()->user();

        if ($user->isVendor() && $product->vendor_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only update inventory for your own products'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:0',
            'variant_id' => 'sometimes|exists:product_variants,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $this->productService->updateInventory(
            $product,
            $request->input('quantity'),
            $request->input('variant_id')
        );

        return response()->json([
            'message' => 'Inventory updated successfully',
            'data' => $product->fresh(['inventory', 'variants.inventory'])
        ]);
    }

    /**
     * Bulk import products
     *
     * Imports multiple products from a CSV file. Only admins and vendors can import products.
     *
     * @authenticated
     * @bodyParam file file required CSV file with product data. Accepted formats: csv, txt.
     * @bodyParam vendor_id integer optional (Admin only) The vendor ID for imported products.
     *
     * @response 200 {
     *   "message": "Bulk import completed",
     *   "data": {
     *     "created": 10,
     *     "failed": 1,
     *     "errors": [
     *       {
     *         "row": 5,
     *         "message": "Duplicate SKU"
     *       }
     *     ]
     *   }
     * }
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "Customers cannot import products"
     * }
     */
    public function bulkImport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        if ($user->isCustomer()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Customers cannot import products'
            ], 403);
        }

        $file = $request->file('file');
        $path = $file->getRealPath();

        $vendorId = $user->isAdmin() && $request->has('vendor_id')
            ? $request->input('vendor_id')
            : $user->id;

        $results = $this->productService->bulkImport($path, $vendorId);

        return response()->json([
            'message' => 'Bulk import completed',
            'data' => $results
        ]);
    }

    /**
     * Search products
     *
     * Searches for products by name or description with optional filters.
     *
     * @queryParam q string required Search query. Minimum 2 characters. Example: laptop
     * @queryParam vendor_id integer Filter by vendor. Example: 1
     * @queryParam min_price numeric Filter by minimum price. Example: 100
     * @queryParam max_price numeric Filter by maximum price. Example: 1000
     * @queryParam per_page integer Results per page. Default: 15. Example: 20
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Gaming Laptop",
     *       "base_price": 1299.99,
     *       "vendor_id": 2
     *     }
     *   ],
     *   "meta": {
     *     "current_page": 1,
     *     "last_page": 2,
     *     "per_page": 15,
     *     "total": 25
     *   }
     * }
     */
    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:2',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $filters = $request->only(['vendor_id', 'min_price', 'max_price']);
        $perPage = $request->input('per_page', 15);

        $products = $this->productService->search(
            $request->input('q'),
            $filters,
            $perPage
        );

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ]
        ]);
    }

    public function createVariant(Request $request, int $id): JsonResponse
    {
        $product = $this->productRepository->findById($id);

        if (!$product) {
            return response()->json([
                'error' => 'Not found',
                'message' => 'Product not found'
            ], 404);
        }

        $user = auth()->user();

        if ($user->isVendor() && $product->vendor_id !== $user->id) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You can only create variants for your own products'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:product_variants,sku',
            'price' => 'required|numeric|min:0',
            'attributes' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $variant = $this->productService->createVariant($product, $validator->validated());

        return response()->json([
            'message' => 'Variant created successfully',
            'data' => $variant
        ], 201);
    }
}
