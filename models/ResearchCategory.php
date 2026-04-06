<?php
/**
 * ResearchCategory model - Lookup table for proposal categories (e.g. Medicine, Engineering)
 */
require_once __DIR__ . '/../config/database.php';

class ResearchCategory {
    private $conn;
    private $table = 'research_category';
    
    public $category_id;
    public $category_name;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " (category_name) VALUES (:category_name)";
        $stmt = $this->conn->prepare($query);
        $this->category_name = htmlspecialchars(strip_tags($this->category_name));
        $stmt->bindParam(':category_name', $this->category_name);
        if($stmt->execute()) {
            $this->category_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT id AS category_id, category_name FROM " . $this->table . " ORDER BY category_name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT id AS category_id, category_name FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->category_id = $row['category_id'];
            $this->category_name = $row['category_name'];
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table . " SET category_name = :category_name WHERE id = :category_id";
        $stmt = $this->conn->prepare($query);
        $this->category_name = htmlspecialchars(strip_tags($this->category_name));
        $stmt->bindParam(':category_name', $this->category_name);
        $stmt->bindParam(':category_id', $this->category_id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function nameExists($name) {
        $query = "SELECT id FROM " . $this->table . " WHERE category_name = :name";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?>