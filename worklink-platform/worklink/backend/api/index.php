<?php
header('Content-Type: application/json');
require_once '../config.php';

// Simple API router
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

// Remove 'api' from path if present
if (in_array('api', $path_parts)) {
    $api_index = array_search('api', $path_parts);
    $path_parts = array_slice($path_parts, $api_index + 1);
}

if (empty($path_parts) || $path_parts[0] === '') {
    // API documentation/info
    echo json_encode([
        'name' => 'WorkLink API',
        'version' => API_VERSION,
        'endpoints' => [
            'auth' => [
                'POST /auth/register' => 'Register new user',
                'POST /auth/login' => 'User login',
                'GET /auth/profile' => 'Get user profile',
                'PUT /auth/profile' => 'Update user profile',
                'GET /auth/verify-token' => 'Verify JWT token'
            ],
            'jobs' => [
                'GET /jobs' => 'Get jobs with filters',
                'GET /jobs/{id}' => 'Get job by ID',
                'POST /jobs' => 'Create new job',
                'POST /jobs/{id}/apply' => 'Apply for job',
                'GET /jobs/{id}/applications' => 'Get job applications',
                'POST /jobs/{id}/accept' => 'Accept job application',
                'PUT /jobs/{id}' => 'Update job status',
                'GET /jobs/search' => 'Search jobs',
                'GET /jobs/my-jobs' => 'Get user\'s jobs'
            ],
            'messages' => [
                'POST /messages/send' => 'Send message',
                'GET /messages/conversations' => 'Get user conversations',
                'GET /messages/conversation' => 'Get conversation messages',
                'POST /messages/mark-read' => 'Mark messages as read',
                'GET /messages/unread-count' => 'Get unread message count',
                'GET /messages/search' => 'Search messages',
                'DELETE /messages' => 'Delete message'
            ],
            'admin' => [
                'GET /admin/stats' => 'Get dashboard statistics',
                'GET /admin/users' => 'Get all users',
                'GET /admin/jobs' => 'Get all jobs',
                'PUT /admin/user-status' => 'Update user status',
                'PUT /admin/job-status' => 'Update job status',
                'POST /admin/feature-worker' => 'Feature/unfeature worker',
                'POST /admin/send-notification' => 'Send platform notification',
                'GET /admin/reports' => 'Get user reports'
            ]
        ],
        'authentication' => 'Bearer token required for protected endpoints',
        'base_url' => APP_URL . API_BASE_URL
    ]);
    exit;
}

$endpoint = $path_parts[0];

switch ($endpoint) {
    case 'auth':
        require_once 'auth.php';
        break;
    
    case 'jobs':
        require_once 'jobs.php';
        break;
    
    case 'messages':
        require_once 'messages.php';
        break;
    
    case 'admin':
        require_once 'admin.php';
        break;
    
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}
?>

