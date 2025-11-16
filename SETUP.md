# API Configuration Guide

## Required Environment Variables

Add the following to your `.env` file:

```env
# Application
APP_NAME="E-Commerce API"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=root
DB_PASSWORD=

# JWT Configuration (Generate secure keys)
JWT_SECRET=base64:GENERATE_A_SECURE_32_CHAR_KEY_HERE
JWT_REFRESH_SECRET=base64:GENERATE_ANOTHER_SECURE_32_CHAR_KEY
JWT_ACCESS_TOKEN_EXPIRY=3600
JWT_REFRESH_TOKEN_EXPIRY=604800

# Queue Configuration
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="noreply@ecommerce.com"
MAIL_FROM_NAME="${APP_NAME}"

# Cache
CACHE_STORE=redis
SESSION_DRIVER=redis

# Filesystem
FILESYSTEM_DISK=local
```

## Quick Setup Commands

```bash
# Install dependencies
composer install

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Create storage link
php artisan storage:link

# Start queue worker
php artisan queue:work &

# Start development server
php artisan serve
```

## Testing

```bash
# Copy test environment
cp .env .env.testing

# Update .env.testing with test database
DB_DATABASE=ecommerce_test

# Run tests
php artisan test
```

## Production Checklist

- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate secure JWT secrets
- [ ] Configure production database
- [ ] Set up Redis for cache and queues
- [ ] Configure mail server (SMTP/SendGrid/etc)
- [ ] Set up queue workers with Supervisor
- [ ] Enable HTTPS
- [ ] Set up database backups
- [ ] Configure logging and monitoring
