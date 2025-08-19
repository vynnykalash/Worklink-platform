<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../database.php';
require_once '../jwt_handler.php';
require_once '../models/User.php';
require_once '../models/Job.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$job = new Job($db);
$jwt = new JWTHandler();

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

// Check admin authentication for all requests
$payload = $jwt->validateAuth();
$jwt->checkRole('admin', $payload['user_type']);

switch ($method) {
    case 'GET':
        if (isset($_GET['stats'])) {
            getDashboardStats();
        } elseif (isset($_GET['users'])) {
            getUsers();
        } elseif (isset($_GET['jobs'])) {
            getAllJobs();
        } elseif (isset($_GET['reports'])) {
            getReports();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid endpoint']);
        }
        break;
    
    case 'POST':
        if (isset($_GET['feature-worker'])) {
            featureWorker();
        } elseif (isset($_GET['send-notification'])) {
            sendNotification();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid endpoint']);
        }
        break;
    
    case 'PUT':
        if (isset($_GET['user-status'])) {
            updateUserStatus();
        } elseif (isset($_GET['job-status'])) {
            updateJobStatus();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid endpoint']);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

function getDashboardStats() {
    global $user, $job, $db;
    
    $userStats = $user->getUserStats();
    $jobStats = $job->getJobStats();
    
    // Get earnings statistics
    $earnings_query = "SELECT 
                        SUM(amount) as total_earnings,
                        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN amount ELSE 0 END) as earnings_30_days
                       FROM wallet_transactions 
                       WHERE transaction_type = 'earning' AND status = 'completed'";
    
    $earnings_stmt = $db->prepare($earnings_query);
    $earnings_stmt->execute();
    $earningsStats = $earnings_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent activity
    $activity_query = "SELECT 
                        'user_registered' as type, 
                        CONCAT(first_name, ' ', last_name) as description,
                        created_at as timestamp
                       FROM users 
                       WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                       UNION ALL
                       SELECT 
                        'job_posted' as type,
                        title as description,
                        created_at as timestamp
                       FROM jobs 
                       WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                       ORDER BY timestamp DESC
                       LIMIT 10";
    
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->execute();
    $recentActivity = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'user_stats' => $userStats,
        'job_stats' => $jobStats,
        'earnings_stats' => $earningsStats,
        'recent_activity' => $recentActivity
    ]);
}

function getUsers() {
    global $db;
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $user_type = isset($_GET['user_type']) ? $_GET['user_type'] : null;
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT u.id, u.email, u.first_name, u.last_name, u.user_type, u.location, 
                     u.is_active, u.is_verified, u.created_at,
                     wp.rating, wp.total_jobs, w.balance
              FROM users u
              LEFT JOIN worker_profiles wp ON u.id = wp.user_id
              LEFT JOIN wallets w ON u.id = w.user_id
              WHERE 1=1";
    
    if ($user_type) {
        $query .= " AND u.user_type = :user_type";
    }
    
    if ($status === 'active') {
        $query .= " AND u.is_active = 1";
    } elseif ($status === 'inactive') {
        $query .= " AND u.is_active = 0";
    }
    
    $query .= " ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    
    if ($user_type) {
        $stmt->bindParam(":user_type", $user_type);
    }
    
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'users' => $users,
        'page' => $page,
        'limit' => $limit
    ]);
}

function getAllJobs() {
    global $db;
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT j.*, c.name as category_name, 
                     CONCAT(u.first_name, ' ', u.last_name) as client_name,
                     (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) as application_count
              FROM jobs j
              INNER JOIN categories c ON j.category_id = c.id
              INNER JOIN users u ON j.client_id = u.id";
    
    if ($status) {
        $query .= " WHERE j.status = :status";
    }
    
    $query .= " ORDER BY j.created_at DESC LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    
    if ($status) {
        $stmt->bindParam(":status", $status);
    }
    
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'jobs' => $jobs,
        'page' => $page,
        'limit' => $limit
    ]);
}

function updateUserStatus() {
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->user_id) || !isset($data->is_active)) {
        http_response_code(400);
        echo json_encode(['error' => 'User ID and status required']);
        return;
    }
    
    if ($user->updateStatus($data->user_id, $data->is_active)) {
        echo json_encode(['message' => 'User status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update user status']);
    }
}

function updateJobStatus() {
    global $job;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->job_id) || !isset($data->status)) {
        http_response_code(400);
        echo json_encode(['error' => 'Job ID and status required']);
        return;
    }
    
    if ($job->updateStatus($data->job_id, $data->status)) {
        echo json_encode(['message' => 'Job status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update job status']);
    }
}

function featureWorker() {
    global $db;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->worker_id) || !isset($data->is_featured)) {
        http_response_code(400);
        echo json_encode(['error' => 'Worker ID and featured status required']);
        return;
    }
    
    $query = "UPDATE worker_profiles SET is_featured = :is_featured WHERE user_id = :worker_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":is_featured", $data->is_featured, PDO::PARAM_BOOL);
    $stmt->bindParam(":worker_id", $data->worker_id);
    
    if ($stmt->execute()) {
        echo json_encode(['message' => 'Worker featured status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update featured status']);
    }
}

function sendNotification() {
    global $db;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->title) || !isset($data->message)) {
        http_response_code(400);
        echo json_encode(['error' => 'Title and message required']);
        return;
    }
    
    $user_type = isset($data->user_type) ? $data->user_type : null;
    
    // Get target users
    if ($user_type) {
        $user_query = "SELECT id FROM users WHERE user_type = :user_type AND is_active = 1";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(":user_type", $user_type);
    } else {
        $user_query = "SELECT id FROM users WHERE is_active = 1";
        $user_stmt = $db->prepare($user_query);
    }
    
    $user_stmt->execute();
    $users = $user_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Insert notifications for all users
    $notification_query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'system')";
    $notification_stmt = $db->prepare($notification_query);
    
    $success_count = 0;
    foreach ($users as $user) {
        if ($notification_stmt->execute([$user['id'], $data->title, $data->message])) {
            $success_count++;
        }
    }
    
    echo json_encode([
        'message' => 'Notifications sent successfully',
        'sent_count' => $success_count,
        'total_users' => count($users)
    ]);
}

function getReports() {
    global $db;
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $status = isset($_GET['status']) ? $_GET['status'] : 'pending';
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT r.*, 
                     CONCAT(reporter.first_name, ' ', reporter.last_name) as reporter_name,
                     CONCAT(reported.first_name, ' ', reported.last_name) as reported_user_name,
                     j.title as job_title
              FROM reports r
              INNER JOIN users reporter ON r.reporter_id = reporter.id
              LEFT JOIN users reported ON r.reported_user_id = reported.id
              LEFT JOIN jobs j ON r.reported_job_id = j.id
              WHERE r.status = :status
              ORDER BY r.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":status", $status);
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'reports' => $reports,
        'page' => $page,
        'limit' => $limit
    ]);
}
?>

