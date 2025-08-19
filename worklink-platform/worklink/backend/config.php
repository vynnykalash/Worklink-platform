<?php
// WorkLink Platform Configuration

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'worklink');
define('DB_USER', 'root');
define('DB_PASS', '');

// JWT Configuration
define('JWT_SECRET', 'worklink_secret_key_2025');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 3600 * 24 * 7); // 7 days

// Application Configuration
define('APP_NAME', 'WorkLink');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost');
define('UPLOAD_PATH', '../assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Email Configuration (for notifications)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'noreply@worklink.com');
define('SMTP_PASSWORD', 'your_email_password');

// Security Configuration
define('BCRYPT_COST', 12);
define('SESSION_LIFETIME', 3600 * 24); // 24 hours

// API Configuration
define('API_VERSION', 'v1');
define('API_BASE_URL', '/api/v1');

// Pagination
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// File Upload Types
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx']);

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}
?>

