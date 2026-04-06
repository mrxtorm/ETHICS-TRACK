<?php
/**
 * ProposalController - Research proposals: submit (researcher), list/edit (admin), view (shared)
 *
 * Researcher: submit proposal, my proposals, edit/delete own. Admin: list all, edit status, delete.
 * Shared: view single proposal (any role). All actions require login.
 */
require_once __DIR__ . '/../models/ResearchProposal.php';
require_once __DIR__ . '/../models/ResearchersProposal.php';
require_once __DIR__ . '/../models/ResearchCategory.php';
require_once __DIR__ . '/../models/ProposalStatus.php';
require_once __DIR__ . '/../models/ReviewAssignment.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/UserExpertise.php';
require_once __DIR__ . '/../models/Funds.php';
require_once __DIR__ . '/../models/ReviewType.php';
require_once __DIR__ . '/AuthController.php';

class ProposalController {
    private $proposal;
    private $researchersProposal;
    private $category;
    private $status;
    private $assignment;
    private $user;

    public function __construct() {
        if (!AuthController::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }
        $this->proposal = new ResearchProposal();
        $this->researchersProposal = new ResearchersProposal();
        $this->category = new ResearchCategory();
        $this->status = new ProposalStatus();
        $this->assignment = new ReviewAssignment();
        $this->user = new User();
    }

    // --- Researcher functions ---

    public function showSubmitForm() {
        if (AuthController::getUserRole() !== 'researcher') {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=home');
            exit;
        }
        $categories = $this->category->readAll();
        $funds = (new Funds())->readAll();
        $types = (new ReviewType())->readAll();
        // provide a list of researchers so the submit view can show co-author selection
        $all_researchers_stmt = $this->user->getUsersByRole('researcher');
        $current_user_id = AuthController::getCurrentUserId();
        $researchers = [];
        if ($all_researchers_stmt) {
            while ($row = $all_researchers_stmt->fetch()) {
                if (intval($row['id']) !== intval($current_user_id)) {
                    $researchers[] = $row;
                }
            }
        }
        include 'views/researcher/submit_proposal.php';
    }

    public function submit() {
        if (AuthController::getUserRole() !== 'researcher') {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=researcher/submit');
            exit;
        }
        $this->proposal->research_title = $_POST['research_title'] ?? '';
        // cast category to int for validation and safe insertion
        $this->proposal->category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
        $this->proposal->funds_id = isset($_POST['funds_id']) && is_numeric($_POST['funds_id']) ? intval($_POST['funds_id']) : null;
        // Proposal type must be set by an admin; ignore any researcher-provided type_id
        $this->proposal->type_id = null;
        $status_id = $this->status->getStatusIdByName('Pending');
        $this->proposal->status_id = $status_id;
        // optional proposed dates
        $this->proposal->proposed_start_date = !empty($_POST['proposed_start_date']) ? $_POST['proposed_start_date'] : null;
        $this->proposal->proposed_end_date = !empty($_POST['proposed_end_date']) ? $_POST['proposed_end_date'] : null;

        $errors = $this->validateProposal();
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header('Location: index.php?page=researcher/submit');
            exit;
        }

        if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Please upload a document';
            header('Location: index.php?page=researcher/submit');
            exit;
        }
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!in_array($_FILES['document']['type'], $allowed_types)) {
            $_SESSION['error'] = 'Only PDF and DOC files are allowed';
            header('Location: index.php?page=researcher/submit');
            exit;
        }
        if ($_FILES['document']['size'] > 10 * 1024 * 1024) {
            $_SESSION['error'] = 'File size must be less than 10MB';
            header('Location: index.php?page=researcher/submit');
            exit;
        }
        $target_dir = "uploads/proposals/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = time() . '_' . basename($_FILES["document"]["name"]);
        $target_file = $target_dir . $file_name;
        $this->proposal->research_document_path = $target_file;
        if (!move_uploaded_file($_FILES["document"]["tmp_name"], $target_file)) {
            $_SESSION['error'] = 'Failed to save file';
            header('Location: index.php?page=researcher/submit');
            exit;
        }
        if ($this->proposal->create()) {
            $this->researchersProposal->researcher_id = AuthController::getCurrentUserId();
            $this->researchersProposal->proposal_id = $this->proposal->id;
            $this->researchersProposal->researcher_role = 'main_author';
            if ($this->researchersProposal->assign()) {
                // handle co-authors selected by user id (checkboxes)
                if (!empty($_POST['co_author_ids']) && is_array($_POST['co_author_ids'])) {
                    $current_user_id = AuthController::getCurrentUserId();
                    foreach ($_POST['co_author_ids'] as $co_author_id) {
                        $co_author_id = intval($co_author_id);
                        if ($co_author_id > 0 && $co_author_id !== intval($current_user_id)) {
                            $this->researchersProposal->researcher_id = $co_author_id;
                            $this->researchersProposal->researcher_role = 'co_author';
                            $this->researchersProposal->assign();
                        }
                    }
                } elseif (!empty($_POST['co_authors'])) {
                    // legacy: accept comma-separated emails for backward compatibility
                    $co_authors = explode(',', $_POST['co_authors']);
                    foreach ($co_authors as $co_author_email) {
                        $co_author_email = trim($co_author_email);
                            if (!empty($co_author_email) && $this->user->findByEmail($co_author_email)) {
                                $foundId = $this->user->id;
                                $current_user_id = AuthController::getCurrentUserId();
                                if ($foundId !== intval($current_user_id)) {
                                    $this->researchersProposal->researcher_id = $foundId;
                                    $this->researchersProposal->researcher_role = 'co_author';
                                    $this->researchersProposal->assign();
                                }
                            }
                    }
                }
                $_SESSION['success'] = 'Proposal submitted successfully';
                header('Location: index.php?page=researcher/my_proposals');
                exit;
            } else {
                $_SESSION['error'] = 'Proposal created but author assignment failed';
                header('Location: index.php?page=researcher/my_proposals');
                exit;
            }
        } else {
            $_SESSION['error'] = 'Failed to submit proposal';
            header('Location: index.php?page=researcher/submit');
            exit;
        }
    }

    public function myProposals() {
        if (AuthController::getUserRole() !== 'researcher') {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=home');
            exit;
        }
        $user_id = AuthController::getCurrentUserId();
        $proposals = $this->proposal->getByResearcher($user_id);
        include 'views/researcher/my_proposals.php';
    }

    public function edit($id) {
        if (AuthController::getUserRole() !== 'researcher') {
            $_SESSION['error'] = 'Unauthorized';
            header('Location: index.php?page=home');
            exit;
        }
        $user_id = AuthController::getCurrentUserId();
        if (!$this->researchersProposal->isAssigned($user_id, $id)) {
            $_SESSION['error'] = 'You are not authorized to edit this proposal.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        $categories = $this->category->readAll();
        $funds = (new Funds())->readAll();
        $types = (new ReviewType())->readAll();
        // provide list of researchers for co-author selection (exclude current user)
        $all_researchers_stmt = $this->user->getUsersByRole('researcher');
        $current_user_id = AuthController::getCurrentUserId();
        $researchers = [];
        if ($all_researchers_stmt) {
            while ($row = $all_researchers_stmt->fetch()) {
                if (intval($row['id']) !== intval($current_user_id)) {
                    $researchers[] = $row;
                }
            }
        }
        // load existing co-authors for this proposal
        $co_authors = $this->researchersProposal->getCoAuthors($id);
        include 'views/researcher/edit_proposal.php';
    }

    public function update() {
        if (AuthController::getUserRole() !== 'researcher') {
            header('Location: index.php?page=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        $id = $_POST['proposal_id'];
        $user_id = AuthController::getCurrentUserId();
        if (!$this->researchersProposal->isAssigned($user_id, $id)) {
            $_SESSION['error'] = 'Unauthorized.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        // detect if this proposal was previously marked for revision
        $wasRevision = (isset($this->proposal->current_status) && $this->proposal->current_status === 'Revision');
        $this->proposal->id = $id;
        $this->proposal->research_title = $_POST['research_title'];
        $this->proposal->category_id = $_POST['category_id'];
        // optional proposed dates
        $this->proposal->proposed_start_date = !empty($_POST['proposed_start_date']) ? $_POST['proposed_start_date'] : null;
        $this->proposal->proposed_end_date = !empty($_POST['proposed_end_date']) ? $_POST['proposed_end_date'] : null;
        $this->proposal->funds_id = isset($_POST['funds_id']) && is_numeric($_POST['funds_id']) ? intval($_POST['funds_id']) : null;
        // Do NOT allow researchers to change the proposal type; preserve existing `type_id` from readOne()
        // Handle optional document re-upload
        $documentReuploaded = false;
        if (isset($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'File upload error.';
                header('Location: index.php?page=researcher/edit&id=' . $id);
                exit;
            }
            $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!in_array($_FILES['document']['type'], $allowed_types)) {
                $_SESSION['error'] = 'Only PDF and DOC files are allowed';
                header('Location: index.php?page=researcher/edit&id=' . $id);
                exit;
            }
            if ($_FILES['document']['size'] > 10 * 1024 * 1024) {
                $_SESSION['error'] = 'File size must be less than 10MB';
                header('Location: index.php?page=researcher/edit&id=' . $id);
                exit;
            }
            $target_dir = "uploads/proposals/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . '_' . basename($_FILES["document"]["name"]);
            $target_file = $target_dir . $file_name;
            if (!move_uploaded_file($_FILES["document"]["tmp_name"], $target_file)) {
                $_SESSION['error'] = 'Failed to save uploaded file.';
                header('Location: index.php?page=researcher/edit&id=' . $id);
                exit;
            }
            $documentReuploaded = true;
            // delete old file if exists and is different
            if (!empty($this->proposal->research_document_path) && file_exists($this->proposal->research_document_path)) {
                @unlink($this->proposal->research_document_path);
            }
            $this->proposal->research_document_path = $target_file;
        }
        // Preserve existing status_id (readOne already populated it)
        // call update()
        if ($this->proposal->update()) {
            // If a new document was uploaded, clear previous review results for this proposal
            if (!empty($documentReuploaded)) {
                require_once __DIR__ . '/../models/Review.php';
                $rev = new Review();
                $rev->clearByProposal($id);
            }
            // If researcher resubmitted after a requested revision, move back to Under Review
            if ($wasRevision) {
                $status_id = $this->status->getStatusIdByName('Under Review');
                if ($status_id !== false) {
                    $this->proposal->id = $id;
                    $this->proposal->updateStatus($status_id);
                }
                // assign a new review assignment to the same reviewer (use latest assignment info)
                $assignments = $this->assignment->getByProposal($id);
                if ($assignments && $assignments->rowCount() > 0) {
                    $row = $assignments->fetch();
                        if (!empty($row['reviewer_id'])) {
                        $newAssign = new ReviewAssignment();
                        $newAssign->proposal_id = $id;
                        $newAssign->reviewer_id = $row['reviewer_id'];
                        $newAssign->assigner_id = $row['assigner_id'];
                        $newAssign->deadline = date('Y-m-d', strtotime('+14 days'));
                        $newAssign->create();
                    }
                }
            }
            // Update co-authors if provided (remove existing and reassign)
            if (isset($_POST['co_author_ids']) || isset($_POST['co_authors'])) {
                try {
                    $this->researchersProposal->removeAllFromProposal($id);
                    // re-add main author (current user)
                    $this->researchersProposal->researcher_id = $user_id;
                    $this->researchersProposal->proposal_id = $id;
                    $this->researchersProposal->researcher_role = 'main_author';
                    $this->researchersProposal->assign();

                    if (!empty($_POST['co_author_ids']) && is_array($_POST['co_author_ids'])) {
                        foreach ($_POST['co_author_ids'] as $co_author_id) {
                            $co_author_id = intval($co_author_id);
                            if ($co_author_id > 0 && $co_author_id !== intval($user_id)) {
                                $this->researchersProposal->researcher_id = $co_author_id;
                                $this->researchersProposal->researcher_role = 'co_author';
                                $this->researchersProposal->assign();
                            }
                        }
                    } elseif (!empty($_POST['co_authors'])) {
                        $co_authors = explode(',', $_POST['co_authors']);
                        foreach ($co_authors as $co_author_email) {
                            $co_author_email = trim($co_author_email);
                            if (!empty($co_author_email) && $this->user->findByEmail($co_author_email)) {
                                $this->researchersProposal->researcher_id = $this->user->id;
                                $this->researchersProposal->researcher_role = 'co_author';
                                $this->researchersProposal->assign();
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log('Error updating co-authors for proposal ' . $id . ': ' . $e->getMessage());
                }
            }

            $_SESSION['success'] = 'Proposal updated.';
        } else {
            $_SESSION['error'] = 'Update failed.';
        }
        header('Location: index.php?page=researcher/my_proposals');
        exit;
    }

    public function delete($id) {
        if (AuthController::getUserRole() !== 'researcher') {
            header('Location: index.php?page=home');
            exit;
        }
        $user_id = AuthController::getCurrentUserId();
        if (!$this->researchersProposal->isAssigned($user_id, $id)) {
            $_SESSION['error'] = 'Unauthorized.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        if ($this->proposal->current_status === 'Approved') {
            $_SESSION['error'] = 'Cannot delete approved proposals.';
            header('Location: index.php?page=researcher/my_proposals');
            exit;
        }
        if ($this->proposal->delete($id)) {
            $_SESSION['success'] = 'Proposal deleted.';
        } else {
            $_SESSION['error'] = 'Delete failed.';
        }
        header('Location: index.php?page=researcher/my_proposals');
        exit;
    }

    // --- Shared view ---
    public function viewProposal($proposal_id) {
        $user_role = AuthController::getUserRole();
        $user_id = AuthController::getCurrentUserId();

        if (!$this->proposal->readOne($proposal_id)) {
            $_SESSION['error'] = 'Proposal not found';
            header('Location: index.php?page=home');
            exit;
        }
        if ($user_role === 'researcher') {
            if (!$this->researchersProposal->isAssigned($user_id, $proposal_id)) {
                $_SESSION['error'] = 'Unauthorized access';
                header('Location: index.php?page=home');
                exit;
            }
        }
        // For admin/reviewer, allowed (already checked in controller access)
        $main_author = $this->researchersProposal->getMainAuthor($proposal_id);
        $co_authors = $this->researchersProposal->getCoAuthors($proposal_id);
        // fetch review assignments and reviewer expertise to show on the shared view
        $assignments_stmt = $this->assignment->getByProposal($proposal_id);
        $assignments = [];
        if ($assignments_stmt && $assignments_stmt->rowCount() > 0) {
            $ue = new UserExpertise();
            while ($ar = $assignments_stmt->fetch()) {
                $expertise_list = [];
                $exp_rows = $ue->getByUser($ar['reviewer_id']);
                if (!empty($exp_rows) && is_array($exp_rows)) {
                    foreach ($exp_rows as $ex) {
                        if (!empty($ex['expertise_name'])) $expertise_list[] = $ex['expertise_name'];
                    }
                }
                $ar['expertise'] = $expertise_list;
                $assignments[] = $ar;
            }
        }
        include 'views/shared/view_proposal.php';
    }

    

    // --- Admin functions ---
    public function adminIndex() {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        $status_filter = $_GET['status'] ?? null;
        $reviewer_filter = $_GET['reviewer'] ?? null;
        $q = isset($_GET['q']) ? trim($_GET['q']) : null;
        $category_filter = $_GET['category'] ?? null;
        $position_filter = $_GET['position'] ?? null;
        $department_filter = $_GET['department'] ?? null; // shown as Department in UI
        $course_filter = $_GET['course'] ?? null;

        $filters = [];
        if (!empty($status_filter) && is_numeric($status_filter)) {
            $filters['status_id'] = intval($status_filter);
        }
        if (!empty($position_filter)) $filters['position'] = $position_filter;
        if (!empty($category_filter) && is_numeric($category_filter)) $filters['category_id'] = intval($category_filter);
        if (!empty($department_filter)) $filters['department'] = $department_filter;
        if (!empty($course_filter)) $filters['course'] = $course_filter;
        if (!empty($q)) $filters['q'] = $q;

        // If filtering by reviewer id, use assignments to find proposal IDs
        if (!empty($reviewer_filter) && is_numeric($reviewer_filter)) {
            $assignments_stmt = $this->assignment->getByReviewer(intval($reviewer_filter));
            $ids = [];
            if ($assignments_stmt && $assignments_stmt->rowCount() > 0) {
                while ($a = $assignments_stmt->fetch()) {
                    $ids[] = $a['proposal_id'];
                }
            }
            $proposals = $this->proposal->getByIds($ids);
        } else {
            if (!empty($filters)) {
                $proposals = $this->proposal->getFiltered($filters);
            } else {
                $proposals = $this->proposal->readAll();
            }
        }

        // build dropdown options for researcher attributes
        $positions = [];
        $departments = [];
        $courses = [];
        $researchers_stmt = $this->user->getUsersByRole('researcher');
        if ($researchers_stmt && $researchers_stmt->rowCount() > 0) {
            while ($r = $researchers_stmt->fetch()) {
                if (!empty($r['position'])) $positions[$r['position']] = $r['position'];
                if (!empty($r['department'])) $departments[$r['department']] = $r['department'];
                if (!empty($r['course'])) $courses[$r['course']] = $r['course'];
            }
        }
        $positions = array_values($positions);
        sort($positions);
        $departments = array_values($departments);
        sort($departments);
        $courses = array_values($courses);
        sort($courses);

        $statuses_result = $this->status->readAll();
        $statuses = [];
        if ($statuses_result && $statuses_result->rowCount() > 0) {
            while ($row = $statuses_result->fetch()) {
                $statuses[] = $row;
            }
        }
        // categories for filter dropdown
        $categories_result = $this->category->readAll();
        $categories = [];
        if ($categories_result && $categories_result->rowCount() > 0) {
            while ($c = $categories_result->fetch()) {
                $categories[] = $c;
            }
        }
        // expose filters for view's UI convenience (similar to admin/users view)
        $filters = [
            'status' => $status_filter,
            'category' => $category_filter,
            'position' => $position_filter,
            'department' => $department_filter,
            'course' => $course_filter,
            'reviewer' => $reviewer_filter,
        ];

        // Build reviewer dropdown (admin may want to filter proposals by assigned reviewer)
        $reviewers = [];
        $reviewers_stmt = $this->user->getUsersByRole('reviewer');
        if ($reviewers_stmt && $reviewers_stmt->rowCount() > 0) {
            while ($r = $reviewers_stmt->fetch()) {
                $reviewers[] = $r;
            }
        }

        // Prefetch reviewer assignments for displayed proposals to avoid N+1 queries
        $proposal_list = [];
        if ($proposals && $proposals->rowCount() > 0) {
            $proposal_list = $proposals->fetchAll();
        }
        $reviewersByProposal = [];
        if (!empty($proposal_list)) {
            $ids = array_map(function($p){ return $p['id']; }, $proposal_list);
            $assignments_stmt = $this->assignment->getByProposalIds($ids);
            if ($assignments_stmt && $assignments_stmt->rowCount() > 0) {
                while ($a = $assignments_stmt->fetch()) {
                    $pid = $a['proposal_id'];
                    $name = trim($a['reviewer_name'] ?? '');
                    if ($name === '') continue;
                    if (!isset($reviewersByProposal[$pid])) $reviewersByProposal[$pid] = [];
                    if (!in_array($name, $reviewersByProposal[$pid])) $reviewersByProposal[$pid][] = $name;
                }
            }
        }

        include 'views/admin/proposals/index.php';
    }

    public function adminEdit($id) {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=admin/proposals');
            exit;
        }
        $categories = $this->category->readAll();
        $statuses = $this->status->readAll();
        $funds = (new Funds())->readAll();
        $types = (new ReviewType())->readAll();
        include 'views/admin/proposals/edit.php';
    }

    public function adminUpdate() {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/proposals');
            exit;
        }
        $id = $_POST['proposal_id'] ?? 0;
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=admin/proposals');
            exit;
        }
        $this->proposal->id = $id;
        $this->proposal->research_title = $_POST['research_title'];
        $this->proposal->category_id = $_POST['category_id'];
        $this->proposal->status_id = $_POST['status_id'];
        $this->proposal->funds_id = isset($_POST['funds_id']) && is_numeric($_POST['funds_id']) ? intval($_POST['funds_id']) : null;
        $this->proposal->type_id = isset($_POST['type_id']) && is_numeric($_POST['type_id']) ? intval($_POST['type_id']) : null;
        // optionally handle document upload
        if ($this->proposal->update()) {
            $_SESSION['success'] = 'Proposal updated.';
        } else {
            $_SESSION['error'] = 'Update failed.';
        }
        header('Location: index.php?page=admin/proposals');
        exit;
    }

    public function adminDelete($id) {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if (!$this->proposal->readOne($id)) {
            $_SESSION['error'] = 'Proposal not found.';
            header('Location: index.php?page=admin/proposals');
            exit;
        }
        if ($this->proposal->current_status === 'Approved') {
            $_SESSION['error'] = 'Cannot delete approved proposals.';
            header('Location: index.php?page=admin/proposals');
            exit;
        }
        if ($this->proposal->delete($id)) {
            $_SESSION['success'] = 'Proposal deleted.';
        } else {
            $_SESSION['error'] = 'Delete failed.';
        }
        header('Location: index.php?page=admin/proposals');
        exit;
    }

    /**
     * Export filtered proposals as PDF using mPDF if available.
     * Falls back to redirect with error message if mPDF is not installed.
     */
    public function adminExportPdf() {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        $status_filter = $_GET['status'] ?? null;
        $category_filter = $_GET['category'] ?? null;
        $position_filter = $_GET['position'] ?? null;
        $department_filter = $_GET['department'] ?? null;
        $course_filter = $_GET['course'] ?? null;
            $reviewer_filter = $_GET['reviewer'] ?? null;
            $q = isset($_GET['q']) ? trim($_GET['q']) : null;

        $filters = [];
        if (!empty($status_filter) && is_numeric($status_filter)) {
            $filters['status_id'] = intval($status_filter);
        }
        if (!empty($category_filter) && is_numeric($category_filter)) $filters['category_id'] = intval($category_filter);
        if (!empty($position_filter)) $filters['position'] = $position_filter;
        if (!empty($department_filter)) $filters['department'] = $department_filter;
        if (!empty($course_filter)) $filters['course'] = $course_filter;
            if (!empty($q)) $filters['q'] = $q;

        // If filtering by reviewer id, use assignments to find proposal IDs
        if (!empty($reviewer_filter) && is_numeric($reviewer_filter)) {
            $assignments_stmt = $this->assignment->getByReviewer(intval($reviewer_filter));
            $ids = [];
            if ($assignments_stmt && $assignments_stmt->rowCount() > 0) {
                while ($a = $assignments_stmt->fetch()) {
                    $ids[] = $a['proposal_id'];
                }
            }
            $proposals = $this->proposal->getByIds($ids);
        } else {
            if (!empty($filters)) {
                $proposals = $this->proposal->getFiltered($filters);
            } else {
                $proposals = $this->proposal->readAll();
            }
        }

        // Prepare HTML view for the report
        ob_start();
        $report_title = 'Proposal Report';
        // Build a list of report rows where each reviewer gets its own row
        $report_rows = [];
        $proposal_list = [];
        if ($proposals && $proposals->rowCount() > 0) {
            $proposal_list = $proposals->fetchAll();
        }
        foreach ($proposal_list as $p) {
            $pid = $p['id'];
            $a_stmt = $this->assignment->getByProposal($pid);
            $names = [];
            if ($a_stmt && $a_stmt->rowCount() > 0) {
                while ($ar = $a_stmt->fetch()) {
                    // If a specific reviewer filter is set, only include that reviewer
                    if (!empty($reviewer_filter) && is_numeric($reviewer_filter)) {
                        if (isset($ar['reviewer_id']) && intval($ar['reviewer_id']) !== intval($reviewer_filter)) continue;
                    }
                    $names[] = trim(($ar['reviewer_name'] ?? ''));
                }
            }
            if (empty($names)) {
                // If filtering by a reviewer and there are no matching reviewer assignments for this proposal, skip
                if (!empty($reviewer_filter) && is_numeric($reviewer_filter)) {
                    continue;
                }
                $row = $p;
                $row['reviewer'] = '';
                $report_rows[] = $row;
            } else {
                foreach (array_unique($names) as $rv) {
                    $row = $p;
                    $row['reviewer'] = $rv;
                    $report_rows[] = $row;
                }
            }
        }

        include 'views/admin/proposals/report.php';
        $html = ob_get_clean();

        // Debug helper: save and preview generated HTML when `pdf_debug=1` is present
        if (!empty($_GET['pdf_debug'])) {
            $dbgPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proposals_report_debug.html';
            @file_put_contents($dbgPath, $html);
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            echo "\n<!-- Saved to: " . htmlspecialchars($dbgPath) . " -->";
            exit;
        }

        // Attempt to use mPDF if installed via Composer
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            if (class_exists('Mpdf\\Mpdf')) {
                // raise memory limit for PDF generation if needed
                @ini_set('memory_limit', '1024M');

                try {
                    $mpdf = new \Mpdf\Mpdf([
                        'format' => 'A4-L',
                        'tempDir' => sys_get_temp_dir(),
                    ]);
                    // Ensure sufficient top margin so the header does not overlap content
                    try {
                        $mpdf->SetTopMargin(50);
                        $mpdf->SetFooterMargin(50);
                    } catch (\Throwable $e) {
                        // ignore if methods unavailable
                    }
                    // add simple footer with page numbers and render HTML in HTML_BODY mode
                    $mpdf->SetFooter('{PAGENO} of {nbpg}');
                    // Extract and register any <style> blocks as header CSS so they are applied correctly
                    if (preg_match_all('/<style\b[^>]*>(.*?)<\/style>/is', $html, $styleMatches)) {
                        foreach ($styleMatches[1] as $css) {
                            $mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
                        }
                        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
                    }

                    // Extract header/footer HTML and register with mPDF so they repeat on every page
                    if (preg_match('/<header\b[^>]*>.*?<\/header>/is', $html, $hmatch)) {
                        $headerHtml = $hmatch[0];
                        $html = preg_replace('/<header\b[^>]*>.*?<\/header>/is', '', $html);
                        try { $mpdf->SetHTMLHeader($headerHtml); } catch (\Throwable $e) { /* ignore header set errors */ }
                    }
                    if (preg_match('/<footer\b[^>]*>.*?<\/footer>/is', $html, $fmatch)) {
                        $footerHtml = $fmatch[0];
                        $html = preg_replace('/<footer\b[^>]*>.*?<\/footer>/is', '', $html);
                        try { $mpdf->SetHTMLFooter($footerHtml); } catch (\Throwable $e) { /* ignore footer set errors */ }
                    }

                    // Remove any <script> or <head> blocks to avoid them rendering as plain text
                    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
                    $html = preg_replace('/<head\b[^>]*>.*?<\/head>/is', '', $html);

                    $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
                } catch (\Throwable $e) {
                    error_log('mPDF render error: ' . $e->getMessage());
                    $_SESSION['error'] = 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
                    header('Location: index.php?page=admin/proposals');
                    exit;
                }

                $filename = 'proposals_report_' . date('Ymd_His') . '.pdf';
                // Output PDF as string and send with headers to keep behavior consistent
                try {
                    $pdfContent = $mpdf->Output('', 'S');
                } catch (\Throwable $e) {
                    error_log('mPDF output error: ' . $e->getMessage());
                    $_SESSION['error'] = 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
                    header('Location: index.php?page=admin/proposals');
                    exit;
                }

                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $pdfContent;
                exit;
            }
        }

        // mPDF not available - instruct admin to install it
        $_SESSION['error'] = 'PDF export requires mPDF. Run: composer require mpdf/mpdf';
        header('Location: index.php?page=admin/proposals');
        exit;
    }

    private function validateProposal() {
        $errors = [];
        if (empty($this->proposal->research_title)) {
            $errors['research_title'] = 'Research title is required';
        }
        if (empty($this->proposal->category_id) || !is_numeric($this->proposal->category_id) || $this->proposal->category_id <= 0) {
            $errors['category_id'] = 'Please select a valid category';
        }
        return $errors;
    }
}
?>