<?php
/**
 * ResearchersProposal model - Links users to proposals (main_author, co_author)
 */
require_once __DIR__ . '/../config/database.php';

class ResearchersProposal {
    private $conn;
    private $table = 'researchers_proposal';
    
    public $id;
    public $researcher_id;
    public $proposal_id;
    public $researcher_role;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function assign() {
        $query = "INSERT INTO " . $this->table . " (researcher_id, proposal_id, researcher_role)
              VALUES (:researcher_id, :proposal_id, :researcher_role::researcher_role)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':researcher_id', $this->researcher_id);
        $stmt->bindParam(':proposal_id', $this->proposal_id);
        $stmt->bindParam(':researcher_role', $this->researcher_role);
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getResearchersByProposal($proposal_id) {
          $query = "SELECT rp.*, u.first_name, u.last_name, u.email, u.department
              FROM " . $this->table . " rp
              JOIN users u ON rp.researcher_id = u.id
              WHERE rp.proposal_id = :proposal_id
              ORDER BY rp.id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        return $stmt;
    }

    public function getProposalsByResearcher($user_id) {
          $query = "SELECT rp.*, p.research_title, p.submitted_at, ps.current_status
              FROM " . $this->table . " rp
              JOIN research_proposal p ON rp.proposal_id = p.id
              JOIN proposal_status ps ON p.status_id = ps.id
              WHERE rp.researcher_id = :user_id
              ORDER BY p.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt;
    }

    public function getMainAuthor($proposal_id) {
        $query = "SELECT u.* 
              FROM " . $this->table . " rp
              JOIN users u ON rp.researcher_id = u.id
              WHERE rp.proposal_id = :proposal_id 
              AND rp.researcher_role = 'main_author'::researcher_role
              LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }
        return false;
    }

    public function getCoAuthors($proposal_id) {
          $query = "SELECT u.* 
              FROM " . $this->table . " rp
              JOIN users u ON rp.researcher_id = u.id
              WHERE rp.proposal_id = :proposal_id 
              AND rp.researcher_role = 'co_author'::researcher_role
              ORDER BY u.id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        return $stmt;
    }

    public function updateRole() {
        $query = "UPDATE " . $this->table . "
                  SET researcher_role = :researcher_role::researcher_role
                  WHERE researcher_id = :researcher_id AND proposal_id = :proposal_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':researcher_role', $this->researcher_role);
        $stmt->bindParam(':researcher_id', $this->researcher_id);
        $stmt->bindParam(':proposal_id', $this->proposal_id);
        return $stmt->execute();
    }

    public function removeResearcher($user_id, $proposal_id) {
        $query = "DELETE FROM " . $this->table . " WHERE researcher_id = :researcher_id AND proposal_id = :proposal_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':researcher_id', $user_id);
        $stmt->bindParam(':proposal_id', $proposal_id);
        return $stmt->execute();
    }

    public function removeAllFromProposal($proposal_id) {
        $query = "DELETE FROM " . $this->table . " WHERE proposal_id = :proposal_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        return $stmt->execute();
    }

    public function isAssigned($user_id, $proposal_id) {
        $query = "SELECT id FROM " . $this->table . " WHERE researcher_id = :researcher_id AND proposal_id = :proposal_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':researcher_id', $user_id);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function countResearchers($proposal_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE proposal_id = :proposal_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['total'];
    }
}
?>