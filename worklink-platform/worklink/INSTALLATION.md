# WorkLink Platform - Installation Guide

## Quick Start

1. **Extract the ZIP file** to your web server directory
2. **Import the database** using the provided SQL file
3. **Configure database settings** in `backend/config.php`
4. **Set file permissions** for upload directories
5. **Access the platform** via your web browser

## Detailed Installation Steps

### Step 1: Server Requirements

Ensure your server meets these requirements:
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.3+)
- **Extensions**: PDO, PDO_MySQL, JSON, OpenSSL, mbstring, GD

### Step 2: Extract Files

Extract the `worklink-platform.zip` file to your web server's document root:
```bash
unzip worklink-platform.zip
cd worklink/
```

### Step 3: Database Setup

1. **Create Database**:
   ```sql
   CREATE DATABASE worklink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Import Schema and Data**:
   ```bash
   mysql -u your_username -p worklink < database/worklink_database.sql
   ```

3. **Verify Import**:
   ```sql
   USE worklink;
   SHOW TABLES;
   ```
   You should see: `categories`, `jobs`, `job_applications`, `messages`, `reviews`, `users`, `wallet_transactions`

### Step 4: Configuration

1. **Database Configuration**:
   Edit `backend/config.php`:
   ```php
   define('DB_HOST', 'localhost');        // Your database host
   define('DB_NAME', 'worklink');         // Database name
   define('DB_USER', 'your_username');    // Database username
   define('DB_PASS', 'your_password');    // Database password
   ```

2. **Security Configuration**:
   ```php
   define('JWT_SECRET', 'your_secure_random_string_here');
   define('UPLOAD_PATH', 'assets/uploads/');
   ```

3. **Generate JWT Secret**:
   ```bash
   # Generate a secure random string
   openssl rand -base64 32
   ```

### Step 5: File Permissions

Set proper permissions for upload directories:
```bash
mkdir -p assets/uploads
chmod 755 assets/uploads
chown www-data:www-data assets/uploads  # For Apache
# OR
chown nginx:nginx assets/uploads        # For Nginx
```

### Step 6: Web Server Configuration

#### Apache Configuration

Create `.htaccess` in the root directory:
```apache
RewriteEngine On

# API Routes
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ backend/api/index.php [QSA,L]

# Security Headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"

# CORS Headers (adjust origin as needed)
Header always set Access-Control-Allow-Origin "*"
Header always set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"
Header always set Access-Control-Allow-Headers "Content-Type, Authorization"
```

#### Nginx Configuration

Add to your server block:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/worklink;
    index index.html;

    # API Routes
    location /api/ {
        try_files $uri $uri/ /backend/api/index.php?$query_string;
    }

    # PHP Processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Security Headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";

    # CORS Headers
    add_header Access-Control-Allow-Origin "*";
    add_header Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS";
    add_header Access-Control-Allow-Headers "Content-Type, Authorization";
}
```

### Step 7: Test Installation

1. **Run Test Script**:
   Navigate to: `http://your-domain.com/test_setup.php`
   
   This will verify:
   - Database connectivity
   - File permissions
   - PHP extensions
   - Configuration
   - Sample data

2. **Access the Platform**:
   - **Landing Page**: `http://your-domain.com/frontend/index.html`
   - **Admin Dashboard**: Login as admin and navigate to admin dashboard

### Step 8: Default Login Credentials

**Admin Account**:
- Email: `admin@worklink.com`
- Password: `password`

**Test Worker**:
- Email: `john.carpenter@email.com`
- Password: `password`

**Test Client**:
- Email: `client1@email.com`
- Password: `password`

⚠️ **Important**: Change these passwords immediately after installation!

## Post-Installation Setup

### 1. Security Hardening

1. **Change Default Passwords**:
   ```sql
   UPDATE users SET password = '$2y$10$new_hashed_password' WHERE email = 'admin@worklink.com';
   ```

2. **Update JWT Secret**:
   Generate a new secret key and update `backend/config.php`

3. **Remove Test Script**:
   ```bash
   rm test_setup.php
   ```

### 2. Production Configuration

1. **Error Reporting**:
   ```php
   // In backend/config.php
   define('DEBUG_MODE', false);
   ini_set('display_errors', 0);
   ```

2. **HTTPS Setup**:
   Configure SSL certificate and update all URLs to use HTTPS

3. **Database Optimization**:
   ```sql
   -- Add indexes for better performance
   CREATE INDEX idx_jobs_status ON jobs(status);
   CREATE INDEX idx_jobs_category ON jobs(category_id);
   CREATE INDEX idx_messages_conversation ON messages(sender_id, receiver_id);
   ```

### 3. Backup Setup

1. **Database Backup**:
   ```bash
   # Create daily backup script
   #!/bin/bash
   mysqldump -u username -p worklink > backup_$(date +%Y%m%d).sql
   ```

2. **File Backup**:
   ```bash
   # Backup uploads directory
   tar -czf uploads_backup_$(date +%Y%m%d).tar.gz assets/uploads/
   ```

## Troubleshooting

### Common Issues

1. **Database Connection Failed**:
   - Check database credentials in `backend/config.php`
   - Verify MySQL service is running
   - Check firewall settings

2. **API Endpoints Not Working**:
   - Verify web server URL rewriting is enabled
   - Check `.htaccess` file (Apache) or Nginx configuration
   - Ensure PHP is processing correctly

3. **File Upload Issues**:
   - Check directory permissions (755 for directories, 644 for files)
   - Verify `upload_max_filesize` in PHP configuration
   - Check disk space

4. **JavaScript Errors**:
   - Check browser console for errors
   - Verify all JavaScript files are loading
   - Check CORS headers

### Log Files

Check these log files for errors:
- **Apache**: `/var/log/apache2/error.log`
- **Nginx**: `/var/log/nginx/error.log`
- **PHP**: `/var/log/php/error.log`
- **MySQL**: `/var/log/mysql/error.log`

## Support

If you encounter issues:

1. **Check the test script**: Run `test_setup.php` to identify problems
2. **Review logs**: Check server and application logs
3. **Verify configuration**: Double-check all configuration files
4. **Database integrity**: Ensure all tables and data are properly imported

## Next Steps

After successful installation:

1. **Customize branding**: Update logos, colors, and text
2. **Configure email**: Set up SMTP for notifications
3. **Payment integration**: Add payment gateway (Stripe, PayPal, etc.)
4. **Mobile app**: Consider developing mobile applications
5. **Analytics**: Implement tracking and analytics
6. **Monitoring**: Set up server and application monitoring

## Production Checklist

- [ ] Database credentials configured
- [ ] JWT secret key generated and set
- [ ] File permissions set correctly
- [ ] Web server configuration applied
- [ ] Default passwords changed
- [ ] HTTPS enabled
- [ ] Error reporting disabled
- [ ] Backup system configured
- [ ] Monitoring set up
- [ ] Performance optimization applied

Your WorkLink platform is now ready for use! 🚀

