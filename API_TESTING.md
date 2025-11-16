# API Testing Guide

## Postman Collection Setup

### Base URL
```
http://localhost:8000/api/v1
```

### Environment Variables
Create these variables in Postman:
- `base_url`: `http://localhost:8000/api/v1`
- `access_token`: (will be set automatically after login)
- `refresh_token`: (will be set automatically after login)

## Test Flow

### 1. Register a New User

```javascript
// POST {{base_url}}/auth/register
{
  "name": "Admin User",
  "email": "admin@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "admin"
}

// Test Script (save tokens)
pm.test("Registration successful", function () {
    pm.response.to.have.status(201);
    var jsonData = pm.response.json();
    pm.environment.set("access_token", jsonData.data.access_token);
    pm.environment.set("refresh_token", jsonData.data.refresh_token);
});
```

### 2. Login

```javascript
// POST {{base_url}}/auth/login
{
  "email": "admin@example.com",
  "password": "password123"
}

// Test Script
pm.test("Login successful", function () {
    pm.response.to.have.status(200);
    var jsonData = pm.response.json();
    pm.environment.set("access_token", jsonData.data.access_token);
    pm.environment.set("refresh_token", jsonData.data.refresh_token);
});
```

### 3. Create a Product

```javascript
// POST {{base_url}}/products
// Headers: Authorization: Bearer {{access_token}}
{
  "name": "Test Product",
  "description": "This is a test product",
  "base_price": 99.99,
  "sku": "TEST-001",
  "is_active": true,
  "low_stock_threshold": 10
}

// Test Script (save product_id)
pm.test("Product created", function () {
    pm.response.to.have.status(201);
    var jsonData = pm.response.json();
    pm.environment.set("product_id", jsonData.data.id);
});
```

### 4. Update Inventory

```javascript
// POST {{base_url}}/products/{{product_id}}/inventory
// Headers: Authorization: Bearer {{access_token}}
{
  "quantity": 100
}
```

### 5. Create an Order

```javascript
// POST {{base_url}}/orders
// Headers: Authorization: Bearer {{access_token}}
{
  "items": [
    {
      "product_id": {{product_id}},
      "quantity": 2
    }
  ],
  "shipping_address": "123 Main St, City, State 12345",
  "billing_address": "123 Main St, City, State 12345",
  "tax_rate": 0.1,
  "shipping": 10
}

// Test Script (save order_id)
pm.test("Order created", function () {
    pm.response.to.have.status(201);
    var jsonData = pm.response.json();
    pm.environment.set("order_id", jsonData.data.id);
});
```

### 6. Confirm Order (Admin only)

```javascript
// POST {{base_url}}/orders/{{order_id}}/confirm
// Headers: Authorization: Bearer {{access_token}}
```

### 7. Update Order Status

```javascript
// PUT {{base_url}}/orders/{{order_id}}/status
// Headers: Authorization: Bearer {{access_token}}
{
  "status": "shipped"
}
```

## Common Test Scripts

### Check Response Status
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});
```

### Validate Response Structure
```javascript
pm.test("Response has required fields", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property('data');
    pm.expect(jsonData).to.have.property('message');
});
```

### Check Pagination
```javascript
pm.test("Pagination metadata exists", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.meta).to.have.property('current_page');
    pm.expect(jsonData.meta).to.have.property('total');
});
```

## Testing Different Roles

### Create Vendor User
```json
{
  "name": "Vendor User",
  "email": "vendor@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "vendor"
}
```

### Create Customer User
```json
{
  "name": "Customer User",
  "email": "customer@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "customer"
}
```

## Error Testing

### Unauthorized Access
```javascript
// Try accessing protected route without token
// Should return 401
```

### Forbidden Access
```javascript
// Try customer creating a product
// Should return 403
```

### Validation Errors
```javascript
// Send incomplete data
// Should return 422 with error messages
```

## Performance Testing

### Load Test Scenarios
1. List products with 1000 concurrent users
2. Create orders with 500 concurrent users
3. Search products with various queries

Use tools like Apache JMeter or Artillery for load testing.
