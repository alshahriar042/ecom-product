# Installation & Setup Checklist

## ✅ Pre-Installation Verification

- [ ] PHP 8.2+ installed (`php -v`)
- [ ] Composer installed (`composer -V`)
- [ ] MySQL/PostgreSQL installed
- [ ] Redis installed (optional, for queues)
- [ ] Git installed

## 📦 Installation Steps

### 1. Initial Setup
- [ ] Clone/Download project
- [ ] Run `composer install`
- [ ] Copy `.env.example` to `.env`
- [ ] Run `php artisan key:generate`

### 2. Database Configuration
- [ ] Create database: `CREATE DATABASE ecommerce;`
- [ ] Update `.env` with database credentials:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=ecommerce
  DB_USERNAME=root
  DB_PASSWORD=
  ```

### 3. JWT Configuration
- [ ] Generate JWT secrets (use random 32-character strings):
  ```env
  JWT_SECRET=base64:YOUR_RANDOM_32_CHAR_SECRET
  JWT_REFRESH_SECRET=base64:YOUR_ANOTHER_32_CHAR_SECRET
  ```
- [ ] Set token expiry times:
  ```env
  JWT_ACCESS_TOKEN_EXPIRY=3600
  JWT_REFRESH_TOKEN_EXPIRY=604800
  ```

### 4. Queue & Cache Configuration
- [ ] Set queue connection:
  ```env
  QUEUE_CONNECTION=database
  ```
  (Use `redis` for production)
- [ ] Set cache driver:
  ```env
  CACHE_STORE=file
  ```
  (Use `redis` for production)

### 5. Mail Configuration
- [ ] Configure mail settings:
  ```env
  MAIL_MAILER=smtp
  MAIL_HOST=mailhog
  MAIL_PORT=1025
  MAIL_USERNAME=null
  MAIL_PASSWORD=null
  MAIL_FROM_ADDRESS=noreply@example.com
  ```

### 6. Run Migrations
- [ ] Run migrations: `php artisan migrate`
- [ ] Seed database: `php artisan db:seed`
- [ ] Create storage link: `php artisan storage:link`

### 7. Install Additional Dependencies
- [ ] Run: `composer require firebase/php-jwt`
- [ ] Run: `composer require barryvdh/laravel-dompdf`

### 8. Start Services
- [ ] Start queue worker: `php artisan queue:work`
- [ ] Start development server: `php artisan serve`

## 🧪 Testing Installation

### 1. Test API Health
- [ ] Visit: `http://localhost:8000/up`
- [ ] Should return 200 OK

### 2. Test Registration
```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "customer"
  }'
```
- [ ] Should return 201 with access_token

### 3. Test Login with Seeded Data
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "customer@example.com",
    "password": "password123"
  }'
```
- [ ] Should return 200 with access_token
- [ ] Save access_token for next tests

### 4. Test Product Listing (Public)
```bash
curl -X GET http://localhost:8000/api/v1/products
```
- [ ] Should return 200 with product list
- [ ] Should have 5 products from seeder

### 5. Test Authenticated Endpoint
```bash
curl -X GET http://localhost:8000/api/v1/auth/me \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```
- [ ] Should return 200 with user data

### 6. Test Product Creation (Vendor)
Login as vendor first:
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "vendor@example.com",
    "password": "password123"
  }'
```

Then create product:
```bash
curl -X POST http://localhost:8000/api/v1/products \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer VENDOR_ACCESS_TOKEN" \
  -d '{
    "name": "Test Product",
    "description": "Test description",
    "base_price": 99.99,
    "sku": "TEST-001",
    "is_active": true
  }'
```
- [ ] Should return 201 with product data

### 7. Test Order Creation (Customer)
Login as customer and create order:
```bash
curl -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer CUSTOMER_ACCESS_TOKEN" \
  -d '{
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ],
    "shipping_address": "123 Main St",
    "tax_rate": 0.1,
    "shipping": 10
  }'
```
- [ ] Should return 201 with order data
- [ ] Check inventory was reserved

### 8. Run Automated Tests
- [ ] Run: `php artisan test`
- [ ] All tests should pass
- [ ] Check test coverage report

## 🔍 Post-Installation Checks

### Database
- [ ] Check all tables exist: `php artisan db:show`
- [ ] Verify seeded data in database
- [ ] Check indexes are created

### Files & Permissions
- [ ] `storage/` directory writable
- [ ] `bootstrap/cache/` directory writable
- [ ] Log files being created in `storage/logs/`

### Queue Workers
- [ ] Check worker is running
- [ ] Test job by triggering low stock alert
- [ ] Check logs for job processing

### Email
- [ ] Check mail configuration
- [ ] Test email sending (create an order)
- [ ] Verify email templates render correctly

## 🐛 Troubleshooting

### Issue: Migration fails
**Solution:**
```bash
php artisan migrate:fresh
php artisan db:seed
```

### Issue: Queue not processing
**Solution:**
```bash
php artisan queue:restart
php artisan queue:work --tries=3
```

### Issue: 500 Error on API calls
**Solution:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
chmod -R 775 storage bootstrap/cache
```

### Issue: JWT errors
**Solution:**
- Verify JWT secrets are set in `.env`
- Check secrets are base64 encoded
- Regenerate secrets if needed

### Issue: Database connection failed
**Solution:**
- Verify database exists
- Check credentials in `.env`
- Ensure MySQL/PostgreSQL is running
- Run: `php artisan config:clear`

## 📊 Verification Commands

```bash
# Check Laravel version
php artisan --version

# List all routes
php artisan route:list

# Check environment configuration
php artisan about

# Verify database connection
php artisan db:show

# Check migrations status
php artisan migrate:status

# List all jobs
php artisan queue:monitor

# Clear all caches
php artisan optimize:clear
```

## ✨ Success Indicators

Your installation is successful when:
- [x] All migrations run without errors
- [x] Seeder creates test users and products
- [x] API returns proper JSON responses
- [x] Authentication works (register, login, refresh)
- [x] CRUD operations work for products and orders
- [x] Role-based access control functions correctly
- [x] Queue jobs process successfully
- [x] All automated tests pass
- [x] Log files show no errors

## 📞 Support

If you encounter issues:
1. Check `storage/logs/laravel.log` for errors
2. Verify all environment variables are set
3. Ensure all dependencies are installed
4. Review the README.md for detailed documentation

## 🎉 Next Steps

After successful installation:
1. [ ] Review API documentation in README.md
2. [ ] Import Postman collection from API_TESTING.md
3. [ ] Test all endpoints with different roles
4. [ ] Review security considerations
5. [ ] Plan production deployment using DEPLOYMENT.md
6. [ ] Set up monitoring and logging
7. [ ] Configure backups

---

**Installation Complete! 🚀**

You now have a fully functional e-commerce order management system ready for development or deployment.
