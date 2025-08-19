<?php
require_once 'config.php';

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }

    public function closeConnection() {
        $this->conn = null;
    }

    // Helper method for prepared statements
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }

    // Helper method for executing queries
    public function query($sql) {
        return $this->conn->query($sql);
    }

    // Helper method for getting last insert ID
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }

    // Helper method for beginning transaction
    public function beginTransaction() {
        return $this->conn->beginTransaction();
    }

    // Helper method for committing transaction
    public function commit() {
        return $this->conn->commit();
    }

    // Helper method for rolling back transaction
    public function rollback() {
        return $this->conn->rollback();
    }
}
?>

