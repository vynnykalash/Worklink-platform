<?php
/**
 * WorkLink Platform - Basic Setup Test
 * This script tests basic functionality and database connectivity
 */

// Include configuration
require_once 'backend/config.php';
require_once 'backend/database.php';

echo "<h1>WorkLink Platform - Setup Test</h1>\n";

// Test 1: Database Connection
echo "<h2>1. Database Connection Test</h2>\n";
try {
    $db = new Database();
    $connection = $db->getConnection();
    
    if ($connection) {
        echo "<p style='color: green;'>✓ Database connection successful</p>\n";
        
        // Test database tables
        $tables = ['users', 'categories', 'jobs', 'job_applications', 'messages', 'reviews', 'wallet_transactions'];
        $missing_tables = [];
        
        foreach ($tables as $table) {
            $stmt = $connection->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            if ($stmt->rowCount() == 0) {
                $missing_tables[] = $table;
            }
        }
        
        if (empty($missing_tables)) {
            echo "<p style='color: green;'>✓ All required database tables exist</p>\n";
        } else {
            echo "<p style='color: red;'>✗ Missing tables: " . implode(', ', $missing_tables) . "</p>\n";
        }
    } else {
        echo "<p style='color: red;'>✗ Database connection failed</p>\n";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database error: " . $e->getMessage() . "</p>\n";
}

// Test 2: File Permissions
echo "<h2>2. File Permissions Test</h2>\n";

$directories = [
    'assets/uploads' => 'Upload directory',
    'backend/logs' => 'Logs directory (optional)'
];

foreach ($directories as $dir => $description) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    
    if (is_writable($dir)) {
        echo "<p style='color: green;'>✓ $description is writable</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $description is not writable</p>\n";
    }
}

// Test 3: PHP Extensions
echo "<h2>3. PHP Extensions Test</h2>\n";

$required_extensions = [
    'pdo' => 'PDO (Database)',
    'pdo_mysql' => 'PDO MySQL',
    'json' => 'JSON',
    'openssl' => 'OpenSSL (for JWT)',
    'mbstring' => 'Multibyte String',
    'gd' => 'GD (Image processing)'
];

foreach ($required_extensions as $ext => $description) {
    if (extension_loaded($ext)) {
        echo "<p style='color: green;'>✓ $description extension loaded</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $description extension missing</p>\n";
    }
}

// Test 4: Configuration
echo "<h2>4. Configuration Test</h2>\n";

$config_items = [
    'DB_HOST' => 'Database host',
    'DB_NAME' => 'Database name',
    'DB_USER' => 'Database user',
    'JWT_SECRET' => 'JWT secret key'
];

foreach ($config_items as $const => $description) {
    if (defined($const) && !empty(constant($const))) {
        echo "<p style='color: green;'>✓ $description configured</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $description not configured</p>\n";
    }
}

// Test 5: Sample Data
echo "<h2>5. Sample Data Test</h2>\n";

try {
    $db = new Database();
    $connection = $db->getConnection();
    
    // Check for sample users
    $stmt = $connection->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($user_count > 0) {
        echo "<p style='color: green;'>✓ Sample users found ($user_count users)</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠ No users found - database may need sample data</p>\n";
    }
    
    // Check for categories
    $stmt = $connection->prepare("SELECT COUNT(*) as count FROM categories");
    $stmt->execute();
    $category_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($category_count > 0) {
        echo "<p style='color: green;'>✓ Categories found ($category_count categories)</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠ No categories found</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Sample data test failed: " . $e->getMessage() . "</p>\n";
}

// Test 6: API Endpoints
echo "<h2>6. API Endpoints Test</h2>\n";

$api_files = [
    'backend/api/index.php' => 'API Router',
    'backend/api/auth.php' => 'Authentication API',
    'backend/api/jobs.php' => 'Jobs API',
    'backend/api/messages.php' => 'Messages API',
    'backend/api/admin.php' => 'Admin API'
];

foreach ($api_files as $file => $description) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $description exists</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $description missing</p>\n";
    }
}

// Test 7: Frontend Files
echo "<h2>7. Frontend Files Test</h2>\n";

$frontend_files = [
    'frontend/index.html' => 'Landing page',
    'frontend/client-dashboard.html' => 'Client dashboard',
    'frontend/admin-dashboard.html' => 'Admin dashboard',
    'assets/css/main.css' => 'Main stylesheet',
    'assets/js/main.js' => 'Main JavaScript'
];

foreach ($frontend_files as $file => $description) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $description exists</p>\n";
    } else {
        echo "<p style='color: red;'>✗ $description missing</p>\n";
    }
}

echo "<h2>Setup Test Complete</h2>\n";
echo "<p>If all tests pass, your WorkLink platform should be ready to use!</p>\n";
echo "<p><strong>Next steps:</strong></p>\n";
echo "<ul>\n";
echo "<li>Access the platform at: <a href='frontend/index.html'>frontend/index.html</a></li>\n";
echo "<li>Login with admin credentials: admin@worklink.com / password</li>\n";
echo "<li>Test user registration and job posting</li>\n";
echo "<li>Configure production settings</li>\n";
echo "</ul>\n";

?>

