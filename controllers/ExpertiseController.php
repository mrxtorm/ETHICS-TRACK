<?php
/**
 * ExpertiseController - admin management for expertise and assignments
 */
require_once __DIR__ . '/../models/Expertise.php';
require_once __DIR__ . '/../models/UserExpertise.php';
require_once __DIR__ . '/AuthController.php';

class ExpertiseController {
    private $expertise;
    private $userExpertise;

    public function __construct() {
        if (!AuthController::isLoggedIn() || AuthController::getUserRole() !== 'admin') {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=home');
            exit;
        }
        $this->expertise = new Expertise();
        $this->userExpertise = new UserExpertise();
    }

    public function index() {
        $expertise = $this->expertise->readAll();
        include 'views/admin/expertise/index.php';
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/expertise');
            exit;
        }
        $this->expertise->name = $_POST['name'] ?? '';
        $this->expertise->description = $_POST['description'] ?? '';
        if (empty($this->expertise->name) || $this->expertise->name === '') {
            $_SESSION['error'] = 'Name is required';
            header('Location: index.php?page=admin/expertise');
            exit;
        }
        if ($this->expertise->nameExists($this->expertise->name)) {
            $_SESSION['error'] = 'Expertise already exists';
            header('Location: index.php?page=admin/expertise');
            exit;
        }
        if ($this->expertise->create()) {
            $_SESSION['success'] = 'Expertise created';
        } else {
            $_SESSION['error'] = 'Failed to create expertise';
        }
        header('Location: index.php?page=admin/expertise');
        exit;
    }

    public function assignToUser() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/users');
            exit;
        }
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
        $expertise_ids = $_POST['expertise_ids'] ?? [];
        if ($user_id <= 0) {
            $_SESSION['error'] = 'Invalid user';
            header('Location: index.php?page=admin/users');
            exit;
        }
        // replace all expertise for user
        $this->userExpertise->removeAllForUser($user_id);
        if (is_array($expertise_ids)) {
            foreach ($expertise_ids as $eid) {
                $eid = intval($eid);
                if ($eid > 0) {
                    $this->userExpertise->user_id = $user_id;
                    $this->userExpertise->expertise_id = $eid;
                    $this->userExpertise->assign();
                }
            }
        }
        $_SESSION['success'] = 'Expertise updated for user';
        header('Location: index.php?page=admin/users');
        exit;
    }
}
?>
