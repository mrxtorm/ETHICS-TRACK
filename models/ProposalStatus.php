<?php
/**
 * ProposalStatus model - Lookup table for proposal statuses (e.g. Submitted, Under Review, Approved)
 */
require_once __DIR__ . '/../config/database.php';

class ProposalStatus {
    private $conn;
    private $table = 'proposal_status';
    
    public $status_id;
    public $current_status;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " (current_status) VALUES (:current_status)";
        $stmt = $this->conn->prepare($query);
        $this->current_status = htmlspecialchars(strip_tags($this->current_status));
        $stmt->bindParam(':current_status', $this->current_status);
        if($stmt->execute()) {
            $this->status_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT id AS status_id, current_status FROM " . $this->table . " ORDER BY id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT id AS status_id, current_status FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->status_id = $row['status_id'];
            $this->current_status = $row['current_status'];
            return true;
        }
        return false;
    }

    public function getStatusIdByName($status_name) {
        $query = "SELECT id AS status_id FROM " . $this->table . " WHERE current_status = :status";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status_name);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            return $row['status_id'];
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table . " SET current_status = :current_status WHERE id = :status_id";
        $stmt = $this->conn->prepare($query);
        $this->current_status = htmlspecialchars(strip_tags($this->current_status));
        $stmt->bindParam(':current_status', $this->current_status);
        $stmt->bindParam(':status_id', $this->status_id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>