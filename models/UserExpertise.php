<?php
/**
 * UserExpertise model - junction table between users and expertise
 */
require_once __DIR__ . '/../config/database.php';

class UserExpertise {
    private $conn;
    private $table = 'user_expertise';

    public $id;
    public $user_id;
    public $expertise_id;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function assign() {
        $query = "INSERT INTO " . $this->table . " (user_id, expertise_id) VALUES (:user_id, :expertise_id)";
        try {
            $stmt = $this->conn->prepare($query);
            // bind as integers to avoid implicit type issues
            $stmt->bindValue(':user_id', (int)$this->user_id, PDO::PARAM_INT);
            $stmt->bindValue(':expertise_id', (int)$this->expertise_id, PDO::PARAM_INT);
            if ($stmt->execute()) {
                try { $this->id = $this->conn->lastInsertId(); } catch (Exception $e) { $this->id = null; }
                return true;
            }
            $err = $stmt->errorInfo();
            // If duplicate entry (unique constraint) treat as success since mapping already exists
            if (isset($err[0]) && ($err[0] === '23000' || $err[0] === '23505')) {
                error_log("UserExpertise::assign duplicate ignored for user_id={$this->user_id}, expertise_id={$this->expertise_id}. SQLSTATE={$err[0]}; DriverErr={$err[1]}; Msg={$err[2]}");
                return true;
            }
            error_log("UserExpertise::assign execute returned false for user_id={$this->user_id}, expertise_id={$this->expertise_id}. SQLSTATE={$err[0]}; DriverErr={$err[1]}; Msg={$err[2]}");
            return false;
        } catch (PDOException $e) {
            // Postgres unique violation SQLSTATE is '23505' — treat as non-fatal (already assigned)
            $sqlstate = $e->getCode();
            if ($sqlstate === '23505' || $sqlstate === '23000') {
                error_log("UserExpertise::assign duplicate exception ignored for user_id={$this->user_id}, expertise_id={$this->expertise_id}. PDOException: " . $e->getMessage());
                return true;
            }
            error_log("UserExpertise::assign PDOException: " . $e->getMessage() . " for user_id={$this->user_id}, expertise_id={$this->expertise_id}");
            return false;
        }
    }

    public function remove($user_id, $expertise_id) {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id AND expertise_id = :expertise_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':expertise_id', $expertise_id);
        return $stmt->execute();
    }

    public function removeAllForUser($user_id) {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    public function getByUser($user_id) {
        // Some databases may use a different column name for expertise title (e.g. 'name' or 'expertise_name').
        // To avoid SQL errors due to mismatched column names, fetch expertise IDs first and then load each expertise row.
        $query = "SELECT expertise_id FROM " . $this->table . " WHERE user_id = :user_id ORDER BY id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $results = [];
        while ($row = $stmt->fetch()) {
            $eid = $row['expertise_id'];
            $q2 = "SELECT * FROM expertise WHERE id = :id";
            $s2 = $this->conn->prepare($q2);
            $s2->bindParam(':id', $eid);
            $s2->execute();
            if ($s2->rowCount() > 0) {
                $er = $s2->fetch(PDO::FETCH_ASSOC);
                // determine title field
                $title = '';
                if (isset($er['name'])) $title = $er['name'];
                elseif (isset($er['expertise_name'])) $title = $er['expertise_name'];
                elseif (isset($er['title'])) $title = $er['title'];
                elseif (isset($er['expertise'])) $title = $er['expertise'];
                $desc = isset($er['description']) ? $er['description'] : '';
                $eid = isset($er['id']) ? $er['id'] : (isset($er['expertise_id']) ? $er['expertise_id'] : null);
                $results[] = ['expertise_id' => $eid, 'expertise_name' => $title, 'description' => $desc];
            }
        }
        return $results; // return array for easier consumption
    }

    public function getUsersByExpertise($expertise_id) {
        $query = "SELECT u.id, u.first_name, u.last_name, u.email FROM " . $this->table . " ue JOIN users u ON ue.user_id = u.id WHERE ue.expertise_id = :expertise_id ORDER BY u.last_name, u.first_name";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':expertise_id', $expertise_id);
        $stmt->execute();
        return $stmt;
    }
}
?>
