<?php
/**
 * Expertise model - lookup table for reviewer expertise areas
 */
require_once __DIR__ . '/../config/database.php';

class Expertise {
    private $conn;
    private $table = 'expertise';

    public $id;
    public $name;
    public $description;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create() {
        $name = htmlspecialchars(strip_tags((string)($this->name ?? '')));
        $description = htmlspecialchars(strip_tags((string)($this->description ?? '')));

        // Try insert variants. Some schemas only have a single column for the title (no description).
        $insertVariants = [
            // with description column (if present)
            "INSERT INTO " . $this->table . " (expertise_name, description) VALUES (:name, :description)",
            "INSERT INTO " . $this->table . " (name, description) VALUES (:name, :description)",
            "INSERT INTO " . $this->table . " (title, description) VALUES (:name, :description)",
            "INSERT INTO " . $this->table . " (expertise, description) VALUES (:name, :description)",
            // without description column (single-column tables)
            "INSERT INTO " . $this->table . " (expertise_name) VALUES (:name)",
            "INSERT INTO " . $this->table . " (name) VALUES (:name)",
            "INSERT INTO " . $this->table . " (title) VALUES (:name)",
            "INSERT INTO " . $this->table . " (expertise) VALUES (:name)"
        ];

        foreach ($insertVariants as $q) {
            try {
                $stmt = $this->conn->prepare($q);
                $stmt->bindParam(':name', $name);
                if (strpos($q, ':description') !== false) {
                    $stmt->bindParam(':description', $description);
                }
                if ($stmt->execute()) {
                    // Try to resolve the inserted id reliably across DB drivers/schemas
                    $foundId = $this->getIdByName($name);
                    if ($foundId) {
                        $this->id = $foundId;
                    } else {
                        // fall back to lastInsertId when available
                        try {
                            $this->id = $this->conn->lastInsertId();
                        } catch (Exception $e) {
                            $this->id = null;
                        }
                    }
                    return true;
                }
            } catch (PDOException $e) {
                error_log("Expertise::create query failed (" . $q . "): " . $e->getMessage());
                continue;
            }
        }
        error_log("Expertise::create failed for name: " . $name);
        return false;
    }

    /**
     * Find an expertise ID by name using common column variants.
     * Returns the id (int) if found, or false otherwise.
     */
    public function getIdByName($name) {
        $name = trim($name);
        $queries = [
            "SELECT id FROM " . $this->table . " WHERE name = :name LIMIT 1",
            "SELECT id FROM " . $this->table . " WHERE expertise_name = :name LIMIT 1",
            "SELECT id FROM " . $this->table . " WHERE title = :name LIMIT 1",
            "SELECT id FROM " . $this->table . " WHERE expertise = :name LIMIT 1",
            // last resort: try to match lower-cased
            "SELECT id FROM " . $this->table . " WHERE LOWER(name) = LOWER(:name) LIMIT 1",
            "SELECT id FROM " . $this->table . " WHERE LOWER(expertise_name) = LOWER(:name) LIMIT 1"
        ];
        foreach ($queries as $q) {
            try {
                $stmt = $this->conn->prepare($q);
                $stmt->bindParam(':name', $name);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    $r = $stmt->fetch();
                    return $r['id'];
                }
            } catch (PDOException $e) {
                continue;
            }
        }
        return false;
    }

    public function readAll() {
        // Try common column name variants to support different DB schemas
        $queries = [
            "SELECT id, name, description FROM " . $this->table . " ORDER BY id ASC",
            "SELECT id, expertise_name AS name, description FROM " . $this->table . " ORDER BY id ASC",
            "SELECT id, title AS name, description FROM " . $this->table . " ORDER BY id ASC",
            "SELECT id, expertise AS name, description FROM " . $this->table . " ORDER BY id ASC",
            // fallback to selecting all columns and return as-is
            "SELECT * FROM " . $this->table . " ORDER BY id ASC"
        ];
        foreach ($queries as $q) {
            try {
                $stmt = $this->conn->prepare($q);
                $stmt->execute();
                return $stmt;
            } catch (PDOException $e) {
                // try next
                continue;
            }
        }
        // If all attempts fail, return an empty result set
        $stmt = $this->conn->prepare("SELECT id FROM " . $this->table . " WHERE 1=0");
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        // Try variants for the name column
        $queries = [
            "SELECT id, name, description FROM " . $this->table . " WHERE id = :id",
            "SELECT id, expertise_name AS name, description FROM " . $this->table . " WHERE id = :id",
            "SELECT id, title AS name, description FROM " . $this->table . " WHERE id = :id",
            "SELECT id, expertise AS name, description FROM " . $this->table . " WHERE id = :id",
            "SELECT * FROM " . $this->table . " WHERE id = :id"
        ];
        foreach ($queries as $q) {
            try {
                $stmt = $this->conn->prepare($q);
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    $row = $stmt->fetch();
                    $this->id = $row['id'];
                    // map name/descriptive fields
                    if (isset($row['name'])) $this->name = $row['name'];
                    elseif (isset($row['expertise_name'])) $this->name = $row['expertise_name'];
                    elseif (isset($row['title'])) $this->name = $row['title'];
                    elseif (isset($row['expertise'])) $this->name = $row['expertise'];
                    else $this->name = null;
                    $this->description = $row['description'] ?? null;
                    return true;
                }
            } catch (PDOException $e) {
                continue;
            }
        }
        return false;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function nameExists($name) {
        $queries = [
            "SELECT id FROM " . $this->table . " WHERE name = :name",
            "SELECT id FROM " . $this->table . " WHERE expertise_name = :name",
            "SELECT id FROM " . $this->table . " WHERE title = :name",
            "SELECT id FROM " . $this->table . " WHERE expertise = :name"
        ];
        foreach ($queries as $q) {
            try {
                $stmt = $this->conn->prepare($q);
                $stmt->bindParam(':name', $name);
                $stmt->execute();
                if ($stmt->rowCount() > 0) return true;
            } catch (PDOException $e) {
                continue;
            }
        }
        return false;
    }
}
?>
