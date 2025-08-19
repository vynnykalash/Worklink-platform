<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../database.php';
require_once '../jwt_handler.php';
require_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$jwt = new JWTHandler();

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));
$endpoint = end($path_parts);

switch ($method) {
    case 'POST':
        if ($endpoint === 'register') {
            register();
        } elseif ($endpoint === 'login') {
            login();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
    
    case 'GET':
        if ($endpoint === 'profile') {
            getProfile();
        } elseif ($endpoint === 'verify-token') {
            verifyToken();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
    
    case 'PUT':
        if ($endpoint === 'profile') {
            updateProfile();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

function register() {
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->email) || !isset($data->password) || !isset($data->first_name) || 
        !isset($data->last_name) || !isset($data->user_type)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }
    
    // Validate email format
    if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid email format']);
        return;
    }
    
    // Check if email already exists
    if ($user->emailExists($data->email)) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already exists']);
        return;
    }
    
    // Validate user type
    if (!in_array($data->user_type, ['worker', 'client'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid user type']);
        return;
    }
    
    // Validate password strength
    if (strlen($data->password) < 6) {
        http_response_code(400);
        echo json_encode(['error' => 'Password must be at least 6 characters']);
        return;
    }
    
    // Set user properties
    $user->email = $data->email;
    $user->phone = isset($data->phone) ? $data->phone : '';
    $user->password_hash = $data->password;
    $user->first_name = $data->first_name;
    $user->last_name = $data->last_name;
    $user->user_type = $data->user_type;
    $user->bio = isset($data->bio) ? $data->bio : '';
    $user->location = isset($data->location) ? $data->location : '';
    
    if ($user->register()) {
        // Generate JWT token
        $payload = [
            'user_id' => $user->id,
            'email' => $user->email,
            'user_type' => $user->user_type
        ];
        
        $token = (new JWTHandler())->generateToken($payload);
        
        http_response_code(201);
        echo json_encode([
            'message' => 'User registered successfully',
            'user_id' => $user->id,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'user_type' => $user->user_type
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Registration failed']);
    }
}

function login() {
    global $user;
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->email) || !isset($data->password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password required']);
        return;
    }
    
    $userData = $user->login($data->email, $data->password);
    
    if ($userData) {
        // Generate JWT token
        $payload = [
            'user_id' => $userData['id'],
            'email' => $userData['email'],
            'user_type' => $userData['user_type']
        ];
        
        $token = (new JWTHandler())->generateToken($payload);
        
        echo json_encode([
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $userData['id'],
                'email' => $userData['email'],
                'first_name' => $userData['first_name'],
                'last_name' => $userData['last_name'],
                'user_type' => $userData['user_type'],
                'is_verified' => $userData['is_verified']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
}

function getProfile() {
    global $user, $jwt;
    
    $payload = $jwt->validateAuth();
    $userData = $user->getUserById($payload['user_id']);
    
    if ($userData) {
        unset($userData['password_hash']);
        echo json_encode(['user' => $userData]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
    }
}

function updateProfile() {
    global $user, $jwt;
    
    $payload = $jwt->validateAuth();
    $data = json_decode(file_get_contents("php://input"));
    
    $user->id = $payload['user_id'];
    $user->first_name = isset($data->first_name) ? $data->first_name : '';
    $user->last_name = isset($data->last_name) ? $data->last_name : '';
    $user->phone = isset($data->phone) ? $data->phone : '';
    $user->bio = isset($data->bio) ? $data->bio : '';
    $user->location = isset($data->location) ? $data->location : '';
    $user->profile_photo = isset($data->profile_photo) ? $data->profile_photo : '';
    
    if ($user->updateProfile()) {
        echo json_encode(['message' => 'Profile updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Profile update failed']);
    }
}

function verifyToken() {
    global $jwt;
    
    $payload = $jwt->validateAuth();
    echo json_encode([
        'valid' => true,
        'user_id' => $payload['user_id'],
        'user_type' => $payload['user_type']
    ]);
}
?>

