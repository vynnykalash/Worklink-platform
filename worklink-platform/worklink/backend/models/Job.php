<?php
require_once '../database.php';

class Job {
    private $conn;
    private $table_name = "jobs";

    public $id;
    public $client_id;
    public $category_id;
    public $title;
    public $description;
    public $budget_min;
    public $budget_max;
    public $location;
    public $deadline;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new job
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET client_id=:client_id, category_id=:category_id, title=:title, 
                      description=:description, budget_min=:budget_min, budget_max=:budget_max,
                      location=:location, deadline=:deadline";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->location = htmlspecialchars(strip_tags($this->location));

        // Bind values
        $stmt->bindParam(":client_id", $this->client_id);
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":budget_min", $this->budget_min);
        $stmt->bindParam(":budget_max", $this->budget_max);
        $stmt->bindParam(":location", $this->location);
        $stmt->bindParam(":deadline", $this->deadline);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Get jobs with filters and pagination
    public function getJobs($page = 1, $limit = 20, $category = null, $location = null, $budget_min = null, $budget_max = null, $status = 'open') {
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name,
                         (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) as application_count
                  FROM " . $this->table_name . " j
                  INNER JOIN categories c ON j.category_id = c.id
                  INNER JOIN users u ON j.client_id = u.id
                  WHERE j.status = :status";

        if ($category) {
            $query .= " AND j.category_id = :category";
        }

        if ($location) {
            $query .= " AND j.location LIKE :location";
        }

        if ($budget_min) {
            $query .= " AND j.budget_max >= :budget_min";
        }

        if ($budget_max) {
            $query .= " AND j.budget_min <= :budget_max";
        }

        $query .= " ORDER BY j.created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":status", $status);
        
        if ($category) {
            $stmt->bindParam(":category", $category);
        }
        
        if ($location) {
            $location_param = "%{$location}%";
            $stmt->bindParam(":location", $location_param);
        }
        
        if ($budget_min) {
            $stmt->bindParam(":budget_min", $budget_min);
        }
        
        if ($budget_max) {
            $stmt->bindParam(":budget_max", $budget_max);
        }
        
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get job by ID
    public function getJobById($id) {
        $query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name, u.email, u.phone
                  FROM " . $this->table_name . " j
                  INNER JOIN categories c ON j.category_id = c.id
                  INNER JOIN users u ON j.client_id = u.id
                  WHERE j.id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return false;
    }

    // Get jobs by client
    public function getJobsByClient($client_id, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT j.*, c.name as category_name,
                         (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) as application_count
                  FROM " . $this->table_name . " j
                  INNER JOIN categories c ON j.category_id = c.id
                  WHERE j.client_id = :client_id
                  ORDER BY j.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":client_id", $client_id);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update job status
    public function updateStatus($job_id, $status) {
        $query = "UPDATE " . $this->table_name . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $job_id);
        return $stmt->execute();
    }

    // Apply for job
    public function applyForJob($job_id, $worker_id, $bid_amount, $proposal) {
        // Check if already applied
        $check_query = "SELECT id FROM job_applications WHERE job_id = :job_id AND worker_id = :worker_id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":job_id", $job_id);
        $check_stmt->bindParam(":worker_id", $worker_id);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            return false; // Already applied
        }

        $query = "INSERT INTO job_applications 
                  SET job_id=:job_id, worker_id=:worker_id, bid_amount=:bid_amount, proposal=:proposal";

        $stmt = $this->conn->prepare($query);
        
        $proposal = htmlspecialchars(strip_tags($proposal));
        
        $stmt->bindParam(":job_id", $job_id);
        $stmt->bindParam(":worker_id", $worker_id);
        $stmt->bindParam(":bid_amount", $bid_amount);
        $stmt->bindParam(":proposal", $proposal);

        return $stmt->execute();
    }

    // Get job applications
    public function getJobApplications($job_id) {
        $query = "SELECT ja.*, u.first_name, u.last_name, u.profile_photo, u.location,
                         wp.rating, wp.total_jobs, wp.skills
                  FROM job_applications ja
                  INNER JOIN users u ON ja.worker_id = u.id
                  LEFT JOIN worker_profiles wp ON u.id = wp.user_id
                  WHERE ja.job_id = :job_id
                  ORDER BY ja.applied_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":job_id", $job_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Accept job application
    public function acceptApplication($application_id, $job_id) {
        $this->conn->beginTransaction();

        try {
            // Update application status to accepted
            $query1 = "UPDATE job_applications SET status = 'accepted' WHERE id = :application_id";
            $stmt1 = $this->conn->prepare($query1);
            $stmt1->bindParam(":application_id", $application_id);
            $stmt1->execute();

            // Reject other applications for this job
            $query2 = "UPDATE job_applications SET status = 'rejected' WHERE job_id = :job_id AND id != :application_id";
            $stmt2 = $this->conn->prepare($query2);
            $stmt2->bindParam(":job_id", $job_id);
            $stmt2->bindParam(":application_id", $application_id);
            $stmt2->execute();

            // Update job status to in_progress
            $query3 = "UPDATE " . $this->table_name . " SET status = 'in_progress' WHERE id = :job_id";
            $stmt3 = $this->conn->prepare($query3);
            $stmt3->bindParam(":job_id", $job_id);
            $stmt3->execute();

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }

    // Get job statistics (for admin)
    public function getJobStats() {
        $query = "SELECT 
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_jobs,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as active_jobs,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_jobs_30_days
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Search jobs
    public function searchJobs($search_term, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT j.*, c.name as category_name, u.first_name, u.last_name,
                         (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = j.id) as application_count
                  FROM " . $this->table_name . " j
                  INNER JOIN categories c ON j.category_id = c.id
                  INNER JOIN users u ON j.client_id = u.id
                  WHERE j.status = 'open' AND (j.title LIKE :search_term OR j.description LIKE :search_term OR c.name LIKE :search_term)
                  ORDER BY j.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        $search_param = "%{$search_term}%";
        $stmt->bindParam(":search_term", $search_param);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

