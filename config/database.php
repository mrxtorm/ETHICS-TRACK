<?php
/**
 * Database Connection Configuration
 *
 * This file defines the Database class used to connect to the PostgreSQL database.
 * The application uses PDO (PHP Data Objects) for secure, consistent database access.
 *
 * For beginners: Change $host, $db_name, $username, and $password to match your local
 * or server database settings. The rest of the app will use getConnection() to get
 * the same connection object.
 */

class Database {
    // Database server and credentials (edit these for your environment)
    private $host = 'localhost';
    private $port = '5432';
    private $db_name = '32226_db';
    private $username = 'postgres';
    private $password = 'Jeshmer11032005';
    private $conn;

    /**
     * Creates and returns a PDO connection to the database.
     * Called by models whenever they need to run a query.
     *
     * @return PDO The database connection object
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // First attempt: PostgreSQL (original app default)
            $dsn = "pgsql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name;
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $this->conn;
        } catch (PDOException $pgEx) {
            // If running on XAMPP (MySQL) try a MySQL connection as a fallback
            error_log('Postgres connection failed: ' . $pgEx->getMessage());
            try {
                $mysqlPort = '3306';
                // Try common XAMPP MySQL defaults if different credentials are in use, update as needed
                $mysqlUser = 'root';
                $mysqlPass = '';
                $dsn = "mysql:host=" . $this->host . ";port=" . $mysqlPort . ";dbname=" . $this->db_name . ";charset=utf8mb4";
                $this->conn = new PDO($dsn, $mysqlUser, $mysqlPass);
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                error_log('Connected to MySQL fallback using host=' . $this->host . ' db=' . $this->db_name);
                return $this->conn;
            } catch (PDOException $myEx) {
                // Surface both errors to logs and stop execution with helpful message
                error_log('MySQL fallback connection failed: ' . $myEx->getMessage());
                die("Connection Error: Postgres attempt: " . htmlspecialchars($pgEx->getMessage()) . " | MySQL attempt: " . htmlspecialchars($myEx->getMessage()) . ".\nPlease update config/database.php with correct DB credentials.");
            }
        }
    }
}