<?php
require_once '../database.php';

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $email;
    public $phone;
    public $password_hash;
    public $first_name;
    public $last_name;
    public $user_type;
    public $profile_photo;
    public $bio;
    public $location;
    public $is_active;
    public $is_verified;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Register new user
    public function register() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET email=:email, phone=:phone, password_hash=:password_hash, 
                      first_name=:first_name, last_name=:last_name, user_type=:user_type,
                      bio=:bio, location=:location";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->user_type = htmlspecialchars(strip_tags($this->user_type));
        $this->bio = htmlspecialchars(strip_tags($this->bio));
        $this->location = htmlspecialchars(strip_tags($this->location));

        // Hash password
        $this->password_hash = password_hash($this->password_hash, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

        // Bind values
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":password_hash", $this->password_hash);
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":user_type", $this->user_type);
        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":location", $this->location);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            
            // Create wallet for new user
            $this->createWallet();
            
            return true;
        }

        return false;
    }

    // Login user
    public function login($email, $password) {
        $query = "SELECT id, email, password_hash, first_name, last_name, user_type, is_active, is_verified 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($password, $row['password_hash'])) {
                return $row;
            }
        }

        return false;
    }

    // Get user by ID
    public function getUserById($id) {
        $query = "SELECT u.*, wp.skills, wp.experience_years, wp.hourly_rate, wp.availability, wp.rating, wp.total_jobs
                  FROM " . $this->table_name . " u
                  LEFT JOIN worker_profiles wp ON u.id = wp.user_id
                  WHERE u.id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return false;
    }

    // Update user profile
    public function updateProfile() {
        $query = "UPDATE " . $this->table_name . " 
                  SET first_name=:first_name, last_name=:last_name, phone=:phone,
                      bio=:bio, location=:location, profile_photo=:profile_photo
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->bio = htmlspecialchars(strip_tags($this->bio));
        $this->location = htmlspecialchars(strip_tags($this->location));
        $this->profile_photo = htmlspecialchars(strip_tags($this->profile_photo));

        // Bind values
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":location", $this->location);
        $stmt->bindParam(":profile_photo", $this->profile_photo);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // Get all workers with pagination
    public function getWorkers($page = 1, $limit = 20, $category = null, $location = null) {
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT u.id, u.first_name, u.last_name, u.profile_photo, u.location,
                         wp.skills, wp.hourly_rate, wp.rating, wp.total_jobs, wp.is_featured
                  FROM " . $this->table_name . " u
                  INNER JOIN worker_profiles wp ON u.id = wp.user_id
                  WHERE u.user_type = 'worker' AND u.is_active = 1";

        if ($location) {
            $query .= " AND u.location LIKE :location";
        }

        $query .= " ORDER BY wp.is_featured DESC, wp.rating DESC, wp.total_jobs DESC
                    LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        if ($location) {
            $location_param = "%{$location}%";
            $stmt->bindParam(":location", $location_param);
        }
        
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Check if email exists
    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Create wallet for new user
    private function createWallet() {
        $query = "INSERT INTO wallets (user_id) VALUES (:user_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->id);
        return $stmt->execute();
    }

    // Update user status (for admin)
    public function updateStatus($user_id, $is_active) {
        $query = "UPDATE " . $this->table_name . " SET is_active = :is_active WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":is_active", $is_active, PDO::PARAM_BOOL);
        $stmt->bindParam(":id", $user_id);
        return $stmt->execute();
    }

    // Get user statistics (for admin)
    public function getUserStats() {
        $query = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN user_type = 'worker' THEN 1 ELSE 0 END) as total_workers,
                    SUM(CASE WHEN user_type = 'client' THEN 1 ELSE 0 END) as total_clients,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users_30_days
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

