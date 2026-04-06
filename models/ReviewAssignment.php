<?php
/**
 * ReviewAssignment model - Links a proposal to a reviewer with a deadline
 *
 * Handles: create, readAll, readOne, getByReviewer, getByProposal, getPendingAssignments,
 * getOverdueAssignments, isReviewerAssigned, getAssignmentStats.
 */
require_once __DIR__ . '/../config/database.php';

class ReviewAssignment {
    private $conn;
    private $table = 'review_assignment';
    
    public $id;
    public $proposal_id;
    public $reviewer_id;
    public $assigner_id;
    public $assigned_at;
    public $deadline;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " (proposal_id, reviewer_id, assigner_id, deadline)
                  VALUES (:proposal_id, :reviewer_id, :assigner_id, :deadline)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $this->proposal_id);
        $stmt->bindParam(':reviewer_id', $this->reviewer_id);
        $stmt->bindParam(':assigner_id', $this->assigner_id);
        $stmt->bindParam(':deadline', $this->deadline);
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT ra.*,
                p.research_title,
                p.id as proposal_id,
                u_author.first_name as author_first_name,
                u_author.last_name as author_last_name,
                p.submitted_at,
                rc.category_name,
                ps.current_status,
                CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name,
                u_reviewer.email as reviewer_email,
                CONCAT(u_admin.first_name, ' ', u_admin.last_name) as assigner_name,
                r.id as review_id,
                    r.result,
                    r.reviewed_at,
                    r.ec3_1, r.ec3_2, r.ec3_3, r.ec3_4, r.ec3_5, r.ec3_6, r.ec3_7, r.ec3_8, r.ec3_9, r.ec3_10, r.ec3_11, r.ec3_12
            FROM " . $this->table . " ra
            JOIN research_proposal p ON ra.proposal_id = p.id
            LEFT JOIN researchers_proposal rp ON p.id = rp.proposal_id AND rp.researcher_role = 'main_author'::researcher_role
            LEFT JOIN users u_author ON rp.researcher_id = u_author.id
            JOIN research_category rc ON p.category_id = rc.id
            JOIN proposal_status ps ON p.status_id = ps.id
            JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id
            JOIN users u_admin ON ra.assigner_id = u_admin.id
            LEFT JOIN review r ON ra.id = r.assignment_id
            ORDER BY ra.assigned_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT ra.*,
                         p.research_title,
                         p.research_document_path,
                         CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name,
                         u_reviewer.email as reviewer_email,
                         CONCAT(u_admin.first_name, ' ', u_admin.last_name) as assigner_name
                  FROM " . $this->table . " ra
                  JOIN research_proposal p ON ra.proposal_id = p.id
                  JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id
                  JOIN users u_admin ON ra.assigner_id = u_admin.id
                  WHERE ra.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->proposal_id = $row['proposal_id'];
            $this->reviewer_id = $row['reviewer_id'];
            $this->assigner_id = $row['assigner_id'];
            $this->assigned_at = $row['assigned_at'];
            $this->deadline = $row['deadline'];
            return true;
        }
        return false;
    }

    public function getByReviewer($reviewer_id) {
         $query = "SELECT ra.*,
                    p.research_title,
                    p.research_document_path,
                    CONCAT(u_admin.first_name, ' ', u_admin.last_name) as assigner_name,
                    r.id as review_id,
                    r.result,
                    r.reviewed_at
                FROM " . $this->table . " ra
                JOIN research_proposal p ON ra.proposal_id = p.id
                JOIN users u_admin ON ra.assigner_id = u_admin.id
                LEFT JOIN review r ON ra.id = r.assignment_id
                WHERE ra.reviewer_id = :reviewer_id
                ORDER BY ra.deadline ASC, ra.assigned_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':reviewer_id', $reviewer_id);
        $stmt->execute();
        return $stmt;
    }

    public function getByProposal($proposal_id) {
        $query = "SELECT ra.*,
                        p.research_title,
                        p.research_document_path,
                        p.submitted_at,
                        rc.category_name,
                        ps.current_status,
                        CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name,
                        u_reviewer.email as reviewer_email,
                        u_reviewer.department as reviewer_department,
                        CONCAT(u_admin.first_name, ' ', u_admin.last_name) as admin_name,
                        r.id as review_id,
                        r.result,
                        r.reviewed_at,
                        r.comments
                FROM " . $this->table . " ra
                JOIN research_proposal p ON ra.proposal_id = p.id
                JOIN research_category rc ON p.category_id = rc.id
                JOIN proposal_status ps ON p.status_id = ps.id
                JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id
                JOIN users u_admin ON ra.assigner_id = u_admin.id
                LEFT JOIN review r ON ra.id = r.assignment_id
                WHERE ra.proposal_id = :proposal_id
                ORDER BY ra.assigned_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Get assignments for multiple proposal IDs in a single query
     * Returns PDOStatement with rows including proposal_id and reviewer_name
     * @param array $proposalIds
     * @return PDOStatement|false
     */
    public function getByProposalIds($proposalIds = []) {
        if (empty($proposalIds) || !is_array($proposalIds)) return false;
        // build placeholders
        $placeholders = implode(',', array_fill(0, count($proposalIds), '?'));
        $query = "SELECT ra.proposal_id, CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name " .
                 "FROM " . $this->table . " ra " .
                 "JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id " .
                 "WHERE ra.proposal_id IN ($placeholders) " .
                 "ORDER BY ra.assigned_at DESC";
        $stmt = $this->conn->prepare($query);
        foreach (array_values($proposalIds) as $i => $pid) {
            $stmt->bindValue($i+1, $pid);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getPendingAssignments() {
        $query = "SELECT ra.*,
                p.research_title,
                CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name,
                u_reviewer.email as reviewer_email,
                (ra.deadline - CURRENT_DATE) as days_remaining
            FROM " . $this->table . " ra
            JOIN research_proposal p ON ra.proposal_id = p.id
            JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id
            LEFT JOIN review r ON ra.id = r.assignment_id
            WHERE r.id IS NULL
            ORDER BY ra.deadline ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function getOverdueAssignments() {
        $query = "SELECT ra.*,
                        p.research_title,
                        CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name,
                        u_reviewer.email as reviewer_email,
                        (CURRENT_DATE - ra.deadline) as days_overdue
                FROM " . $this->table . " ra
                JOIN research_proposal p ON ra.proposal_id = p.id
                JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id
                LEFT JOIN review r ON ra.id = r.assignment_id
                WHERE r.id IS NULL 
                AND ra.deadline < CURRENT_DATE
                ORDER BY ra.deadline";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function updateDeadline() {
        $query = "UPDATE " . $this->table . " SET deadline = :deadline WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':deadline', $this->deadline);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    /** Update reviewer and deadline for an assignment */
    public function update() {
        $query = "UPDATE " . $this->table . " SET reviewer_id = :reviewer_id, deadline = :deadline WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':reviewer_id', $this->reviewer_id);
        $stmt->bindParam(':deadline', $this->deadline);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    /** Check if a reviewer is assigned to the proposal in a different assignment */
    public function isReviewerAssignedExcept($proposal_id, $reviewer_id, $exclude_assignment_id) {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE proposal_id = :proposal_id AND reviewer_id = :reviewer_id AND id != :exclude_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->bindParam(':reviewer_id', $reviewer_id);
        $stmt->bindParam(':exclude_id', $exclude_assignment_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function isReviewerAssigned($proposal_id, $reviewer_id) {
        $query = "SELECT id FROM " . $this->table . " 
                  WHERE proposal_id = :proposal_id AND reviewer_id = :reviewer_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':proposal_id', $proposal_id);
        $stmt->bindParam(':reviewer_id', $reviewer_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getAssignmentStats() {
        $stats = [];
                $query = "SELECT COUNT(*) as total FROM " . $this->table;
        $stmt = $this->conn->query($query);
        $stats['total'] = $stmt->fetch()['total'];
                $query = "SELECT 
                                        COUNT(r.id) as completed,
                                        COUNT(*) - COUNT(r.id) as pending
                                    FROM " . $this->table . " ra
                                    LEFT JOIN review r ON ra.id = r.assignment_id";
        $stmt = $this->conn->query($query);
        $stats['status'] = $stmt->fetch();
                $query = "SELECT COUNT(*) as overdue
                                    FROM " . $this->table . " ra
                                    LEFT JOIN review r ON ra.id = r.assignment_id
                                    WHERE r.id IS NULL AND ra.deadline < CURRENT_DATE";
        $stmt = $this->conn->query($query);
        $stats['overdue'] = $stmt->fetch()['overdue'];
        return $stats;
    }

    /**
     * Get filtered assignments based on reviewer, status, category, department, course
     * @param array $filters
     * @return PDOStatement
     */
    public function getFiltered($filters = []) {
        // Select assignments with related proposal, reviewer and review info
        $query = "SELECT ra.*, p.research_title, p.submitted_at, rc.category_name, ps.current_status, " .
             "CONCAT(u_reviewer.first_name, ' ', u_reviewer.last_name) as reviewer_name, u_reviewer.email as reviewer_email, u_reviewer.department as reviewer_department, " .
             "r.id as review_id, r.result, r.reviewed_at, r.ec3_1, r.ec3_2, r.ec3_3, r.ec3_4, r.ec3_5, r.ec3_6, r.ec3_7, r.ec3_8, r.ec3_9, r.ec3_10, r.ec3_11, r.ec3_12 " .
             "FROM " . $this->table . " ra " .
             "JOIN research_proposal p ON ra.proposal_id = p.id " .
             "LEFT JOIN research_category rc ON p.category_id = rc.id " .
             "LEFT JOIN proposal_status ps ON p.status_id = ps.id " .
             "JOIN users u_reviewer ON ra.reviewer_id = u_reviewer.id " .
             "LEFT JOIN review r ON ra.id = r.assignment_id ";

        $clauses = [];
        // reviewer search (matches reviewer name, reviewer email or proposal title)
        if (!empty($filters['reviewer'])) {
            $clauses[] = "( (u_reviewer.first_name || ' ' || u_reviewer.last_name) ILIKE :reviewer OR u_reviewer.email ILIKE :reviewer OR p.research_title ILIKE :reviewer )";
        }
        // filter by review result: 'approved', 'rejected', or 'under_review' (no review)
        if (!empty($filters['result'])) {
            if ($filters['result'] === 'under_review') {
                $clauses[] = '(r.id IS NULL OR r.result IS NULL)';
            } else {
                $clauses[] = 'LOWER(r.result) = LOWER(:result)';
            }
        }

        if (count($clauses) > 0) {
            $query .= ' WHERE ' . implode(' AND ', $clauses);
        }

        // time ordering: default by assigned_at DESC, allow asc
        $order = 'ra.assigned_at DESC';
        if (!empty($filters['time_order']) && strtolower($filters['time_order']) === 'asc') {
            $order = 'ra.assigned_at ASC';
        }
        $query .= ' ORDER BY ' . $order;

        $stmt = $this->conn->prepare($query);
        if (!empty($filters['reviewer'])) {
            $val = '%' . $filters['reviewer'] . '%';
            $stmt->bindValue(':reviewer', $val, PDO::PARAM_STR);
        }
        if (!empty($filters['result']) && $filters['result'] !== 'under_review') {
            $stmt->bindValue(':result', $filters['result'], PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt;
    }
}
?>