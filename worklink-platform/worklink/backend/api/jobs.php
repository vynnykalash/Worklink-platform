<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../database.php';
require_once '../jwt_handler.php';
require_once '../models/Job.php';

$database = new Database();
$db = $database->getConnection();
$job = new Job($db);
$jwt = new JWTHandler();

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

// Extract job ID if present
$job_id = null;
if (count($path_parts) > 3 && is_numeric($path_parts[3])) {
    $job_id = $path_parts[3];
}

switch ($method) {
    case 'GET':
        if ($job_id) {
            if (isset($_GET['applications'])) {
                getJobApplications($job_id);
            } else {
                getJobById($job_id);
            }
        } elseif (isset($_GET['search'])) {
            searchJobs();
        } elseif (isset($_GET['my-jobs'])) {
            getMyJobs();
        } else {
            getJobs();
        }
        break;
    
    case 'POST':
        if ($job_id && isset($_GET['apply'])) {
            applyForJob($job_id);
        } elseif ($job_id && isset($_GET['accept'])) {
            acceptApplication($job_id);
        } else {
            createJob();
        }
        break;
    
    case 'PUT':
        if ($job_id) {
            updateJobStatus($job_id);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Job ID required']);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

function getJobs() {
    global $job;
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : DEFAULT_PAGE_SIZE;
    $category = isset($_GET['category']) ? $_GET['category'] : null;
    $location = isset($_GET['location']) ? $_GET['location'] : null;
    $budget_min = isset($_GET['budget_min']) ? (float)$_GET['budget_min'] : null;
    $budget_max = isset($_GET['budget_max']) ? (float)$_GET['budget_max'] : null;
    $status = isset($_GET['status']) ? $_GET['status'] : 'open';
    
    $jobs = $job->getJobs($page, $limit, $category, $location, $budget_min, $budget_max, $status);
    
    echo json_encode([
        'jobs' => $jobs,
        'page' => $page,
        'limit' => $limit
    ]);
}

function getJobById($job_id) {
    global $job;
    
    $jobData = $job->getJobById($job_id);
    
    if ($jobData) {
        echo json_encode(['job' => $jobData]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
    }
}

function createJob() {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    
    // Only clients can post jobs
    if ($payload['user_type'] !== 'client') {
        http_response_code(403);
        echo json_encode(['error' => 'Only clients can post jobs']);
        return;
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->title) || !isset($data->description) || !isset($data->category_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }
    
    $job->client_id = $payload['user_id'];
    $job->category_id = $data->category_id;
    $job->title = $data->title;
    $job->description = $data->description;
    $job->budget_min = isset($data->budget_min) ? $data->budget_min : 0;
    $job->budget_max = isset($data->budget_max) ? $data->budget_max : 0;
    $job->location = isset($data->location) ? $data->location : '';
    $job->deadline = isset($data->deadline) ? $data->deadline : null;
    
    if ($job->create()) {
        http_response_code(201);
        echo json_encode([
            'message' => 'Job created successfully',
            'job_id' => $job->id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Job creation failed']);
    }
}

function applyForJob($job_id) {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    
    // Only workers can apply for jobs
    if ($payload['user_type'] !== 'worker') {
        http_response_code(403);
        echo json_encode(['error' => 'Only workers can apply for jobs']);
        return;
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->bid_amount) || !isset($data->proposal)) {
        http_response_code(400);
        echo json_encode(['error' => 'Bid amount and proposal required']);
        return;
    }
    
    if ($job->applyForJob($job_id, $payload['user_id'], $data->bid_amount, $data->proposal)) {
        http_response_code(201);
        echo json_encode(['message' => 'Application submitted successfully']);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Application failed or already applied']);
    }
}

function getJobApplications($job_id) {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    
    // Get job details to check if user is the client
    $jobData = $job->getJobById($job_id);
    
    if (!$jobData) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
        return;
    }
    
    // Only job owner or admin can view applications
    if ($jobData['client_id'] != $payload['user_id'] && $payload['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        return;
    }
    
    $applications = $job->getJobApplications($job_id);
    echo json_encode(['applications' => $applications]);
}

function acceptApplication($job_id) {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->application_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Application ID required']);
        return;
    }
    
    // Get job details to check if user is the client
    $jobData = $job->getJobById($job_id);
    
    if (!$jobData) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
        return;
    }
    
    // Only job owner can accept applications
    if ($jobData['client_id'] != $payload['user_id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        return;
    }
    
    if ($job->acceptApplication($data->application_id, $job_id)) {
        echo json_encode(['message' => 'Application accepted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to accept application']);
    }
}

function updateJobStatus($job_id) {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->status)) {
        http_response_code(400);
        echo json_encode(['error' => 'Status required']);
        return;
    }
    
    // Validate status
    $valid_statuses = ['open', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($data->status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid status']);
        return;
    }
    
    // Get job details to check permissions
    $jobData = $job->getJobById($job_id);
    
    if (!$jobData) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
        return;
    }
    
    // Only job owner or admin can update status
    if ($jobData['client_id'] != $payload['user_id'] && $payload['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        return;
    }
    
    if ($job->updateStatus($job_id, $data->status)) {
        echo json_encode(['message' => 'Job status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Status update failed']);
    }
}

function getMyJobs() {
    global $job, $jwt;
    
    $payload = $jwt->validateAuth();
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : DEFAULT_PAGE_SIZE;
    
    if ($payload['user_type'] === 'client') {
        $jobs = $job->getJobsByClient($payload['user_id'], $page, $limit);
    } else {
        // For workers, get jobs they've applied to or are working on
        $jobs = []; // This would need additional method in Job model
    }
    
    echo json_encode([
        'jobs' => $jobs,
        'page' => $page,
        'limit' => $limit
    ]);
}

function searchJobs() {
    global $job;
    
    $search_term = isset($_GET['q']) ? $_GET['q'] : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : DEFAULT_PAGE_SIZE;
    
    if (empty($search_term)) {
        http_response_code(400);
        echo json_encode(['error' => 'Search term required']);
        return;
    }
    
    $jobs = $job->searchJobs($search_term, $page, $limit);
    
    echo json_encode([
        'jobs' => $jobs,
        'search_term' => $search_term,
        'page' => $page,
        'limit' => $limit
    ]);
}
?>

