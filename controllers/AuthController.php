<?php
/**
 * AuthController - Handles login, registration, and logout
 *
 * Used by index.php for pages: login, login_submit, register, register_submit, logout.
 * Other controllers call AuthController::isLoggedIn() and getCurrentUserId() to check access.
 */
require_once __DIR__ . '/../models/User.php';

class AuthController {
    /** @var User $user */
    private $user;

    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $this->user = new User();
    }

    /** Show the login form (views/auth/login.php) */
    public function showLoginForm() {
        include 'views/auth/login.php';
    }

    /**
     * Process login: check email/password, set session, redirect by role.
     * Expects POST with 'email' and 'password'.
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = 'Email and password are required';
            header('Location: index.php?page=login');
            exit;
        }
        if ($this->user->findByEmail($email)) {
            if (password_verify($password, $this->user->password)) {
                $_SESSION['user_id'] = $this->user->id;
                $_SESSION['user_email'] = $this->user->email;
                $_SESSION['user_name'] = $this->user->first_name . ' ' . $this->user->last_name;
                $_SESSION['user_role'] = $this->user->role;
                $_SESSION['logged_in'] = true;
                $this->redirectBasedOnRole($this->user->role);
                exit;
            }
            // password_verify failed
            error_log("AuthController::login password mismatch for user_id={$this->user->id} email={$email}");
        }
        error_log("AuthController::login failed for email={$email} - user not found or invalid password");
        $_SESSION['error'] = 'Invalid email or password';
        header('Location: index.php?page=login');
        exit;
    }

    /** Show the registration form (views/auth/register.php) */
    public function showRegisterForm() {
        include 'views/auth/register.php';
    }

    /**
     * Process registration: validate input, create user, redirect to login or back with errors.
     * New users are always given role 'researcher'.
     */
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=register');
            exit;
        }
        $this->user->first_name = $_POST['first_name'] ?? '';
        $this->user->last_name = $_POST['last_name'] ?? '';
        $this->user->email = $_POST['email'] ?? '';
        $this->user->password = $_POST['password'] ?? '';
        $this->user->phone_number = $_POST['phone_number'] ?? '';
        $this->user->department = $_POST['department'] ?? '';
        $this->user->course = $_POST['course'] ?? '';
        $this->user->position = $_POST['position'] ?? '';
        // Researchers do not carry expertise in users table (junction table used)
        $this->user->role = 'researcher';

        $errors = $this->validateRegistration();
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header('Location: index.php?page=register');
            exit;
        }
        if ($this->user->emailExists($this->user->email)) {
            $_SESSION['error'] = 'Email already registered';
            header('Location: index.php?page=register');
            exit;
        }
        if ($this->user->fullNameExists($this->user->first_name, $this->user->last_name, $this->user->role)) {
            $_SESSION['error'] = 'A user with the same full name and role already exists';
            $_SESSION['form_data'] = $_POST;
            header('Location: index.php?page=register');
            exit;
        }
        if ($this->user->create()) {
            $_SESSION['success'] = 'Registration successful! Please login.';
            header('Location: index.php?page=login');
        } else {
            $_SESSION['error'] = 'Registration failed. Please try again.';
            header('Location: index.php?page=register');
        }
        exit;
    }

    /** Clear session and redirect to login page */
    public function logout() {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]);
        }
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }

    /** After successful login, send user to the dashboard for their role */
    private function redirectBasedOnRole($role) {
        switch ($role) {
            case 'admin': header('Location: index.php?page=admin/dashboard'); break;
            case 'reviewer': header('Location: index.php?page=reviewer/dashboard'); break;
            case 'researcher': header('Location: index.php?page=researcher/dashboard'); break;
            default: header('Location: index.php?page=home');
        }
        exit;
    }

    /** Check required fields and formats; returns array of error messages (empty if valid) */
    private function validateRegistration() {
        $errors = [];
        if (empty($this->user->first_name)) $errors['first_name'] = 'First name is required';
        if (empty($this->user->last_name)) $errors['last_name'] = 'Last name is required';
        if (empty($this->user->email)) $errors['email'] = 'Email is required';
        elseif (!filter_var($this->user->email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email format';
        if (empty($this->user->password)) $errors['password'] = 'Password is required';
        elseif (strlen($this->user->password) < 6) $errors['password'] = 'Password must be at least 6 characters';
        if (empty($_POST['confirm_password'])) $errors['confirm_password'] = 'Please confirm your password';
        elseif ($this->user->password !== $_POST['confirm_password']) $errors['confirm_password'] = 'Passwords do not match';
        if (!empty($this->user->phone_number) && !preg_match('/^(09|\+639)\d{9}$/', $this->user->phone_number)) {
            $errors['phone_number'] = 'Invalid Philippine mobile number format (e.g., 09123456789 or +639123456789)';
        }
        return $errors;
    }

    /** Used by index.php and other controllers to check if the user is logged in */
    public static function isLoggedIn() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /** Returns 'admin', 'reviewer', or 'researcher' (or null if not set) */
    public static function getUserRole() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        return $_SESSION['user_role'] ?? null;
    }

    /** Returns the logged-in user's ID (for linking proposals, assignments, etc.) */
    public static function getCurrentUserId() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        return $_SESSION['user_id'] ?? null;
    }
}
?>