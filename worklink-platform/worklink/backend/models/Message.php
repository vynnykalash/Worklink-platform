<?php
require_once '../database.php';

class Message {
    private $conn;
    private $table_name = "messages";

    public $id;
    public $sender_id;
    public $receiver_id;
    public $job_id;
    public $message;
    public $is_read;
    public $sent_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Send message
    public function sendMessage() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET sender_id=:sender_id, receiver_id=:receiver_id, job_id=:job_id, message=:message";

        $stmt = $this->conn->prepare($query);

        // Sanitize message
        $this->message = htmlspecialchars(strip_tags($this->message));

        // Bind values
        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":receiver_id", $this->receiver_id);
        $stmt->bindParam(":job_id", $this->job_id);
        $stmt->bindParam(":message", $this->message);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Get conversation between two users
    public function getConversation($user1_id, $user2_id, $job_id = null, $page = 1, $limit = 50) {
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT m.*, 
                         s.first_name as sender_first_name, s.last_name as sender_last_name, s.profile_photo as sender_photo,
                         r.first_name as receiver_first_name, r.last_name as receiver_last_name, r.profile_photo as receiver_photo
                  FROM " . $this->table_name . " m
                  INNER JOIN users s ON m.sender_id = s.id
                  INNER JOIN users r ON m.receiver_id = r.id
                  WHERE ((m.sender_id = :user1_id AND m.receiver_id = :user2_id) 
                         OR (m.sender_id = :user2_id AND m.receiver_id = :user1_id))";

        if ($job_id) {
            $query .= " AND m.job_id = :job_id";
        }

        $query .= " ORDER BY m.sent_at ASC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user1_id", $user1_id);
        $stmt->bindParam(":user2_id", $user2_id);
        
        if ($job_id) {
            $stmt->bindParam(":job_id", $job_id);
        }
        
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get user's conversations list
    public function getUserConversations($user_id) {
        $query = "SELECT DISTINCT
                    CASE 
                        WHEN m.sender_id = :user_id THEN m.receiver_id 
                        ELSE m.sender_id 
                    END as other_user_id,
                    CASE 
                        WHEN m.sender_id = :user_id THEN CONCAT(r.first_name, ' ', r.last_name)
                        ELSE CONCAT(s.first_name, ' ', s.last_name)
                    END as other_user_name,
                    CASE 
                        WHEN m.sender_id = :user_id THEN r.profile_photo
                        ELSE s.profile_photo
                    END as other_user_photo,
                    m.job_id,
                    j.title as job_title,
                    (SELECT message FROM " . $this->table_name . " m2 
                     WHERE ((m2.sender_id = :user_id AND m2.receiver_id = other_user_id) 
                            OR (m2.sender_id = other_user_id AND m2.receiver_id = :user_id))
                     ORDER BY m2.sent_at DESC LIMIT 1) as last_message,
                    (SELECT sent_at FROM " . $this->table_name . " m2 
                     WHERE ((m2.sender_id = :user_id AND m2.receiver_id = other_user_id) 
                            OR (m2.sender_id = other_user_id AND m2.receiver_id = :user_id))
                     ORDER BY m2.sent_at DESC LIMIT 1) as last_message_time,
                    (SELECT COUNT(*) FROM " . $this->table_name . " m2 
                     WHERE m2.receiver_id = :user_id AND m2.sender_id = other_user_id AND m2.is_read = 0) as unread_count
                  FROM " . $this->table_name . " m
                  INNER JOIN users s ON m.sender_id = s.id
                  INNER JOIN users r ON m.receiver_id = r.id
                  LEFT JOIN jobs j ON m.job_id = j.id
                  WHERE m.sender_id = :user_id OR m.receiver_id = :user_id
                  ORDER BY last_message_time DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mark messages as read
    public function markAsRead($sender_id, $receiver_id, $job_id = null) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_read = 1 
                  WHERE sender_id = :sender_id AND receiver_id = :receiver_id";

        if ($job_id) {
            $query .= " AND job_id = :job_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":sender_id", $sender_id);
        $stmt->bindParam(":receiver_id", $receiver_id);
        
        if ($job_id) {
            $stmt->bindParam(":job_id", $job_id);
        }

        return $stmt->execute();
    }

    // Get unread message count for user
    public function getUnreadCount($user_id) {
        $query = "SELECT COUNT(*) as unread_count 
                  FROM " . $this->table_name . " 
                  WHERE receiver_id = :user_id AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['unread_count'];
    }

    // Get recent messages for a job
    public function getJobMessages($job_id, $limit = 10) {
        $query = "SELECT m.*, 
                         s.first_name as sender_first_name, s.last_name as sender_last_name, s.profile_photo as sender_photo
                  FROM " . $this->table_name . " m
                  INNER JOIN users s ON m.sender_id = s.id
                  WHERE m.job_id = :job_id
                  ORDER BY m.sent_at DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":job_id", $job_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Delete message
    public function deleteMessage($message_id, $user_id) {
        // Only allow sender to delete their own messages
        $query = "DELETE FROM " . $this->table_name . " 
                  WHERE id = :message_id AND sender_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":message_id", $message_id);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }

    // Search messages
    public function searchMessages($user_id, $search_term, $limit = 20) {
        $query = "SELECT m.*, 
                         s.first_name as sender_first_name, s.last_name as sender_last_name,
                         r.first_name as receiver_first_name, r.last_name as receiver_last_name,
                         j.title as job_title
                  FROM " . $this->table_name . " m
                  INNER JOIN users s ON m.sender_id = s.id
                  INNER JOIN users r ON m.receiver_id = r.id
                  LEFT JOIN jobs j ON m.job_id = j.id
                  WHERE (m.sender_id = :user_id OR m.receiver_id = :user_id)
                        AND m.message LIKE :search_term
                  ORDER BY m.sent_at DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $search_param = "%{$search_term}%";
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":search_term", $search_param);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

