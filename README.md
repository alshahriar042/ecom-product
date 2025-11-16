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

## License

This project is proprietary and confidential.


Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# ecom-product
