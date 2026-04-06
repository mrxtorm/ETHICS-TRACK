<?php
/**
 * Review model - A reviewer's decision and comments for one assignment
 */
require_once __DIR__ . '/../config/database.php';

class Review {
    private $conn;
    private $table = 'review';
    
    public $id;
    public $assignment_id;
    public $result;
    public $comments;
    public $review_document_path;
    public $reviewed_at;
    // Joined data
    public $proposal_id;
    public $research_title;
    // Ethical consideration fields (EC3.1..EC3.12)
    public $ec3_1;
    public $ec3_2;
    public $ec3_3;
    public $ec3_4;
    public $ec3_5;
    public $ec3_6;
    public $ec3_7;
    public $ec3_8;
    public $ec3_9;
    public $ec3_10;
    public $ec3_11;
    public $ec3_12;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table . ' (assignment_id, result, comments, review_document_path, ec3_1, ec3_2, ec3_3, ec3_4, ec3_5, ec3_6, ec3_7, ec3_8, ec3_9, ec3_10, ec3_11, ec3_12) VALUES (:assignment_id, :result::review_result, :comments, :review_document_path, :ec31, :ec32, :ec33, :ec34, :ec35, :ec36, :ec37, :ec38, :ec39, :ec310, :ec311, :ec312)';
        $stmt = $this->conn->prepare($query);
        $this->comments = htmlspecialchars(strip_tags($this->comments));
        $this->review_document_path = htmlspecialchars(strip_tags($this->review_document_path));
        // sanitize ethical fields
        $this->ec3_1 = htmlspecialchars(strip_tags($this->ec3_1));
        $this->ec3_2 = htmlspecialchars(strip_tags($this->ec3_2));
        $this->ec3_3 = htmlspecialchars(strip_tags($this->ec3_3));
        $this->ec3_4 = htmlspecialchars(strip_tags($this->ec3_4));
        $this->ec3_5 = htmlspecialchars(strip_tags($this->ec3_5));
        $this->ec3_6 = htmlspecialchars(strip_tags($this->ec3_6));
        $this->ec3_7 = htmlspecialchars(strip_tags($this->ec3_7));
        $this->ec3_8 = htmlspecialchars(strip_tags($this->ec3_8));
        $this->ec3_9 = htmlspecialchars(strip_tags($this->ec3_9));
        $this->ec3_10 = htmlspecialchars(strip_tags($this->ec3_10));
        $this->ec3_11 = htmlspecialchars(strip_tags($this->ec3_11));
        $this->ec3_12 = htmlspecialchars(strip_tags($this->ec3_12));
        $stmt->bindParam(':assignment_id', $this->assignment_id);
        $stmt->bindParam(':result', $this->result);
        $stmt->bindParam(':comments', $this->comments);
        $stmt->bindParam(':review_document_path', $this->review_document_path);
        $stmt->bindParam(':ec31', $this->ec3_1);
        $stmt->bindParam(':ec32', $this->ec3_2);
        $stmt->bindParam(':ec33', $this->ec3_3);
        $stmt->bindParam(':ec34', $this->ec3_4);
        $stmt->bindParam(':ec35', $this->ec3_5);
        $stmt->bindParam(':ec36', $this->ec3_6);
        $stmt->bindParam(':ec37', $this->ec3_7);
        $stmt->bindParam(':ec38', $this->ec3_8);
        $stmt->bindParam(':ec39', $this->ec3_9);
        $stmt->bindParam(':ec310', $this->ec3_10);
        $stmt->bindParam(':ec311', $this->ec3_11);
        $stmt->bindParam(':ec312', $this->ec3_12);
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT r.*, ra.proposal_id, p.research_title, rt.review_type AS review_type, CONCAT(u.first_name, ' ', u.last_name) as reviewer_name, u.email as reviewer_email FROM " . $this->table . " r JOIN review_assignment ra ON r.assignment_id = ra.id JOIN research_proposal p ON ra.proposal_id = p.id LEFT JOIN review_type rt ON p.type_id = rt.id JOIN users u ON ra.reviewer_id = u.id ORDER BY r.reviewed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT r.*, ra.proposal_id, p.research_title, p.research_document_path as proposal_document, rt.review_type AS review_type, CONCAT(u.first_name, ' ', u.last_name) as reviewer_name, u.email as reviewer_email FROM " . $this->table . " r JOIN review_assignment ra ON r.assignment_id = ra.id JOIN research_proposal p ON ra.proposal_id = p.id LEFT JOIN review_type rt ON p.type_id = rt.id JOIN users u ON ra.reviewer_id = u.id WHERE r.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->assignment_id = $row['assignment_id'];
            $this->result = $row['result'];
            $this->comments = $row['comments'];
            $this->review_document_path = $row['review_document_path'];
            $this->reviewed_at = $row['reviewed_at'];
            $this->proposal_id = $row['proposal_id'];
            $this->research_title = $row['research_title'];
            // load ethical fields (column names include dot)
            $this->ec3_1 = isset($row['ec3_1']) ? $row['ec3_1'] : null;
            $this->ec3_2 = isset($row['ec3_2']) ? $row['ec3_2'] : null;
            $this->ec3_3 = isset($row['ec3_3']) ? $row['ec3_3'] : null;
            $this->ec3_4 = isset($row['ec3_4']) ? $row['ec3_4'] : null;
            $this->ec3_5 = isset($row['ec3_5']) ? $row['ec3_5'] : null;
            $this->ec3_6 = isset($row['ec3_6']) ? $row['ec3_6'] : null;
            $this->ec3_7 = isset($row['ec3_7']) ? $row['ec3_7'] : null;
            $this->ec3_8 = isset($row['ec3_8']) ? $row['ec3_8'] : null;
            $this->ec3_9 = isset($row['ec3_9']) ? $row['ec3_9'] : null;
            $this->ec3_10 = isset($row['ec3_10']) ? $row['ec3_10'] : null;
            $this->ec3_11 = isset($row['ec3_11']) ? $row['ec3_11'] : null;
            $this->ec3_12 = isset($row['ec3_12']) ? $row['ec3_12'] : null;
            return true;
        }
        return false;
    }

    public function getByAssignment($assignment_id) {
        $query = "SELECT * FROM " . $this->table . " WHERE assignment_id = :assignment_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':assignment_id', $assignment_id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->assignment_id = $row['assignment_id'];
            $this->result = $row['result'];
            $this->comments = $row['comments'];
            $this->review_document_path = $row['review_document_path'];
            $this->reviewed_at = $row['reviewed_at'];
            return true;
        }
        return false;
    }

    public function getByProposal($proposal_id) {
        $query = "SELECT r.*, rt.review_type AS review_type, CONCAT(u.first_name, ' ', u.last_name) as reviewer_name FROM " . $this->table . " r JOIN review_assignment ra ON r.assignment_id = ra.id JOIN research_proposal p ON ra.proposal_id = p.id LEFT JOIN review_type rt ON p.type_id = rt.id JOIN users u ON ra.reviewer_id = u.id WHERE ra.proposal_id = :proposal_id ORDER BY r.reviewed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        return $stmt;
    }

    public function getByReviewer($reviewer_id) {
        $query = "SELECT r.id as review_id, r.*, p.research_title, ra.proposal_id, rt.review_type AS review_type FROM " . $this->table . " r JOIN review_assignment ra ON r.assignment_id = ra.id JOIN research_proposal p ON ra.proposal_id = p.id LEFT JOIN review_type rt ON p.type_id = rt.id WHERE ra.reviewer_id = :reviewer_id ORDER BY r.reviewed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':reviewer_id', $reviewer_id);
        $stmt->execute();
        return $stmt;
    }

    public function update() {
        $query = 'UPDATE ' . $this->table . ' SET result = :result::review_result, comments = :comments, review_document_path = :review_document_path, ec3_1 = :ec31, ec3_2 = :ec32, ec3_3 = :ec33, ec3_4 = :ec34, ec3_5 = :ec35, ec3_6 = :ec36, ec3_7 = :ec37, ec3_8 = :ec38, ec3_9 = :ec39, ec3_10 = :ec310, ec3_11 = :ec311, ec3_12 = :ec312 WHERE id = :id';
        $stmt = $this->conn->prepare($query);
        $this->comments = htmlspecialchars(strip_tags($this->comments));
        $this->review_document_path = htmlspecialchars(strip_tags($this->review_document_path));
        // sanitize ethical fields
        $this->ec3_1 = htmlspecialchars(strip_tags($this->ec3_1));
        $this->ec3_2 = htmlspecialchars(strip_tags($this->ec3_2));
        $this->ec3_3 = htmlspecialchars(strip_tags($this->ec3_3));
        $this->ec3_4 = htmlspecialchars(strip_tags($this->ec3_4));
        $this->ec3_5 = htmlspecialchars(strip_tags($this->ec3_5));
        $this->ec3_6 = htmlspecialchars(strip_tags($this->ec3_6));
        $this->ec3_7 = htmlspecialchars(strip_tags($this->ec3_7));
        $this->ec3_8 = htmlspecialchars(strip_tags($this->ec3_8));
        $this->ec3_9 = htmlspecialchars(strip_tags($this->ec3_9));
        $this->ec3_10 = htmlspecialchars(strip_tags($this->ec3_10));
        $this->ec3_11 = htmlspecialchars(strip_tags($this->ec3_11));
        $this->ec3_12 = htmlspecialchars(strip_tags($this->ec3_12));
        $stmt->bindParam(':result', $this->result);
        $stmt->bindParam(':comments', $this->comments);
        $stmt->bindParam(':review_document_path', $this->review_document_path);
        $stmt->bindParam(':ec31', $this->ec3_1);
        $stmt->bindParam(':ec32', $this->ec3_2);
        $stmt->bindParam(':ec33', $this->ec3_3);
        $stmt->bindParam(':ec34', $this->ec3_4);
        $stmt->bindParam(':ec35', $this->ec3_5);
        $stmt->bindParam(':ec36', $this->ec3_6);
        $stmt->bindParam(':ec37', $this->ec3_7);
        $stmt->bindParam(':ec38', $this->ec3_8);
        $stmt->bindParam(':ec39', $this->ec3_9);
        $stmt->bindParam(':ec310', $this->ec3_10);
        $stmt->bindParam(':ec311', $this->ec3_11);
        $stmt->bindParam(':ec312', $this->ec3_12);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function assignmentHasReview($assignment_id) {
        $query = "SELECT id FROM " . $this->table . " WHERE assignment_id = :assignment_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':assignment_id', $assignment_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Clear review results for all reviews related to a proposal.
     * This resets the review fields so a resubmitted document does not show the old decision.
     */
    public function clearByProposal($proposal_id) {
        // Find assignments for the proposal
        $q = "SELECT id FROM review_assignment WHERE proposal_id = :proposal_id";
        $s = $this->conn->prepare($q);
        $s->bindParam(':proposal_id', $proposal_id);
        $s->execute();
        $ids = [];
        while ($r = $s->fetch()) {
            $ids[] = $r['id'];
        }
        if (empty($ids)) return true;
        // Build placeholders
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $query = "UPDATE " . $this->table . " SET result = NULL, comments = '', review_document_path = NULL, reviewed_at = NULL WHERE assignment_id IN (" . $placeholders . ")";
        $stmt = $this->conn->prepare($query);
        $i = 1;
        foreach ($ids as $val) {
            $stmt->bindValue($i, $val, PDO::PARAM_INT);
            $i++;
        }
        return $stmt->execute();
    }
}
?>