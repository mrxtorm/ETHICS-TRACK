<?php
/**
 * User model - Database operations for the users table
 *
 * Handles: create, read one/all, update, delete, findByEmail, getUsersByRole, emailExists, canDelete.
 * Passwords are hashed with password_hash() before storing.
 */
require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    private $table = 'users';
    
    public $id;
    public $first_name;
    public $last_name;
    public $email;
    public $password;
    public $phone_number;
    public $role;
    public $department;
    public $course;
    public $position;
    public $lastError;
    
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . "\n            (first_name, last_name, email, password, phone_number, role, department, course, position)\n            VALUES\n            (:first_name, :last_name, :email, :password, :phone_number, :role, :department, :course, :position)";

        $stmt = $this->conn->prepare($query);

        // sanitize inputs
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone_number = htmlspecialchars(strip_tags($this->phone_number));
        $this->department = htmlspecialchars(strip_tags($this->department));
        $this->course = htmlspecialchars(strip_tags($this->course));
        $this->position = htmlspecialchars(strip_tags($this->position));

        // hash password
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        // bind params
        $stmt->bindParam(':first_name', $this->first_name);
        $stmt->bindParam(':last_name', $this->last_name);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':phone_number', $this->phone_number);
        $stmt->bindParam(':role', $this->role);
        $stmt->bindParam(':department', $this->department);
        $stmt->bindParam(':course', $this->course);
        $stmt->bindParam(':position', $this->position);

        try {
            if ($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
            $err = $stmt->errorInfo();
            $this->lastError = isset($err[2]) ? $err[2] : implode(' | ', $err);
            error_log('User::create - execute returned false: ' . $this->lastError);
            return false;
        } catch (PDOException $e) {
            // Log useful, non-sensitive details to help debugging (don't log the raw password)
            $params = [
                'first_name' => $this->first_name,
                'last_name' => $this->last_name,
                'email' => $this->email,
                'phone_number' => $this->phone_number,
                'role' => $this->role,
                'department' => $this->department,
                'course' => $this->course,
                'position' => $this->position
            ];
            $this->lastError = $e->getMessage();
            error_log('User::create exception: ' . $this->lastError . ' | SQL: ' . $query . ' | Params: ' . json_encode($params));
            return false;
        }
    }

    public function getAll() {
        $query = "SELECT id, first_name, last_name, email, phone_number, role, department, course, position, created_at FROM " . $this->table . " ORDER BY last_name, first_name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readAll($role = null) {
        $query = "SELECT id, first_name, last_name, email, phone_number, role, department, course, position, created_at FROM " . $this->table;
        if($role) {
            $query .= " WHERE role = :role ORDER BY last_name, first_name";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':role', $role);
        } else {
            $query .= " ORDER BY last_name, first_name";
            $stmt = $this->conn->prepare($query);
        }
        $stmt->execute();
        return $stmt;
    }

    /**
     * Get users filtered by optional criteria: role, department, course, position
     * @param array $filters ['role'=>..., 'department'=>..., 'course'=>..., 'position'=>...]
     * @return PDOStatement
     */
    public function getFiltered($filters = []) {
        $query = "SELECT id, first_name, last_name, email, phone_number, role, department, course, position, created_at FROM " . $this->table;
        $clauses = [];
        if (!empty($filters['role'])) {
            $clauses[] = "role = :role";
        }
        if (!empty($filters['department'])) {
            $clauses[] = "department = :department";
        }
        if (!empty($filters['course'])) {
            $clauses[] = "course = :course";
        }
        if (!empty($filters['position'])) {
            $clauses[] = "position = :position";
        }
        if (count($clauses) > 0) {
            $query .= " WHERE " . implode(' AND ', $clauses);
        }
        $query .= " ORDER BY last_name, first_name";

        $stmt = $this->conn->prepare($query);
        if (!empty($filters['role'])) {
            $stmt->bindParam(':role', $filters['role']);
        }
        if (!empty($filters['department'])) {
            $stmt->bindParam(':department', $filters['department']);
        }
        if (!empty($filters['course'])) {
            $stmt->bindParam(':course', $filters['course']);
        }
        if (!empty($filters['position'])) {
            $stmt->bindParam(':position', $filters['position']);
        }
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT id, first_name, last_name, email, password, phone_number, role, department, course, position, created_at FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->email = $row['email'];
            $this->password = $row['password'];
            $this->phone_number = $row['phone_number'];
            $this->role = $row['role'];
            $this->department = $row['department'];
            $this->course = $row['course'] ?? null;
            $this->position = $row['position'];
            $this->created_at = $row['created_at'];
            return true;
        }
        return false;
    }

    public function findByEmail($email) {
        $query = "SELECT id, first_name, last_name, email, password, phone_number, role, department, course, position, created_at FROM " . $this->table . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $this->id = $row['id'];
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->email = $row['email'];
            $this->password = $row['password'];
            $this->phone_number = $row['phone_number'];
            $this->role = $row['role'];
            $this->department = $row['department'];
            $this->course = $row['course'] ?? null;
            $this->position = $row['position'];
            $this->created_at = $row['created_at'];
            return true;
        }
        return false;
    }

    public function update() {
        // If password is provided on the object, include it in the update and hash it
        $setParts = [
            'first_name = :first_name',
            'last_name = :last_name',
            'email = :email',
            'phone_number = :phone_number',
            'role = :role',
            'department = :department',
            'course = :course',
            'position = :position'
        ];
        $includePassword = !empty($this->password);
        if ($includePassword) {
            $setParts[] = 'password = :password';
        }
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone_number = htmlspecialchars(strip_tags($this->phone_number));
        $this->department = htmlspecialchars(strip_tags($this->department));
        $this->course = htmlspecialchars(strip_tags($this->course));
        $this->position = htmlspecialchars(strip_tags($this->position));
        $stmt->bindParam(':first_name', $this->first_name);
        $stmt->bindParam(':last_name', $this->last_name);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':phone_number', $this->phone_number);
        $stmt->bindParam(':role', $this->role);
        $stmt->bindParam(':department', $this->department);
        $stmt->bindParam(':course', $this->course);
        $stmt->bindParam(':position', $this->position);
        if ($includePassword) {
            // hash password before binding
            $hashed = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bindParam(':password', $hashed);
        }
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getUsersByRole($role) {
        // Try a set of possible expertise column names to be resilient across schemas
        $candidateCols = ['name', 'expertise_name', 'title', 'expertise'];
        foreach ($candidateCols as $col) {
            $query = "SELECT u.id, u.first_name, u.last_name, u.email, u.department, (\n                SELECT COALESCE(string_agg(e2." . $col . ", ', '), '')\n                FROM user_expertise ue2\n                JOIN expertise e2 ON ue2.expertise_id = e2.id\n                WHERE ue2.user_id = u.id\n            ) AS expertise\n            FROM " . $this->table . " u\n            WHERE u.role = :role\n            ORDER BY u.last_name, u.first_name";
            try {
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':role', $role);
                $stmt->execute();
                return $stmt;
            } catch (PDOException $e) {
                // try next candidate
                continue;
            }
        }

        // Final fallback: return users without expertise aggregation
        $fallback = "SELECT u.id, u.first_name, u.last_name, u.email, u.department, '' AS expertise FROM " . $this->table . " u WHERE u.role = :role ORDER BY u.last_name, u.first_name";
        $stmt2 = $this->conn->prepare($fallback);
        $stmt2->bindParam(':role', $role);
        $stmt2->execute();
        return $stmt2;
    }

    /**
     * Search users by name or email (case-insensitive). Returns PDOStatement.
     * Useful for AJAX live-search. Limits results for performance.
     */
    public function searchByNameOrEmail($q, $role = 'researcher', $limit = 50, $excludeId = null) {
        $query = "SELECT id, first_name, last_name, email FROM " . $this->table . "\n"
               . "WHERE role = :role AND (first_name ILIKE :q OR last_name ILIKE :q OR email ILIKE :q)\n";
        if (!empty($excludeId)) {
            $query .= "AND id != :excludeId\n";
        }
        $query .= "ORDER BY last_name, first_name LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $qparam = '%' . $q . '%';
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':q', $qparam);
        if (!empty($excludeId)) {
            $stmt->bindParam(':excludeId', $excludeId, PDO::PARAM_INT);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function updateRole($user_id, $new_role) {
        $query = "UPDATE users SET role = :role WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':role', $new_role);
        $stmt->bindParam(':id', $user_id);
        return $stmt->execute();
    }

    /**
     * Check if a user with the same first+last name and role exists.
     * If $excludeId is provided, exclude that user_id (useful for updates).
     */
    public function fullNameExists($first_name, $last_name, $role, $excludeId = null) {
        $query = "SELECT id FROM " . $this->table . " WHERE first_name = :first_name AND last_name = :last_name AND role = :role";
        if ($excludeId) {
            $query .= " AND id != :excludeId";
        }
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':role', $role);
        if ($excludeId) {
            $stmt->bindParam(':excludeId', $excludeId);
        }
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function canDelete($id) {
        // Check if user is assigned as reviewer in any assignment
        $query = "SELECT id FROM review_assignment WHERE reviewer_id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            return false;
        }
        // Check if user is author (main or co) in any proposal
        $query = "SELECT id FROM researchers_proposal WHERE researcher_id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            return false;
        }
        return true;
    }
}
?>