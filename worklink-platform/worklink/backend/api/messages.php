<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../database.php';
require_once '../jwt_handler.php';
require_once '../models/Message.php';

$database = new Database();
$db = $database->getConnection();
$message = new Message($db);
$jwt = new JWTHandler();

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));

switch ($method) {
    case 'GET':
        if (isset($_GET['conversations'])) {
            getConversations();
        } elseif (isset($_GET['conversation'])) {
            getConversation();
        } elseif (isset($_GET['unread-count'])) {
            getUnreadCount();
        } elseif (isset($_GET['search'])) {
            searchMessages();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid endpoint']);
        }
        break;
    
    case 'POST':
        if (isset($_GET['send'])) {
            sendMessage();
        } elseif (isset($_GET['mark-read'])) {
            markAsRead();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid endpoint']);
        }
        break;
    
    case 'DELETE':
        if (isset($_GET['message_id'])) {
            deleteMessage($_GET['message_id']);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Message ID required']);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

function sendMessage() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->receiver_id) || !isset($data->message)) {
        http_response_code(400);
        echo json_encode(['error' => 'Receiver ID and message required']);
        return;
    }
    
    if (empty(trim($data->message))) {
        http_response_code(400);
        echo json_encode(['error' => 'Message cannot be empty']);
        return;
    }
    
    $message->sender_id = $payload['user_id'];
    $message->receiver_id = $data->receiver_id;
    $message->job_id = isset($data->job_id) ? $data->job_id : null;
    $message->message = $data->message;
    
    if ($message->sendMessage()) {
        http_response_code(201);
        echo json_encode([
            'message' => 'Message sent successfully',
            'message_id' => $message->id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to send message']);
    }
}

function getConversations() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    $conversations = $message->getUserConversations($payload['user_id']);
    
    echo json_encode(['conversations' => $conversations]);
}

function getConversation() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    
    if (!isset($_GET['user_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'User ID required']);
        return;
    }
    
    $other_user_id = $_GET['user_id'];
    $job_id = isset($_GET['job_id']) ? $_GET['job_id'] : null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    
    $messages = $message->getConversation($payload['user_id'], $other_user_id, $job_id, $page, $limit);
    
    echo json_encode([
        'messages' => $messages,
        'page' => $page,
        'limit' => $limit
    ]);
}

function markAsRead() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->sender_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Sender ID required']);
        return;
    }
    
    $job_id = isset($data->job_id) ? $data->job_id : null;
    
    if ($message->markAsRead($data->sender_id, $payload['user_id'], $job_id)) {
        echo json_encode(['message' => 'Messages marked as read']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to mark messages as read']);
    }
}

function getUnreadCount() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    $unread_count = $message->getUnreadCount($payload['user_id']);
    
    echo json_encode(['unread_count' => $unread_count]);
}

function deleteMessage($message_id) {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    
    if ($message->deleteMessage($message_id, $payload['user_id'])) {
        echo json_encode(['message' => 'Message deleted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete message']);
    }
}

function searchMessages() {
    global $message, $jwt;
    
    $payload = $jwt->validateAuth();
    
    if (!isset($_GET['q'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Search term required']);
        return;
    }
    
    $search_term = $_GET['q'];
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    
    $messages = $message->searchMessages($payload['user_id'], $search_term, $limit);
    
    echo json_encode([
        'messages' => $messages,
        'search_term' => $search_term
    ]);
}
?>

