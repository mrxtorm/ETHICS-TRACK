<?php
require 'config/database.php';

// Create database object
$database = new Database();
$pdo = $database->getConnection();

// Admin details
$id = 1201; // Auto-incremented by the database
$first_name = "System";
$last_name = "Administrator";
$email = "admin@bisu.edu.ph";
$plain_password = "admin123";
$phone_number = "09123456789";
$role = "admin";
$department = "System Administrator";
$position = "System Administrator";

// Check if admin already exists
$checkSql = 'SELECT * FROM "users" WHERE email = :email';
$checkStmt = $pdo->prepare($checkSql);
$checkStmt->execute([':email' => $email]);

if ($checkStmt->rowCount() > 0) {
    die("Admin account already exists.");
}

// Hash password
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// Insert admin
$sql = 'INSERT INTO "users"
(id, first_name, last_name, email, password, phone_number, role, department, position)
VALUES
(:id, :first_name, :last_name, :email, :password, :phone_number, :role, :department, :position)';

$stmt = $pdo->prepare($sql);

try {
    $stmt->execute([
        ':id' => $id,
        ':first_name' => $first_name,
        ':last_name' => $last_name,
        ':email' => $email,
        ':password' => $hashed_password,
        ':phone_number' => $phone_number,
        ':role' => $role,
        ':department' => $department,
        ':position' => $position
    ]);

    echo "Admin account created successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>