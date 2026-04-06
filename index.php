<?php
/**
 * EthicsTrack - Main Entry Point (Front Controller)
 * 
 * All requests go through this file. The URL parameter "page" (e.g. index.php?page=login)
 * decides which screen to show. Protected pages require the user to be logged in.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session with secure settings
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config/database.php';

// Which page did the user ask for? (default: home)
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Define allowed pages for security
$allowed_pages = [
    // Public pages
    'home', 'login', 'login_submit', 'register', 'register_submit', 'logout',
    'proposal/view',
    
    // Researcher pages
    'researcher/dashboard', 'researcher/submit', 'researcher/submit_submit',
    'researcher/my_proposals', 'researcher/edit', 'researcher/update', 'researcher/delete',
    
    // Reviewer pages
    'reviewer/dashboard', 'reviewer/assignments', 'reviewer/review', 'reviewer/review_submit',
    'reviewer/my_reviews', 'reviewer/edit_review', 'reviewer/update_review', 'reviewer/delete_review',
    
    // Admin pages
    'admin/dashboard', 'admin/users', 'admin/users/create', 'admin/users/edit', 'admin/users/delete', 'admin/users/view',
    'admin/expertise', 'admin/expertise/create', 'admin/expertise/assign',
    'admin/proposals', 'admin/proposals/export', 'admin/proposals/edit', 'admin/proposals/update', 'admin/proposals/delete',
    'admin/pending', 'admin/assign', 'admin/assign_submit', 'admin/assignments',
    'admin/assignment_edit', 'admin/assignment_update', 'admin/pending_assignments'
];

// Allow lightweight AJAX search endpoints
$allowed_pages[] = 'ajax/users_search';

// Validate page parameter
if (!in_array($page, $allowed_pages)) {
    $page = '404';
}

// Pages that require login
$protected_pages = [
    'admin/dashboard', 'reviewer/dashboard', 'researcher/dashboard',
    'researcher/submit', 'researcher/submit_submit', 'researcher/my_proposals',
    'researcher/edit', 'researcher/update', 'researcher/delete',
    'proposal/view',
    'admin/pending', 'admin/assign', 'admin/assign_submit', 'admin/assignments',
    'admin/assignment_edit', 'admin/assignment_update', 'admin/pending_assignments',
    'admin/users', 'admin/users/create', 'admin/users/edit', 'admin/users/delete', 'admin/users/view',
    'admin/expertise', 'admin/expertise/create', 'admin/expertise/assign',
    'admin/proposals', 'admin/proposals/edit', 'admin/proposals/update', 'admin/proposals/delete',
    'reviewer/assignments', 'reviewer/review', 'reviewer/review_submit', 'reviewer/my_reviews',
    'reviewer/edit_review', 'reviewer/update_review', 'reviewer/delete_review'
];

// Protect AJAX search (requires login)
$protected_pages[] = 'ajax/users_search';

// Check authentication for protected pages
if (in_array($page, $protected_pages)) {
    require_once __DIR__ . '/controllers/AuthController.php';
    if (!AuthController::isLoggedIn()) {
        header('Location: index.php?page=login');
        exit;
    }
}

// Include CSRF token in all views
function getCSRFToken() {
    return $_SESSION['csrf_token'];
}

switch($page) {
    // Public pages
    case 'home':
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Home - Ethics Track</title>
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Plus Jakarta Sans', sans-serif;
                    background: linear-gradient(145deg, #e8eef4 0%, #f0f4f8 50%, #e2e8f0 100%);
                    min-height: 100vh;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    padding: 24px;
                }
                .home-container {
                    background: #fff;
                    border-radius: 24px;
                    padding: 48px 40px;
                    box-shadow: 0 8px 32px rgba(30, 58, 95, 0.08);
                    text-align: center;
                    max-width: 480px;
                    width: 100%;
                    border: 1px solid #f1f5f9;
                }
                .home-container .logo-icon {
                    width: auto;
                    height: auto;
                    border-radius: 50%;
                    background: transparent;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    margin-bottom: 12px;
                }
                .logo-image {
                    width: 64px;
                    height: 64px;
                    border-radius: 50%;
                    object-fit: cover;
                    border: none;
                    outline: none;
                }
                .home-container h1 { color: #1e40af; font-size: 1.75rem; font-weight: 700; margin-bottom: 8px; }
                .home-container > p { color: #64748b; font-size: 15px; margin-bottom: 28px; }
                .home-container .btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                    padding: 12px 24px;
                    margin: 8px;
                    border-radius: 10px;
                    text-decoration: none;
                    font-weight: 600;
                    font-size: 14px;
                    transition: all 0.2s;
                }
                .home-container .btn-primary { background: #1e40af; color: white; border: none; }
                .home-container .btn-primary:hover { background: #1d4ed8; transform: translateY(-1px); }
                .home-container .btn-outline { background: transparent; color: #1e40af; border: 2px solid #1e40af; }
                .home-container .btn-outline:hover { background: #1e40af; color: white; transform: translateY(-1px); }
                .home-container .welcome-msg { color: #475569; margin-bottom: 20px; font-size: 15px; }
                .alert {
                    padding: 12px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                    font-size: 14px;
                }
                .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
                .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
            </style>
        </head>
        <body>
            <div class="home-container">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                <div class="logo-icon"><img src="assets/Logo/logo.jpg" alt="EthicsTrack logo" class="logo-image" /></div>
                <h1>EthicsTrack</h1>
                <p>Research Ethics Review Management System</p>
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                    <p class="welcome-msg">Welcome, <?= htmlspecialchars($_SESSION['user_name']); ?> (<?= ucfirst($_SESSION['user_role']); ?>)</p>
                    <a href="?page=<?= $_SESSION['user_role']; ?>/dashboard" class="btn btn-primary"><i class="fas fa-tachometer-alt"></i> Go to Dashboard</a>
                    <a href="?page=logout" class="btn btn-outline"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="?page=login" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="?page=register" class="btn btn-outline"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </body>
        </html>
        <?php
        break;

    // Authentication routes
    case 'login':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->showLoginForm();
        break;
    case 'login_submit':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->login();
        break;
    case 'register':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->showRegisterForm();
        break;
    case 'register_submit':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->register();
        break;
    case 'logout':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;

    // Researcher routes
    case 'researcher/dashboard':
        if ($_SESSION['user_role'] !== 'researcher') { 
            header('Location: index.php?page=home'); 
            exit; 
        }
        include 'views/researcher/dashboard.php';
        break;
    case 'researcher/submit':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->showSubmitForm();
        break;
    case 'researcher/submit_submit':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->submit();
        break;
    case 'researcher/my_proposals':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->myProposals();
        break;
    case 'researcher/edit':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->edit($id);
        break;
    case 'researcher/update':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->update();
        break;
    case 'researcher/delete':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->delete($id);
        break;

    // Reviewer routes
    case 'reviewer/dashboard':
        if ($_SESSION['user_role'] !== 'reviewer') { 
            header('Location: index.php?page=home'); 
            exit; 
        }
        include 'views/reviewer/dashboard.php';
        break;
    case 'reviewer/assignments':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $ctrl->myAssignments();
        break;
    case 'reviewer/review':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->showReviewForm($id);
        break;
    case 'reviewer/review_submit':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $ctrl->submitReview();
        break;
    case 'reviewer/my_reviews':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $ctrl->myReviews();
        break;
    case 'reviewer/edit_review':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->edit($id);
        break;
    case 'reviewer/update_review':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $ctrl->update();
        break;
    case 'reviewer/delete_review':
        require_once __DIR__ . '/controllers/ReviewController.php';
        $ctrl = new ReviewController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->delete($id);
        break;

    // Admin routes
    case 'admin/dashboard':
        if ($_SESSION['user_role'] !== 'admin') { 
            header('Location: index.php?page=home'); 
            exit; 
        }
        include 'views/admin/dashboard.php';
        break;

    // User management
    case 'admin/users':
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        $ctrl->index();
        break;
    
    case 'admin/users/create':
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        $ctrl->create();
        break;
    case 'admin/users/edit':
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->edit($id);
        break;
    case 'admin/users/view':
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->view($id);
        break;
    case 'admin/users/delete':
        require_once __DIR__ . '/controllers/UserController.php';
        $ctrl = new UserController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->delete($id);
        break;

    // Admin expertise management
    case 'admin/expertise':
        require_once __DIR__ . '/controllers/ExpertiseController.php';
        $ctrl = new ExpertiseController();
        $ctrl->index();
        break;
    case 'admin/expertise/create':
        require_once __DIR__ . '/controllers/ExpertiseController.php';
        $ctrl = new ExpertiseController();
        $ctrl->create();
        break;
    case 'admin/expertise/assign':
        require_once __DIR__ . '/controllers/ExpertiseController.php';
        $ctrl = new ExpertiseController();
        $ctrl->assignToUser();
        break;

    // Admin proposals
    case 'admin/proposals':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->adminIndex();
        break;
    case 'admin/proposals/export':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->adminExportPdf();
        break;
    case 'admin/proposals/edit':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->adminEdit($id);
        break;
    case 'admin/proposals/update':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $ctrl->adminUpdate();
        break;
    case 'ajax/users_search':
        // Lightweight JSON endpoint for live-searching users (name/email) by researchers
        require_once __DIR__ . '/models/User.php';
        // Ensure user is logged in (protected_pages check runs earlier)
        $q = trim($_GET['q'] ?? $_GET['query'] ?? '');
        header('Content-Type: application/json; charset=utf-8');
        if (strlen($q) < 2) {
            echo json_encode([]);
            exit;
        }
        $u = new User();
        $current_user = $_SESSION['user_id'] ?? null;
        $stmt = $u->searchByNameOrEmail($q, 'researcher', 50, $current_user);
        $out = [];
        if ($stmt) {
            while ($r = $stmt->fetch()) {
                $out[] = ['id' => $r['id'], 'name' => trim($r['first_name'] . ' ' . $r['last_name']), 'email' => $r['email']];
            }
        }
        echo json_encode($out);
        exit;
    case 'admin/proposals/delete':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->adminDelete($id);
        break;

    

    // Admin assignment routes
    case 'admin/pending':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $ctrl->showPendingProposals();
        break;
    case 'admin/assign':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->showAssignForm($id);
        break;
    case 'admin/assign_submit':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $ctrl->assign();
        break;
    case 'admin/assignments':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $ctrl->viewAssignments();
        break;
    case 'admin/reports':
    case 'admin/reports/export':
        // Reviewer reports have been merged into All Proposals. Redirect there.
        header('Location: index.php?page=admin/proposals');
        exit;
        break;
    case 'admin/assignment_edit':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->showEditForm($id);
        break;
    case 'admin/assignment_update':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $ctrl->updateAssignment();
        break;
    case 'admin/pending_assignments':
        require_once __DIR__ . '/controllers/ReviewAssignmentController.php';
        $ctrl = new ReviewAssignmentController();
        $ctrl->viewPendingAssignments();
        break;
    
    // Shared proposal view
    case 'proposal/view':
        require_once __DIR__ . '/controllers/ProposalController.php';
        $ctrl = new ProposalController();
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
        $ctrl->viewProposal($id);
        break;

    // 404
    case '404':
        header("HTTP/1.0 404 Not Found");
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>404 - Page Not Found</title>
            <style>
                body { font-family: 'Plus Jakarta Sans', sans-serif; text-align: center; padding: 50px; }
                h2 { color: #1e40af; }
                a { color: #3b82f6; text-decoration: none; }
                a:hover { text-decoration: underline; }
            </style>
        </head>
        <body>
            <h2>404 - Page Not Found</h2>
            <p>The requested page does not exist.</p>
            <a href="index.php?page=home">← Go Home</a>
        </body>
        </html>
        <?php
        break;
}
?>