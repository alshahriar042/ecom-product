# E-Commerce Order Management System

A scalable REST API for order management with inventory tracking, built with Laravel 10+ and PHP 8.2+.

## Features

### 1. Authentication & Authorization
- JWT authentication with refresh tokens
- Role-based access control (Admin, Vendor, Customer)
- Secure token management with automatic expiration

### 2. Product & Inventory Management
- Product CRUD operations with variants
- Real-time inventory tracking with reserved quantities
- Low stock alerts (queue-based notifications)
- Bulk product import via CSV
- Product search functionality

### 3. Order Processing
- Multi-item order creation
- Order status workflow: Pending → Processing → Shipped → Delivered → Cancelled
- Automatic inventory deduction on order confirmation
- Order rollback with inventory restoration on cancellation
- Invoice generation (PDF)
- Email notifications for order updates

## Architecture

### Design Patterns
- **Repository Pattern**: Data access abstraction
- **Service Layer**: Business logic encapsulation
- **Events & Listeners**: Decoupled order notifications
- **Queue Jobs**: Asynchronous operations (emails, PDFs, alerts)

### Key Components
```
app/
├── Events/              # Domain events
├── Jobs/                # Queue jobs for async operations
├── Listeners/           # Event listeners
├── Mail/                # Mailable classes
├── Models/              # Eloquent models
├── Notifications/       # Notification classes
├── Repositories/        # Data access layer
├── Services/            # Business logic layer
└── Http/
    ├── Controllers/Api/V1/  # API controllers
    └── Middleware/          # Custom middleware
```

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0+ or PostgreSQL
- Redis (for queues)

### Setup Steps

1. **Clone and Install Dependencies**
```bash
composer install
cp .env.example .env
php artisan key:generate
```

2. **Configure Environment**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=root
DB_PASSWORD=

# JWT Configuration
JWT_SECRET=your-secret-key-here
JWT_REFRESH_SECRET=your-refresh-secret-key-here

# Queue Configuration
QUEUE_CONNECTION=redis

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
```

3. **Install JWT Library**
```bash
composer require firebase/php-jwt
composer require barryvdh/laravel-dompdf
```

4. **Run Migrations**
```bash
php artisan migrate
```

5. **Start Queue Worker**
```bash
php artisan queue:work
```

6. **Start Development Server**
```bash
php artisan serve
```

## API Documentation

### Authentication Endpoints

#### Register
```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "customer"
}
```

#### Login
```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "message": "Login successful",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "customer"
    }
  }
}
```

#### Refresh Token
```http
POST /api/v1/auth/refresh
Content-Type: application/json

{
  "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

#### Logout
```http
POST /api/v1/auth/logout
Authorization: Bearer {access_token}
```

### Product Endpoints

#### List Products (Public)
```http
GET /api/v1/products?page=1&per_page=15&search=laptop&min_price=100&max_price=1000
```

#### Get Product Details (Public)
```http
GET /api/v1/products/{id}
```

#### Create Product (Admin/Vendor)
```http
POST /api/v1/products
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Laptop Computer",
  "description": "High-performance laptop",
  "base_price": 999.99,
  "sku": "LAP-001",
  "is_active": true,
  "low_stock_threshold": 10
}
```

#### Update Product (Admin/Vendor)
```http
PUT /api/v1/products/{id}
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Updated Product Name",
  "base_price": 899.99
}
```

#### Update Inventory (Admin/Vendor)
```http
POST /api/v1/products/{id}/inventory
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "quantity": 100,
  "variant_id": null
}
```

#### Create Product Variant (Admin/Vendor)
```http
POST /api/v1/products/{id}/variants
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Size: Large, Color: Red",
  "sku": "LAP-001-L-RED",
  "price": 1099.99,
  "attributes": {
    "size": "L",
    "color": "red"
  }
}
```

#### Bulk Import Products (Admin/Vendor)
```http
POST /api/v1/products/bulk-import
Authorization: Bearer {access_token}
Content-Type: multipart/form-data

file: products.csv
```

**CSV Format:**
```csv
name,description,price,sku,quantity,is_active,low_stock_threshold
Product 1,Description 1,99.99,SKU-001,50,true,10
Product 2,Description 2,149.99,SKU-002,30,true,5
```

#### Search Products (Public)
```http
GET /api/v1/products/search?q=laptop&per_page=15
```

### Order Endpoints

#### List Orders
```http
GET /api/v1/orders?page=1&per_page=15&status=pending
Authorization: Bearer {access_token}
```

#### Get Order Details
```http
GET /api/v1/orders/{id}
Authorization: Bearer {access_token}
```

#### Create Order (Customer)
```http
POST /api/v1/orders
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    },
    {
      "product_id": 2,
      "variant_id": 5,
      "quantity": 1
    }
  ],
  "shipping_address": "123 Main St, City, State 12345",
  "billing_address": "123 Main St, City, State 12345",
  "notes": "Please deliver after 5 PM",
  "tax_rate": 0.1,
  "shipping": 10
}
```

#### Confirm Order (Admin)
```http
POST /api/v1/orders/{id}/confirm
Authorization: Bearer {access_token}
```

#### Update Order Status (Admin)
```http
PUT /api/v1/orders/{id}/status
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "status": "shipped"
}
```

**Valid statuses:** `pending`, `processing`, `shipped`, `delivered`, `cancelled`

#### Cancel Order (Customer/Admin)
```http
POST /api/v1/orders/{id}/cancel
Authorization: Bearer {access_token}
```

## Database Schema

### Key Tables

**products**
- `id`, `vendor_id`, `name`, `slug`, `description`, `base_price`, `sku`, `is_active`, `low_stock_threshold`
- Indexes: `vendor_id`, `slug`, `sku`, `is_active`, `created_at`

**product_variants**
- `id`, `product_id`, `name`, `sku`, `price`, `attributes` (JSON)
- Indexes: `product_id`, `sku`

**inventory**
- `id`, `product_id`, `product_variant_id`, `quantity`, `reserved_quantity`, `available_quantity` (computed)
- Indexes: `product_id`, `product_variant_id`, `available_quantity`

**orders**
- `id`, `order_number`, `customer_id`, `status`, `subtotal`, `tax`, `shipping`, `total`, timestamps
- Indexes: `order_number`, `customer_id`, `status`, `created_at`

**order_items**
- `id`, `order_id`, `product_id`, `product_variant_id`, `product_name`, `variant_name`, `price`, `quantity`, `subtotal`
- Indexes: `order_id`, `product_id`

## Performance Optimization

### Query Optimization
- **Eager Loading**: Prevent N+1 queries using `with()`
- **Indexed Fields**: All frequently queried fields are indexed
- **Pagination**: All list endpoints support pagination
- **Selective Loading**: Only load required relationships

### Database Sharding Strategy

For horizontal scalability, implement the following sharding approach:

#### 1. **Customer-Based Sharding (Recommended)**

Distribute data across multiple database servers based on customer ID:

```
Shard 1: Customers 1-100,000
Shard 2: Customers 100,001-200,000
Shard 3: Customers 200,001-300,000
```

**Benefits:**
- Orders and related data stay together
- Simple routing based on customer_id
- Easy to implement with Laravel's multiple database connections

**Implementation:**
```php
// config/database.php
'connections' => [
    'shard_1' => ['host' => '10.0.1.1', ...],
    'shard_2' => ['host' => '10.0.1.2', ...],
    'shard_3' => ['host' => '10.0.1.3', ...],
],

// app/Services/ShardingService.php
public function getShardForCustomer(int $customerId): string
{
    $shardNumber = ($customerId % 3) + 1;
    return "shard_{$shardNumber}";
}

// Usage in repositories
$connection = $this->shardingService->getShardForCustomer($customerId);
Order::on($connection)->where('customer_id', $customerId)->get();
```

#### 2. **Product Catalog Sharding**

Keep product catalog in a separate master database (unsharded) since:
- Products are shared across all customers
- Vendors need consistent product data
- Search operations need unified product index

#### 3. **Caching Strategy**
```php
// Cache frequently accessed products
Cache::remember("product:{$id}", 3600, fn() => Product::find($id));

// Cache inventory counts
Cache::remember("inventory:{$productId}", 300, fn() => 
    Inventory::where('product_id', $productId)->first()
);
```

#### 4. **Read Replicas**
- Setup read replicas for each shard
- Route all SELECT queries to replicas
- Master handles INSERT/UPDATE/DELETE

## Queue Jobs

### Available Jobs

1. **CheckLowStockJob**: Monitors inventory and sends alerts
2. **GenerateInvoiceJob**: Creates PDF invoices for orders
3. **SendOrderEmailJob**: Sends order status emails

### Running Workers
```bash
# Single worker
php artisan queue:work

# Multiple workers with supervisor
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=8
```

## Testing

### Run All Tests
```bash
php artisan test
```

### Run Feature Tests
```bash
php artisan test --testsuite=Feature
```

### Run Unit Tests
```bash
php artisan test --testsuite=Unit
```

### Test Coverage
- Authentication (register, login, logout, refresh)
- Product CRUD operations
- Inventory management
- Order creation and lifecycle
- Cancellation and rollback
- Role-based access control

## Security Considerations

1. **JWT Token Security**
   - Tokens expire after 1 hour
   - Refresh tokens valid for 7 days
   - Tokens stored in database can be revoked

2. **Role-Based Access**
   - Admins: Full system access
   - Vendors: Manage own products and view related orders
   - Customers: Create orders, view own orders

3. **Input Validation**
   - All inputs validated using Laravel's validation
   - SQL injection prevented by Eloquent ORM
   - CSRF protection on state-changing operations

4. **Database Transactions**
   - All critical operations wrapped in transactions
   - Ensures data consistency on failures

## Error Handling

All API responses follow consistent format:

**Success Response:**
```json
{
  "message": "Operation successful",
  "data": { ... }
}
```

**Error Response:**
```json
{
  "error": "Error Type",
  "message": "Detailed error message",
  "messages": { ... }
}
```

**HTTP Status Codes:**
- `200`: Success
- `201`: Created
- `400`: Bad Request
- `401`: Unauthorized
- `403`: Forbidden
- `404`: Not Found
- `422`: Validation Error
- `500`: Server Error

## Monitoring & Logging

All critical operations are logged:
- Low stock alerts
- Order status changes
- Invoice generation
- Email notifications

View logs:
```bash
tail -f storage/logs/laravel.log
```

## Environment Variables Documentation

### Required Configuration

Create a `.env` file in the project root with the following variables:

```env
# App Configuration
APP_NAME="E-Commerce Order Management"
APP_ENV=local
APP_KEY=base64:xxxxxxxxxxxxx
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=root
DB_PASSWORD=

# JWT Configuration (IMPORTANT)
JWT_SECRET=your-super-secret-jwt-key-generate-with-php-artisan-jwt:secret
JWT_REFRESH_SECRET=your-super-secret-refresh-token-key
JWT_ALGORITHM=HS256
JWT_EXPIRATION_MINUTES=60
JWT_REFRESH_EXPIRATION_DAYS=7

# Queue Configuration
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=noreply@ecommerce.local
MAIL_FROM_NAME="${APP_NAME}"

# Cache Configuration
CACHE_DRIVER=redis
SESSION_DRIVER=file

# Session
SESSION_LIFETIME=120
SESSION_SECURE_COOKIES=false

# Logging
LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

# API Documentation
SCRIBE_AUTH_KEY=your-jwt-token-for-testing
```

### Environment Variables Explanation

| Variable | Type | Description | Example |
|----------|------|-------------|---------|
| `APP_KEY` | string | Laravel application encryption key | Auto-generated by `php artisan key:generate` |
| `DB_DATABASE` | string | MySQL database name | `ecommerce` |
| `DB_USERNAME` | string | MySQL user | `root` |
| `DB_PASSWORD` | string | MySQL password | Empty or your password |
| `JWT_SECRET` | string | Secret key for JWT signing | Generated random string |
| `JWT_EXPIRATION_MINUTES` | integer | Access token lifetime | `60` (1 hour) |
| `JWT_REFRESH_EXPIRATION_DAYS` | integer | Refresh token lifetime | `7` (1 week) |
| `QUEUE_CONNECTION` | string | Queue driver (redis/sync/database) | `redis` |
| `REDIS_HOST` | string | Redis server host | `127.0.0.1` |
| `MAIL_HOST` | string | SMTP server host | `mailhog` (for development) |

## API Authentication Guide

### Overview

The API uses **JWT (JSON Web Token)** authentication via Bearer tokens. All protected endpoints require a valid JWT token in the `Authorization` header.

### Authentication Flow

#### 1. **Register New User**
```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "SecurePassword123!",
    "password_confirmation": "SecurePassword123!",
    "role": "customer"
  }'
```

**Response:**
```json
{
  "message": "Registration successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "customer"
    }
  }
}
```

#### 2. **Login to Get Tokens**
```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "SecurePassword123!"
  }'
```

**Response:**
```json
{
  "message": "Login successful",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "customer"
    }
  }
}
```

#### 3. **Use Access Token for Protected Endpoints**

Include the token in the `Authorization` header:

```bash
curl -X GET http://127.0.0.1:8000/api/v1/auth/me \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
```

#### 4. **Refresh Expired Token**

When access token expires (default: 1 hour), use the refresh token:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/refresh \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
  }'
```

**Response:**
```json
{
  "message": "Token refreshed successfully",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

#### 5. **Logout**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
```

### Token Details

- **Type**: JWT (HS256)
- **Access Token Lifetime**: 1 hour (3600 seconds)
- **Refresh Token Lifetime**: 7 days
- **Storage**: Tokens NOT stored in cookies (stateless)
- **Revocation**: Logout invalidates tokens immediately

### Common Authentication Errors

| Error | Status | Solution |
|-------|--------|----------|
| `Unauthenticated` | 401 | Token missing or invalid. Include valid token in `Authorization: Bearer {token}` |
| `Token has expired` | 401 | Use refresh token to get new access token |
| `Invalid credentials` | 401 | Check email/password combination |
| `Insufficient permissions` | 403 | Your role doesn't have access to this endpoint |

### Role-Based Access

| Role | Permissions |
|------|-------------|
| **customer** | View products, create orders, view own orders, cancel own orders |
| **vendor** | All customer permissions + create/edit/delete own products, bulk import |
| **admin** | All permissions across system, confirm orders, update order status |

### API Documentation UI

Interactive API documentation with try-it-out functionality:

**URL**: `http://127.0.0.1:8000/docs`

Features:
- Try API endpoints directly from the browser
- Auto-populated Bearer token field
- Request/response examples in multiple languages
- OpenAPI specification available at `/docs.openapi`
- Postman collection available at `/docs.postman`

### Generating API Documentation with Scribe

The project uses **Scribe** for automatic API documentation generation from PHPDoc comments and route definitions.

#### Generate Documentation

```bash
# Generate all documentation (Blade views, OpenAPI spec, and Postman collection)
php artisan scribe:generate
```

This command will:
1. Parse all API controllers for documentation comments
2. Extract route information and middleware
3. Generate interactive HTML documentation
4. Create OpenAPI 3.0 specification
5. Generate Postman collection for testing

#### Output Files Generated

After running the generation command, the following files are created:

| File | Location | Purpose |
|------|----------|---------|
| Blade views | `resources/views/scribe/` | Interactive HTML documentation |
| OpenAPI spec | `storage/app/private/scribe/openapi.yaml` | API specification in YAML format |
| Postman collection | `storage/app/private/scribe/collection.json` | Import into Postman for API testing |

#### View Generated Documentation

Once generated, access the docs at:

```
http://127.0.0.1:8000/docs
```

#### Scribe Configuration

Configuration is in `config/scribe.php`:

```php
// Authentication settings
'auth' => [
    'enabled' => true,                    // Enable authentication docs
    'default' => true,                    // Require auth by default
    'in' => AuthIn::BEARER->value,        // Bearer token authentication
    'name' => 'Authorization',            // Header name
    'placeholder' => '{JWT_TOKEN}',       // Placeholder in docs
],

// Documentation type
'type' => 'external_laravel',             // Generate Blade views with external UI

// Theme for UI
'theme' => 'rapidoc',                     // RapiDoc or other supported themes

// Try-it-out feature
'try_it_out' => [
    'enabled' => true,                    // Enable "Try It Out" button
    'base_url' => null,                   // Use same as displayed URL
],
```

#### Adding Documentation to Endpoints

Use PHPDoc comments to document your endpoints:

```php
<?php

namespace App\Http\Controllers\Api\V1;

class ProductController extends Controller
{
    /**
     * List all products
     * 
     * Get a paginated list of all available products with filtering and search.
     *
     * @queryParam page int The page number. Example: 1
     * @queryParam per_page int Items per page. Example: 15
     * @queryParam search string Search products by name. Example: laptop
     * @queryParam min_price float Minimum price filter. Example: 100
     * @queryParam max_price float Maximum price filter. Example: 1000
     *
     * @response 200 {
     *   "message": "Products retrieved successfully",
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Laptop",
     *       "base_price": 999.99,
     *       "sku": "LAP-001"
     *     }
     *   ],
     *   "meta": {
     *     "pagination": {
     *       "current_page": 1,
     *       "per_page": 15,
     *       "total": 50
     *     }
     *   }
     * }
     */
    public function index(Request $request)
    {
        // Implementation
    }

    /**
     * Create a new product
     * 
     * Create a new product with inventory. Only admins and vendors can create products.
     *
     * @authenticated
     * @bodyParam name string required The product name. Example: Laptop Computer
     * @bodyParam description string Product description. Example: High-performance laptop
     * @bodyParam base_price float required Product price. Example: 999.99
     * @bodyParam sku string required Stock keeping unit. Example: LAP-001
     * @bodyParam is_active boolean Product status. Example: true
     * @bodyParam low_stock_threshold int Low stock alert threshold. Example: 10
     *
     * @response 201 {
     *   "message": "Product created successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "Laptop Computer",
     *     "base_price": 999.99,
     *     "sku": "LAP-001"
     *   }
     * }
     *
     * @response 401 {
     *   "error": "Unauthenticated",
     *   "message": "Token is invalid or expired"
     * }
     *
     * @response 403 {
     *   "error": "Forbidden",
     *   "message": "You do not have permission to create products"
     * }
     */
    public function store(StoreProductRequest $request)
    {
        // Implementation
    }
}
```

#### Scribe PHPDoc Tags

Common tags used in documentation:

| Tag | Usage | Example |
|-----|-------|---------|
| `@authenticated` | Mark endpoint as requiring authentication | `@authenticated` |
| `@unauthenticated` | Mark endpoint as public (no auth required) | `@unauthenticated` |
| `@queryParam` | Document URL query parameters | `@queryParam page int Page number. Example: 1` |
| `@bodyParam` | Document request body parameters | `@bodyParam name string required User name. Example: John` |
| `@response` | Document response examples | `@response 200 { "status": "success" }` |
| `@responseFile` | Link to response file | `@responseFile storage/responses/success.json` |
| `@group` | Group related endpoints | `@group Products` |

#### Regenerate Documentation

When you update endpoint documentation:

```bash
# Regenerate documentation after code changes
php artisan scribe:generate

# Force regeneration (overwrite existing)
php artisan scribe:generate --force
```

#### Export for External Tools

**Export OpenAPI Specification:**
```bash
# Access the OpenAPI spec at:
curl http://127.0.0.1:8000/docs.openapi > openapi.yaml
```

**Export Postman Collection:**
```bash
# Access the Postman collection at:
curl http://127.0.0.1:8000/docs.postman > collection.json
```

Then import `collection.json` into Postman to test all endpoints with proper authentication headers.

## Testing Instructions

### Running Tests

#### Run All Tests
```bash
php artisan test
```

#### Run Specific Test Suite
```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit
```

#### Run Tests with Coverage
```bash
php artisan test --coverage
```

#### Run Specific Test File
```bash
php artisan test tests/Feature/AuthTest.php
```

#### Run Tests with Verbose Output
```bash
php artisan test --verbose
```

### Test Categories

#### Authentication Tests
- User registration with validation
- Login with correct/incorrect credentials
- Token refresh functionality
- Logout and token revocation
- JWT token expiration

#### Product Tests
- List products with pagination
- Search products by name and filters
- Create product (admin/vendor only)
- Update product details
- Delete product with cascading
- Product variant creation
- Inventory management
- Bulk import from CSV

#### Order Tests
- Create order with multiple items
- Order status workflow transitions
- Inventory deduction on order confirmation
- Order cancellation with inventory rollback
- Admin order confirmation
- Invoice generation
- Email notification dispatch

#### Authorization Tests
- Role-based access control
- Admin-only endpoints
- Vendor-specific product management
- Customer order isolation

### Creating New Tests

Example test file: `tests/Feature/OrderTest.php`

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;

class OrderTest extends TestCase
{
    public function test_customer_can_create_order()
    {
        $user = User::factory()->create(['role' => 'customer']);
        
        $response = $this->actingAs($user)
            ->postJson('/api/v1/orders', [
                'items' => [
                    ['product_id' => 1, 'quantity' => 2]
                ],
                'shipping_address' => '123 Main St',
                'tax_rate' => 0.1,
                'shipping' => 10
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['data' => ['id', 'order_number']]);
    }
}
```

### Database Seeding for Tests

The project includes factories for testing:

```bash
# Seed database with test data
php artisan db:seed --class=DatabaseSeeder

# Seed specific tables
php artisan db:seed --class=ProductSeeder
php artisan db:seed --class=UserSeeder
```

### Running Queue Tests

```bash
# Run queue jobs synchronously during tests
php artisan test --env=testing
```

The test environment automatically uses the `sync` queue driver.

## Step-by-Step Local Setup Instructions

### Step 1: Clone Repository and Install Dependencies

```bash
# Clone the repository
git clone https://github.com/alshahriar042/ecom-product.git
cd test-project

# Install PHP dependencies
composer install

# Install Node dependencies (for Vite)
npm install
```

### Step 2: Generate Application Key

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### Step 3: Database Setup

```bash
# Create MySQL database
mysql -u root -p
CREATE DATABASE ecommerce;
EXIT;

# Run migrations
php artisan migrate

# Seed database with test data (optional)
php artisan db:seed
```

### Step 4: Configure JWT Keys

```bash
# Generate JWT secrets
php artisan jwt:secret

# Update .env with generated keys
# The command above automatically updates JWT_SECRET in .env
```

### Step 5: Build Frontend Assets

```bash
# Development build
npm run dev

# Production build
npm run build
```

### Step 6: Start Required Services

**Terminal 1 - Laravel Development Server:**
```bash
php artisan serve
# Runs on http://127.0.0.1:8000
```

**Terminal 2 - Queue Worker:**
```bash
php artisan queue:work
# Processes background jobs (emails, PDFs, notifications)
```

**Terminal 3 - Vite Dev Server (Optional, for frontend):**
```bash
npm run dev
# Enables hot module reload for assets
```

**Terminal 4 - Redis Server (if using Redis):**
```bash
redis-server
# For queue and cache drivers
```

### Step 7: Verify Installation

```bash
# Check API health
curl http://127.0.0.1:8000/api/v1/products

# View API documentation
# Open http://127.0.0.1:8000/docs in your browser
```

### Step 8: Create Test User

```bash
# Use Laravel Tinker to create a test user
php artisan tinker

# In the tinker shell:
>>> User::factory()->create(['email' => 'test@example.com', 'password' => bcrypt('password'), 'role' => 'customer'])
>>> exit
```

### Troubleshooting Setup

**Issue: "php: command not found"**
- Add PHP to your PATH environment variable
- Or use full path: `/usr/local/bin/php artisan serve`

**Issue: "SQLSTATE[HY000]: General error: 1030 Got error..."**
- Increase MySQL memory limits
- Check disk space availability

**Issue: "Class not found" errors**
- Run `composer dump-autoload`
- Clear cache: `php artisan cache:clear`

**Issue: Port 8000 already in use**
- Use different port: `php artisan serve --port=8001`
- Or kill process: `lsof -ti:8000 | xargs kill -9`

## License

This project is proprietary and confidential.

---

## Project Maintainer

**Name:** Md. Al-Shahriar  
**Email:** alshahriar042@gmail.com  
**GitHub Profile:** [@alshahriar042](https://github.com/alshahriar042)

For questions, issues, or contributions, please contact the maintainer via email or open an issue on GitHub.

---

*Last Updated: November 16, 2025*
