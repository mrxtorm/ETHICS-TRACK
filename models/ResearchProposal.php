<?php
/**
 * ResearchProposal model - Database operations for research_proposal table
 *
 * Matches DB schema: research_proposal.funds_id -> funds(id), research_proposal.type_id -> review_type(id)
 */
require_once __DIR__ . '/../config/database.php';

class ResearchProposal {
    private $conn;
    private $table = 'research_proposal';
    
    public $id;
    public $status_id;
    public $category_id;
    public $funds_id;
    public $type_id;
    public $research_title;
    public $research_document_path;
    public $proposed_start_date;
    public $proposed_end_date;
    public $submitted_at;
    // Joined fields
    public $current_status;
    public $category_name;
    public $funds_name;
    public $type_name;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $status_id = intval($this->status_id);
        $category_id = intval($this->category_id);
        if ($status_id <= 0 || $category_id <= 0) return false;

        $query = "INSERT INTO " . $this->table . " (status_id, category_id, funds_id, type_id, research_title, research_document_path, proposed_start_date, proposed_end_date)\n                  VALUES (:status_id, :category_id, :funds_id, :type_id, :research_title, :research_document_path, :proposed_start_date, :proposed_end_date)";
        $stmt = $this->conn->prepare($query);
        $this->research_title = htmlspecialchars(strip_tags($this->research_title));
        $this->research_document_path = htmlspecialchars(strip_tags($this->research_document_path));

        $funds_id = is_numeric($this->funds_id) ? intval($this->funds_id) : null;
        $type_id = is_numeric($this->type_id) ? intval($this->type_id) : null;

        $stmt->bindParam(':status_id', $status_id, PDO::PARAM_INT);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':funds_id', $funds_id, $funds_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':type_id', $type_id, $type_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindParam(':research_title', $this->research_title);
        $stmt->bindParam(':research_document_path', $this->research_document_path);
        $stmt->bindParam(':proposed_start_date', $this->proposed_start_date);
        $stmt->bindParam(':proposed_end_date', $this->proposed_end_date);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readAll() {
        $query =    "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name,\n 
                            u.first_name AS author_first_name, u.last_name AS author_last_name,\n 
                            u.position AS position, u.department AS department, u.course AS course\n 
                    FROM " . $this->table . " p\n                    
                    LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                    
                    LEFT JOIN research_category rc ON p.category_id = rc.id\n                    
                    LEFT JOIN funds f ON p.funds_id = f.id\n                    
                    LEFT JOIN review_type rt ON p.type_id = rt.id\n                    
                    LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role\n                    
                    LEFT JOIN users u ON rp.researcher_id = u.id\n                
                    ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query =    "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name,\n u.first_name AS author_first_name, u.last_name AS author_last_name,\n u.position AS position, u.department AS department, u.course AS course\n 
                    FROM " . $this->table . " p\n                    
                    LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                    
                    LEFT JOIN research_category rc ON p.category_id = rc.id\n                    
                    LEFT JOIN funds f ON p.funds_id = f.id\n                    
                    LEFT JOIN review_type rt ON p.type_id = rt.id\n                    
                    LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role\n                    
                    LEFT JOIN users u ON rp.researcher_id = u.id\n                
                    WHERE p.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->status_id = $row['status_id'];
            $this->category_id = $row['category_id'];
            $this->funds_id = $row['funds_id'] ?? null;
            $this->funds_name = $row['funds_name'] ?? null;
            $this->type_id = $row['type_id'] ?? null;
            $this->type_name = $row['type_name'] ?? null;
            $this->research_title = $row['research_title'];
            $this->research_document_path = $row['research_document_path'];
            $this->proposed_start_date = $row['proposed_start_date'] ?? null;
            $this->proposed_end_date = $row['proposed_end_date'] ?? null;
            $this->submitted_at = $row['submitted_at'];
            $this->current_status = $row['current_status'];
            $this->category_name = $row['category_name'];
            return true;
        }
        return false;
    }

    public function getByResearcher($user_id) {
        $query = "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name,\n                    u.first_name AS author_first_name, u.last_name AS author_last_name,\n                    u.position AS position, u.department AS department, u.course AS course\n                FROM " . $this->table . " p\n                    LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                    LEFT JOIN research_category rc ON p.category_id = rc.id\n                    LEFT JOIN funds f ON p.funds_id = f.id\n                    LEFT JOIN review_type rt ON p.type_id = rt.id\n                    INNER JOIN researchers_proposal rp ON p.id = rp.proposal_id\n                    LEFT JOIN users u ON rp.researcher_id = u.id AND rp.researcher_role = 'main_author'::researcher_role\n                WHERE rp.researcher_id = :user_id\n                ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function getByStatus($status_id) {
        $query = "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name,\n                    u.first_name AS author_first_name, u.last_name AS author_last_name,\n                    u.position AS position, u.department AS department, u.course AS course\n                FROM " . $this->table . " p\n                    LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                    LEFT JOIN research_category rc ON p.category_id = rc.id\n                    LEFT JOIN funds f ON p.funds_id = f.id\n                    LEFT JOIN review_type rt ON p.type_id = rt.id\n                    LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role\n                    LEFT JOIN users u ON rp.researcher_id = u.id\n                WHERE p.status_id = :status_id\n                ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status_id', $status_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function getFiltered($filters = []) {
        $query =    "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name, u.first_name AS author_first_name, u.last_name AS author_last_name,\n                 u.position AS position, u.department AS department, u.course AS course\n              
                    FROM " . $this->table . " p\n                  
                    LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                  
                    LEFT JOIN research_category rc ON p.category_id = rc.id\n                  
                    LEFT JOIN funds f ON p.funds_id = f.id\n                  
                    LEFT JOIN review_type rt ON p.type_id = rt.id\n                  
                    LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role\n                  
                    LEFT JOIN users u ON rp.researcher_id = u.id\n                  
                    WHERE 1=1";

        if (!empty($filters['status_id'])) {
            $query .= " AND p.status_id = :status_id";
        }
        if (!empty($filters['position'])) {
            $query .= " AND u.position = :position";
        }
        if (!empty($filters['department'])) {
            $query .= " AND u.department = :department";
        }
        if (!empty($filters['course'])) {
            $query .= " AND u.course = :course";
        }
        if (!empty($filters['category_id'])) {
            $query .= " AND p.category_id = :category_id";
        }
        if (!empty($filters['q'])) {
            $query .= " AND (p.research_title ILIKE :q OR (u.first_name || ' ' || u.last_name) ILIKE :q)";
        }
        $query .= " ORDER BY p.submitted_at DESC";

        $stmt = $this->conn->prepare($query);
        if (!empty($filters['status_id'])) {
            $stmt->bindParam(':status_id', $filters['status_id'], PDO::PARAM_INT);
        }
        if (!empty($filters['position'])) {
            $stmt->bindParam(':position', $filters['position']);
        }
        if (!empty($filters['department'])) {
            $stmt->bindParam(':department', $filters['department']);
        }
        if (!empty($filters['course'])) {
            $stmt->bindParam(':course', $filters['course']);
        }
        if (!empty($filters['category_id'])) {
            $stmt->bindParam(':category_id', $filters['category_id'], PDO::PARAM_INT);
        }
        if (!empty($filters['q'])) {
            $val = '%' . $filters['q'] . '%';
            $stmt->bindValue(':q', $val, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getByIds($ids = []) {
        $base = "SELECT p.*, ps.current_status, rc.category_name, f.source_of_funding AS funds_name, rt.review_type AS type_name, u.first_name AS author_first_name, u.last_name AS author_last_name,\n                 u.position AS position, u.department AS department, u.course AS course\n              FROM " . $this->table . " p\n                  LEFT JOIN proposal_status ps ON p.status_id = ps.id\n                  LEFT JOIN research_category rc ON p.category_id = rc.id\n                  LEFT JOIN funds f ON p.funds_id = f.id\n                  LEFT JOIN review_type rt ON p.type_id = rt.id\n                  LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role\n                  LEFT JOIN users u ON rp.researcher_id = u.id\n                  ";
        if (empty($ids)) {
            $query = $base . " WHERE 1=0 ORDER BY p.submitted_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $query = $base . " WHERE p.id IN (" . $placeholders . ") ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $i = 1;
        foreach ($ids as $val) {
            $stmt->bindValue($i, intval($val), PDO::PARAM_INT);
            $i++;
        }
        $stmt->execute();
        return $stmt;
    }

    public function update() {
        $query = "UPDATE " . $this->table . "\n                  SET status_id = :status_id,\n                      category_id = :category_id,\n                      funds_id = :funds_id,\n                      type_id = :type_id,\n                      research_title = :research_title,\n                      research_document_path = :research_document_path,\n                      proposed_start_date = :proposed_start_date,\n                      proposed_end_date = :proposed_end_date\n                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $this->research_title = htmlspecialchars(strip_tags($this->research_title));
        $this->research_document_path = htmlspecialchars(strip_tags($this->research_document_path));
        $funds_id = is_numeric($this->funds_id) ? intval($this->funds_id) : null;
        $type_id = is_numeric($this->type_id) ? intval($this->type_id) : null;
        $stmt->bindParam(':status_id', $this->status_id);
        $stmt->bindParam(':category_id', $this->category_id);
        $stmt->bindValue(':funds_id', $funds_id, $funds_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':type_id', $type_id, $type_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindParam(':research_title', $this->research_title);
        $stmt->bindParam(':research_document_path', $this->research_document_path);
        $stmt->bindParam(':proposed_start_date', $this->proposed_start_date);
        $stmt->bindParam(':proposed_end_date', $this->proposed_end_date);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    public function updateStatus($status_id) {
        $query = "UPDATE " . $this->table . " SET status_id = :status_id WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status_id', $status_id);
        $stmt->bindParam(':id', $this->id);
        if($stmt->execute()) {
            $this->status_id = $status_id;
            return true;
        }
        return false;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function search($search_term) {
        $search_term = "%{$search_term}%";
        $query = "SELECT p.*, ps.current_status, rc.category_name\n              FROM " . $this->table . " p\n              LEFT JOIN proposal_status ps ON p.status_id = ps.id\n              LEFT JOIN research_category rc ON p.category_id = rc.id\n              WHERE p.research_title ILIKE :search\n              ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':search', $search_term);
        $stmt->execute();
        return $stmt;
    }

    public function getReviews() {
        $query = "SELECT r.*, u.first_name, u.last_name, rt.review_type AS review_type \n                  FROM review r\n                  JOIN review_assignment ra ON r.assignment_id = ra.id\n                  JOIN users u ON ra.reviewer_id = u.id\n                  JOIN research_proposal p ON ra.proposal_id = p.id\n                  LEFT JOIN review_type rt ON p.type_id = rt.id\n                  WHERE ra.proposal_id = :proposal_id\n                  ORDER BY r.reviewed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $this->id);
        $stmt->execute();
        return $stmt;
    }
}
?>