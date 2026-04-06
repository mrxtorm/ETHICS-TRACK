<?php
require_once __DIR__ . '/../config/database.php';

class ReviewType {
    private $conn;
    private $table = 'review_type';

    public $id;
    public $review_type;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>