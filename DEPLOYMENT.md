# Deployment Guide

## Server Requirements

- PHP 8.2 or higher
- MySQL 8.0+ or PostgreSQL 13+
- Redis 6.0+
- Composer 2.x
- Nginx or Apache
- SSL Certificate (Let's Encrypt recommended)

## Deployment Steps

### 1. Server Setup (Ubuntu 22.04)

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP 8.2 and extensions
sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-xml php8.2-mbstring \
php8.2-curl php8.2-zip php8.2-gd php8.2-redis php8.2-bcmath

# Install MySQL
sudo apt install -y mysql-server
sudo mysql_secure_installation

# Install Redis
sudo apt install -y redis-server
sudo systemctl enable redis-server

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Nginx
sudo apt install -y nginx
sudo systemctl enable nginx
```

### 2. Create Database

```bash
sudo mysql -u root -p

CREATE DATABASE ecommerce;
CREATE USER 'ecommerce_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON ecommerce.* TO 'ecommerce_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Deploy Application

```bash
# Clone repository
cd /var/www
git clone https://github.com/your-repo/ecommerce-api.git
cd ecommerce-api

# Install dependencies
composer install --no-dev --optimize-autoloader

# Set permissions
sudo chown -R www-data:www-data /var/www/ecommerce-api
sudo chmod -R 755 /var/www/ecommerce-api
sudo chmod -R 775 storage bootstrap/cache

# Configure environment
cp .env.example .env
php artisan key:generate

# Edit .env file
nano .env
```

### 4. Configure Environment (.env)

```env
APP_NAME="E-Commerce API"
APP_ENV=production
APP_KEY=base64:GENERATED_KEY
APP_DEBUG=false
APP_URL=https://api.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=ecommerce_user
DB_PASSWORD=secure_password

JWT_SECRET=base64:GENERATE_SECURE_KEY_32_CHARS
JWT_REFRESH_SECRET=base64:GENERATE_ANOTHER_SECURE_KEY_32_CHARS

QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"

CACHE_STORE=redis
SESSION_DRIVER=redis
```

### 5. Run Migrations and Seeders

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Configure Nginx

Create `/etc/nginx/sites-available/ecommerce-api`:

```nginx
server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/ecommerce-api/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/ecommerce-api /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### 7. Setup SSL with Let's Encrypt

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d api.yourdomain.com
```

### 8. Setup Queue Workers with Supervisor

Create `/etc/supervisor/conf.d/laravel-worker.conf`:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/ecommerce-api/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=8
redirect_stderr=true
stdout_logfile=/var/www/ecommerce-api/storage/logs/worker.log
stopwaitsecs=3600
```

Start supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-worker:*
```

### 9. Setup Cron Jobs

```bash
sudo crontab -e -u www-data

# Add this line
* * * * * cd /var/www/ecommerce-api && php artisan schedule:run >> /dev/null 2>&1
```

### 10. Firewall Configuration

```bash
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp
sudo ufw enable
```

## Monitoring & Maintenance

### Log Monitoring

```bash
# Application logs
tail -f /var/www/ecommerce-api/storage/logs/laravel.log

# Nginx access logs
tail -f /var/log/nginx/access.log

# Nginx error logs
tail -f /var/log/nginx/error.log

# Worker logs
tail -f /var/www/ecommerce-api/storage/logs/worker.log
```

### Database Backup

Create `/usr/local/bin/backup-db.sh`:

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/mysql"
mkdir -p $BACKUP_DIR

mysqldump -u ecommerce_user -p'secure_password' ecommerce | gzip > $BACKUP_DIR/ecommerce_$DATE.sql.gz

# Keep only last 7 days of backups
find $BACKUP_DIR -name "ecommerce_*.sql.gz" -mtime +7 -delete
```

Add to crontab:
```bash
0 2 * * * /usr/local/bin/backup-db.sh
```

### Health Checks

```bash
# Check application status
curl https://api.yourdomain.com/up

# Check queue workers
sudo supervisorctl status laravel-worker:*

# Check Redis
redis-cli ping

# Check MySQL
sudo systemctl status mysql
```

## Zero-Downtime Deployment

### Using Deployer or Envoyer

1. Install Deployer:
```bash
composer global require deployer/deployer
```

2. Create `deploy.php`:
```php
<?php
namespace Deployer;

require 'recipe/laravel.php';

set('application', 'ecommerce-api');
set('repository', 'git@github.com:your-repo/ecommerce-api.git');

host('production')
    ->hostname('api.yourdomain.com')
    ->user('deployer')
    ->set('deploy_path', '/var/www/ecommerce-api');

task('deploy', [
    'deploy:prepare',
    'deploy:vendors',
    'artisan:migrate',
    'artisan:config:cache',
    'artisan:route:cache',
    'artisan:view:cache',
    'deploy:publish',
]);
```

3. Deploy:
```bash
dep deploy production
```

## Scaling Strategies

### 1. Database Read Replicas

Configure read replicas in `config/database.php`:

```php
'mysql' => [
    'read' => [
        'host' => ['192.168.1.1', '192.168.1.2'],
    ],
    'write' => [
        'host' => ['192.168.1.3'],
    ],
    'driver' => 'mysql',
    // ...
],
```

### 2. Load Balancing

Setup Nginx as load balancer:

```nginx
upstream api_backend {
    server 10.0.1.1:80;
    server 10.0.1.2:80;
    server 10.0.1.3:80;
}

server {
    listen 80;
    server_name api.yourdomain.com;

    location / {
        proxy_pass http://api_backend;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }
}
```

### 3. Redis Cluster

For high availability, setup Redis Sentinel or Cluster mode.

### 4. CDN Integration

Use CloudFlare or AWS CloudFront for static assets and API caching.

## Rollback Procedure

```bash
# Using Deployer
dep rollback production

# Manual rollback
cd /var/www/ecommerce-api
ln -nfs releases/previous current
php artisan config:clear
php artisan cache:clear
sudo systemctl reload php8.2-fpm
```

## Security Hardening

1. **Disable PHP functions** in `php.ini`:
```ini
disable_functions = exec,passthru,shell_exec,system,proc_open,popen
```

2. **Enable ModSecurity** (Web Application Firewall)

3. **Setup fail2ban** for SSH and HTTP protection

4. **Regular security updates**:
```bash
sudo apt update && sudo apt upgrade -y
```

5. **Enable Laravel's security headers** in middleware

## Performance Optimization

1. **Enable OPcache** in `php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
```

2. **Configure Redis persistence**:
```bash
sudo nano /etc/redis/redis.conf
# Set: save 900 1
```

3. **Optimize Composer autoloader**:
```bash
composer dump-autoload --optimize --classmap-authoritative
```

4. **Enable HTTP/2** in Nginx

## Troubleshooting

### Queue not processing
```bash
sudo supervisorctl restart laravel-worker:*
php artisan queue:restart
```

### 500 Internal Server Error
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
sudo chown -R www-data:www-data storage bootstrap/cache
```

### Database connection issues
```bash
php artisan config:clear
sudo systemctl restart mysql
```

## Support & Contact

For deployment support, contact: devops@yourdomain.com
