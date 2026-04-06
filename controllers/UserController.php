<?php
/**
 * UserController - Admin-only user management (list, add, edit, delete users)
 *
 * Used by index.php for: admin/users, admin/users/create, admin/users/edit, admin/users/delete.
 * Constructor redirects to home if the current user is not an admin.
 */
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/AuthController.php';

class UserController {
    private $user;
    
    /**
     * Validate and sanitize input data
     */
    private function validateUserData($data, $isUpdate = false) {
        $errors = [];
        
        // Required fields
        if (empty($data['first_name'])) {
            $errors[] = 'First name is required';
        }
        if (empty($data['last_name'])) {
            $errors[] = 'Last name is required';
        }
        if (empty($data['email'])) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }
        if (empty($data['role'])) {
            $errors[] = 'Role is required';
        } elseif (!in_array($data['role'], ['admin', 'researcher', 'reviewer'])) {
            $errors[] = 'Invalid role selected';
        }
        
        // Password validation for new users
        if (!$isUpdate && empty($data['password'])) {
            $errors[] = 'Password is required';
        } elseif (!$isUpdate && strlen($data['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        }
        
        // Optional fields validation
        if (!empty($data['phone_number']) && !preg_match('/^[0-9+\-\s()]+$/', $data['phone_number'])) {
            $errors[] = 'Invalid phone number format';
        }
        
        return $errors;
    }
    
    /**
     * Sanitize input data
     */
    private function sanitizeUserData($data) {
        return [
            'first_name' => htmlspecialchars(trim($data['first_name'] ?? '')),
            'last_name' => htmlspecialchars(trim($data['last_name'] ?? '')),
            'email' => filter_var(trim($data['email'] ?? ''), FILTER_SANITIZE_EMAIL),
            'password' => $data['password'] ?? '',
            'phone_number' => htmlspecialchars(trim($data['phone_number'] ?? '')),
            'role' => htmlspecialchars(trim($data['role'] ?? '')),
            'department' => htmlspecialchars(trim($data['department'] ?? '')),
            'course' => htmlspecialchars(trim($data['course'] ?? '')),
            'position' => htmlspecialchars(trim($data['position'] ?? ''))
        ];
    }
    
    /**
     * Validate CSRF token
     */
    private function validateCSRFToken() {
        if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || 
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $_SESSION['error'] = 'Invalid security token. Please try again.';
            return false;
        }
        return true;
    }

    public function __construct() {
        if (!AuthController::isLoggedIn() || AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        $this->user = new User();
    }

    /**
     * List all users with filters
     */
    public function index() {
        try {
            // Collect and sanitize filters
            $filters = [];
            if (isset($_GET['role']) && $_GET['role'] !== '') {
                $filters['role'] = htmlspecialchars($_GET['role']);
            }
            if (isset($_GET['department']) && $_GET['department'] !== '') {
                $filters['department'] = htmlspecialchars($_GET['department']);
            }
            if (isset($_GET['course']) && $_GET['course'] !== '') {
                $filters['course'] = htmlspecialchars($_GET['course']);
            }
            if (isset($_GET['position']) && $_GET['position'] !== '') {
                $filters['position'] = htmlspecialchars($_GET['position']);
            }

            $users = $this->user->getFiltered($filters);
            // load expertise list for create modal
            require_once __DIR__ . '/../models/Expertise.php';
            $expModel = new Expertise();
            $all_expertise = $expModel->readAll();
            include 'views/admin/users/index.php';
        } catch (Exception $e) {
            error_log("Error in UserController::index: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading users';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * Create a new user from POST data
     */
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Respect optional return_to to preserve filters/state
            $ret = $_POST['return_to'] ?? null;
            if ($ret && strpos($ret, 'page=admin/users') !== false && stripos($ret, 'http') === false) {
                header('Location: ' . $ret);
            } else {
                header('Location: index.php?page=admin/users');
            }
            exit;
        }
        
        // Validate CSRF token
        if (!$this->validateCSRFToken()) {
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        try {
            // Sanitize and validate input
            $data = $this->sanitizeUserData($_POST);
            $errors = $this->validateUserData($data, false);
            
            if (!empty($errors)) {
                $_SESSION['add_user_error'] = implode(', ', $errors);
                $_SESSION['open_add_user_modal'] = true;
                $_SESSION['add_user_form'] = $data;
                header('Location: index.php?page=admin/users');
                exit;
            }
            
            // Set user properties
            $this->user->first_name = $data['first_name'];
            $this->user->last_name = $data['last_name'];
            $this->user->email = $data['email'];
            // Store raw password here; the model will hash it on create()
            $this->user->password = $data['password'];
            $this->user->phone_number = $data['phone_number'];
            $this->user->role = $data['role'];
            $this->user->department = $data['department'];
            $this->user->course = $data['course'];
            $this->user->position = $data['position'];

            // Check for duplicates
            if ($this->user->emailExists($this->user->email)) {
                $_SESSION['add_user_error'] = 'Email already exists.';
                $_SESSION['open_add_user_modal'] = true;
                $_SESSION['add_user_form'] = $data;
                header('Location: index.php?page=admin/users');
                exit;
            }
            
            if ($this->user->fullNameExists($this->user->first_name, $this->user->last_name, $this->user->role)) {
                $_SESSION['add_user_error'] = 'A user with the same full name and role already exists.';
                $_SESSION['open_add_user_modal'] = true;
                $_SESSION['add_user_form'] = $data;
                header('Location: index.php?page=admin/users');
                exit;
            }
            
            if ($this->user->create()) {
                $_SESSION['success'] = 'User created successfully.';
                error_log("User created: {$this->user->email} by admin ID: " . AuthController::getCurrentUserId());
                // If reviewer, assign expertise if provided
                if ($this->user->role === 'reviewer') {
                    require_once __DIR__ . '/../models/UserExpertise.php';
                    require_once __DIR__ . '/../models/Expertise.php';
                    $ue = new UserExpertise();
                    $expertise_ids = [];
                    // legacy multi-select
                    if (isset($_POST['expertise_ids']) && is_array($_POST['expertise_ids'])) {
                        foreach ($_POST['expertise_ids'] as $eid) {
                            $eid = filter_var($eid, FILTER_VALIDATE_INT);
                            if ($eid > 0) $expertise_ids[] = $eid;
                        }
                    }
                    // single select + other
                    if (isset($_POST['expertise']) && $_POST['expertise'] !== '') {
                        if ($_POST['expertise'] === 'other') {
                            $other = trim($_POST['expertise_other'] ?? '');
                            if ($other !== '') {
                                $expModel = new Expertise();
                                $existingId = $expModel->getIdByName($other);
                                if ($existingId) {
                                    $expertise_ids[] = $existingId;
                                } else {
                                    $expModel->name = $other;
                                    $expModel->description = null;
                                    $created = $expModel->create();
                                    $newId = $expModel->getIdByName($other);
                                    if ($created && $newId) $expertise_ids[] = $newId;
                                    else {
                                        error_log("Failed to create or find expertise during create(): {$other}");
                                        $_SESSION['error'] = 'Failed to create expertise "' . htmlspecialchars($other) . '". Check server logs.';
                                    }
                                }
                            }
                        } else {
                            $eid = filter_var($_POST['expertise'], FILTER_VALIDATE_INT);
                            if ($eid > 0) $expertise_ids[] = $eid;
                        }
                    }

                    // Also accept free-text 'expertise_other' even if no 'expertise' select was sent (admin modal uses expertise_other field)
                    if (empty($expertise_ids) && !empty($_POST['expertise_other'])) {
                        $other = trim($_POST['expertise_other']);
                        if ($other !== '') {
                            $expModel = new Expertise();
                            $existingId = $expModel->getIdByName($other);
                            if ($existingId) {
                                $expertise_ids[] = $existingId;
                            } else {
                                $expModel->name = $other;
                                $expModel->description = null;
                                $created = $expModel->create();
                                $newId = $expModel->getIdByName($other);
                                if ($created && $newId) $expertise_ids[] = $newId;
                                else {
                                    error_log("Failed to create or find expertise during create(): {$other}");
                                    $_SESSION['error'] = 'Failed to create expertise "' . htmlspecialchars($other) . '". Check server logs.';
                                }
                            }
                        }
                    }

                    foreach ($expertise_ids as $eid) {
                        $eid = (int)$eid;
                        if ($eid <= 0) continue;
                        $ue->user_id = (int)$this->user->id;
                        $ue->expertise_id = $eid;
                        $ok = $ue->assign();
                        if (!$ok) {
                            error_log("Failed to assign expertise_id={$eid} to user_id={$this->user->id} on create");
                            $_SESSION['error'] = 'Failed to assign some expertise to the user. Check server logs.';
                        }
                    }
                }
            } else {
                $errMsg = isset($this->user->lastError) ? ' Error: ' . htmlspecialchars($this->user->lastError) : '';
                $_SESSION['add_user_error'] = 'Failed to create user.' . $errMsg;
                $_SESSION['open_add_user_modal'] = true;
                $_SESSION['add_user_form'] = $data;
            }
            
            header('Location: index.php?page=admin/users');
            exit;
            
        } catch (Exception $e) {
            error_log("Error creating user: " . $e->getMessage());
            $_SESSION['add_user_error'] = 'An error occurred while creating the user.';
            header('Location: index.php?page=admin/users');
            exit;
        }
    }

    /**
     * Edit user - show form or process update
     */
    public function edit($id) {
        // Validate ID
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['error'] = 'Invalid user ID';
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate CSRF token
            if (!$this->validateCSRFToken()) {
                header('Location: index.php?page=admin/users');
                exit;
            }
            
            try {
                // Sanitize and validate input
                $data = $this->sanitizeUserData($_POST);
                $errors = $this->validateUserData($data, true);
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    // keep return_to when redirecting back to edit on validation errors
                    $r = $_POST['return_to'] ?? $_GET['return_to'] ?? null;
                    $loc = 'index.php?page=admin/users/edit&id=' . $id;
                    if ($r) $loc .= '&return_to=' . rawurlencode($r);
                    header('Location: ' . $loc);
                    exit;
                }
                
                $this->user->id = $id;
                $this->user->first_name = $data['first_name'];
                $this->user->last_name = $data['last_name'];
                $this->user->email = $data['email'];
                $this->user->phone_number = $data['phone_number'];
                $this->user->role = $data['role'];
                $this->user->department = $data['department'];
                $this->user->course = $data['course'];
                $this->user->position = $data['position'];
                
                // Only update password if provided; model will hash before saving
                if (!empty($data['password'])) {
                    if (strlen($data['password']) >= 6) {
                        $this->user->password = $data['password'];
                    } else {
                        $_SESSION['error'] = 'Password must be at least 6 characters';
                        header('Location: index.php?page=admin/users/edit&id=' . $id);
                        exit;
                    }
                }
                
                // Check for duplicate full name (exclude current user)
                if ($this->user->fullNameExists($this->user->first_name, $this->user->last_name, $this->user->role, $id)) {
                    $_SESSION['error'] = 'Another user with the same full name and role already exists.';
                    header('Location: index.php?page=admin/users');
                    exit;
                }
                
                if ($this->user->update()) {
                    $_SESSION['success'] = 'User updated successfully.';
                    error_log("User updated: ID {$id} by admin ID: " . AuthController::getCurrentUserId());
                    
                    // Update expertise assignments if sent (only for reviewers)
                    if ($this->user->role === 'reviewer') {
                        require_once __DIR__ . '/../models/UserExpertise.php';
                        require_once __DIR__ . '/../models/Expertise.php';
                        $ue = new UserExpertise();
                        $ue->removeAllForUser($id);

                        $expertise_ids = [];
                        // Legacy: multiple selection
                        if (isset($_POST['expertise_ids']) && is_array($_POST['expertise_ids'])) {
                            foreach ($_POST['expertise_ids'] as $eid) {
                                $eid = filter_var($eid, FILTER_VALIDATE_INT);
                                if ($eid > 0) $expertise_ids[] = $eid;
                            }
                        }

                        // New single dropdown with 'other' option
                        if (isset($_POST['expertise_id']) && $_POST['expertise_id'] !== '') {
                            if ($_POST['expertise_id'] === 'other') {
                                $other = trim($_POST['expertise_other'] ?? '');
                                if ($other !== '') {
                                    $expModel = new Expertise();
                                    // If exists, get id, otherwise create
                                    $existingId = $expModel->getIdByName($other);
                                    if ($existingId) {
                                        $expertise_ids[] = $existingId;
                                    } else {
                                        $expModel->name = $other;
                                        $expModel->description = null;
                                        $created = $expModel->create();
                                        // re-query to be sure we have the id
                                        $newId = $expModel->getIdByName($other);
                                        if ($created && $newId) {
                                            $expertise_ids[] = $newId;
                                        } else {
                                            error_log("Failed to create or find expertise: {$other}");
                                            $_SESSION['error'] = 'Failed to create expertise "' . htmlspecialchars($other) . '". Check server logs.';
                                        }
                                    }
                                }
                            } else {
                                $eid = filter_var($_POST['expertise_id'], FILTER_VALIDATE_INT);
                                if ($eid > 0) $expertise_ids[] = $eid;
                            }
                        }

                        // Also accept free-text 'expertise_other' when no expertise_id or expertise_ids provided
                        if (empty($expertise_ids) && !empty($_POST['expertise_other'])) {
                            $other = trim($_POST['expertise_other']);
                            if ($other !== '') {
                                $expModel = new Expertise();
                                $existingId = $expModel->getIdByName($other);
                                if ($existingId) {
                                    $expertise_ids[] = $existingId;
                                } else {
                                    $expModel->name = $other;
                                    $expModel->description = null;
                                    $created = $expModel->create();
                                    $newId = $expModel->getIdByName($other);
                                    if ($created && $newId) {
                                        $expertise_ids[] = $newId;
                                    } else {
                                        error_log("Failed to create or find expertise: {$other}");
                                        $_SESSION['error'] = 'Failed to create expertise "' . htmlspecialchars($other) . '". Check server logs.';
                                    }
                                }
                            }
                        }

                        foreach ($expertise_ids as $eid) {
                            $eid = (int)$eid;
                            if ($eid <= 0) continue;
                            $ue->user_id = (int)$id;
                            $ue->expertise_id = $eid;
                            $ok = $ue->assign();
                            if (!$ok) {
                                error_log("Failed to assign expertise_id={$eid} to user_id={$id}");
                                $_SESSION['error'] = 'Failed to assign some expertise to the user. Check server logs.';
                            }
                        }
                    }
                } else {
                    $_SESSION['error'] = 'Failed to update user.';
                }
                
                // redirect back to list preserving return_to if supplied
                $ret = $_POST['return_to'] ?? $_GET['return_to'] ?? null;
                if ($ret && strpos($ret, 'page=admin/users') !== false && stripos($ret, 'http') === false) {
                    header('Location: ' . $ret);
                } else {
                    header('Location: index.php?page=admin/users');
                }
                exit;
                
            } catch (Exception $e) {
                error_log("Error updating user ID {$id}: " . $e->getMessage());
                $_SESSION['error'] = 'An error occurred while updating the user.';
                $ret = $_POST['return_to'] ?? $_GET['return_to'] ?? null;
                if ($ret && strpos($ret, 'page=admin/users') !== false && stripos($ret, 'http') === false) {
                    header('Location: ' . $ret);
                } else {
                    header('Location: index.php?page=admin/users');
                }
                exit;
            }
        } else {
            // Show edit form
            try {
                if (!$this->user->readOne($id)) {
                    $_SESSION['error'] = 'User not found';
                    header('Location: index.php?page=admin/users');
                    exit;
                }
                
                // Load expertise data
                require_once __DIR__ . '/../models/Expertise.php';
                require_once __DIR__ . '/../models/UserExpertise.php';
                
                $expModel = new Expertise();
                $all_expertise = $expModel->readAll();
                
                $ue = new UserExpertise();
                $user_expertise_stmt = $ue->getByUser($id);
                $user_expertise_ids = [];
                // getByUser may return either an array (resilient mode) or a PDOStatement
                if (is_array($user_expertise_stmt)) {
                    foreach ($user_expertise_stmt as $r) {
                        if (!empty($r['expertise_id'])) $user_expertise_ids[] = $r['expertise_id'];
                    }
                } elseif ($user_expertise_stmt && method_exists($user_expertise_stmt, 'rowCount') && $user_expertise_stmt->rowCount() > 0) {
                    while ($r = $user_expertise_stmt->fetch()) {
                        if (!empty($r['expertise_id'])) $user_expertise_ids[] = $r['expertise_id'];
                    }
                }
                // for the dropdown (single-select), pick the first expertise if available
                $user_selected_expertise_id = !empty($user_expertise_ids) ? $user_expertise_ids[0] : null;
                
                include 'views/admin/users/edit.php';
                
            } catch (Exception $e) {
                error_log("Error loading user ID {$id} for edit: " . $e->getMessage());
                // surface the error message for easier debugging in dev environment
                $_SESSION['error'] = 'An error occurred while loading the user: ' . $e->getMessage();
                $ret = $_POST['return_to'] ?? $_GET['return_to'] ?? null;
                if ($ret && strpos($ret, 'page=admin/users') !== false && stripos($ret, 'http') === false) {
                    header('Location: ' . $ret);
                } else {
                    header('Location: index.php?page=admin/users');
                }
                exit;
            }
        }
    }

    /**
     * View user details (admin)
     */
    public function view($id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['error'] = 'Invalid user ID';
            header('Location: index.php?page=admin/users');
            exit;
        }
        try {
            if (!$this->user->readOne($id)) {
                $_SESSION['error'] = 'User not found';
                $ret = $_POST['return_to'] ?? $_GET['return_to'] ?? null;
                if ($ret && strpos($ret, 'page=admin/users') !== false && stripos($ret, 'http') === false) {
                    header('Location: ' . $ret);
                } else {
                    header('Location: index.php?page=admin/users');
                }
                exit;
            }
            // If reviewer, load expertise
            $expertise = [];
            if ($this->user->role === 'reviewer') {
                require_once __DIR__ . '/../models/UserExpertise.php';
                $ue = new UserExpertise();
                $stmt = $ue->getByUser($id);
                if ($stmt) {
                    if (is_array($stmt)) {
                        $expertise = $stmt;
                    } elseif (method_exists($stmt, 'rowCount') && $stmt->rowCount() > 0) {
                        while ($r = $stmt->fetch()) $expertise[] = $r;
                    }
                }
            }
            $user = $this->user;
            include 'views/admin/users/view.php';
        } catch (Exception $e) {
            error_log("Error loading user for view: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading the user';
            header('Location: index.php?page=admin/users');
            exit;
        }
    }

    /**
     * Delete user if they have no proposals/assignments
     */
    public function delete($id) {
        // Validate ID
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['error'] = 'Invalid user ID';
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        // Prevent self-deletion
        if ($id == AuthController::getCurrentUserId()) {
            $_SESSION['error'] = 'You cannot delete your own account';
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        try {
            if (!$this->user->canDelete($id)) {
                $_SESSION['error'] = 'Cannot delete user because they have associated proposals or review assignments.';
                header('Location: index.php?page=admin/users');
                exit;
            }
            
            if ($this->user->delete($id)) {
                $_SESSION['success'] = 'User deleted successfully.';
                error_log("User deleted: ID {$id} by admin ID: " . AuthController::getCurrentUserId());
            } else {
                $_SESSION['error'] = 'Failed to delete user.';
            }
            
        } catch (Exception $e) {
            error_log("Error deleting user ID {$id}: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while deleting the user.';
        }
        
        header('Location: index.php?page=admin/users');
        exit;
    }
}
?>