<?php
/**
 * ReviewAssignmentController - Admin only: assign reviewers to proposals, view assignments
 *
 * Handles: pending proposals list, assign reviewer form, create assignment, list all/overdue assignments.
 * Constructor redirects to home if the current user is not an admin.
 */
require_once __DIR__ . '/../models/ReviewAssignment.php';
require_once __DIR__ . '/../models/ResearchProposal.php';
require_once __DIR__ . '/../models/ResearchersProposal.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ProposalStatus.php';
require_once __DIR__ . '/../models/ResearchCategory.php';
require_once __DIR__ . '/../models/ReviewType.php';
require_once __DIR__ . '/AuthController.php';

class ReviewAssignmentController {
    private $assignment;
    private $proposal;
    private $user;
    private $status;
    
    /**
     * Validate and sanitize assignment data
     */
    private function validateAssignmentData($proposal_id, $reviewer_id, $deadline) {
        $errors = [];
        
        if (empty($proposal_id) || $proposal_id <= 0) {
            $errors[] = 'Invalid proposal ID';
        }
        
        if (empty($reviewer_id) || $reviewer_id <= 0) {
            $errors[] = 'Invalid reviewer ID';
        }
        
        if (empty($deadline)) {
            $errors[] = 'Deadline is required';
        } else {
            $deadline_date = DateTime::createFromFormat('Y-m-d', $deadline);
            if (!$deadline_date || $deadline_date->format('Y-m-d') !== $deadline) {
                $errors[] = 'Invalid date format. Use YYYY-MM-DD';
            } elseif ($deadline_date < new DateTime()) {
                $errors[] = 'Deadline cannot be in the past';
            }
        }
        
        return $errors;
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
    
    /**
     * Sanitize filter inputs
     */
    private function sanitizeFilters() {
        $filters = [];
        // Search by reviewer name/email or proposal title
        if (!empty($_GET['reviewer'])) {
            $filters['reviewer'] = htmlspecialchars(trim($_GET['reviewer']));
        }

        // Result filter: 'approved', 'rejected', 'under_review'
        if (!empty($_GET['result'])) {
            $allowed = ['approved', 'rejected', 'under_review'];
            $val = strtolower(trim($_GET['result']));
            if (in_array($val, $allowed)) $filters['result'] = $val;
        }

        // Time order: 'asc' or 'desc' (oldest->newest = asc)
        if (!empty($_GET['time'])) {
            $t = strtolower(trim($_GET['time']));
            if (in_array($t, ['asc','desc'])) {
                $filters['time_order'] = $t;
            }
        }
        
        return $filters;
    }

    public function __construct() {
        if (!AuthController::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }
        if (AuthController::getUserRole() !== 'admin') {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=home');
            exit;
        }
        $this->assignment = new ReviewAssignment();
        $this->proposal = new ResearchProposal();
        $this->user = new User();
        $this->status = new ProposalStatus();
    }

    /**
     * Show reviewer report with filters
     */
    public function reviewerReport() {
        try {
            // Debug: log incoming GET and sanitized filters to help debugging filter issues
            error_log('reviewerReport - GET: ' . json_encode($_GET));
            $filters = $this->sanitizeFilters();
            error_log('reviewerReport - filters: ' . json_encode($filters));
            
            if (!empty($filters)) {
                $assignments = $this->assignment->getFiltered($filters);
            } else {
                $assignments = $this->assignment->readAll();
            }
            
            // Build dropdowns
            $reviewers_stmt = $this->user->getUsersByRole('reviewer');
            $reviewers = $reviewers_stmt ? $reviewers_stmt->fetchAll() : [];
            
            $statuses_result = $this->status->readAll();
            $statuses = $statuses_result ? $statuses_result->fetchAll() : [];
            
            $categoryModel = new ResearchCategory();
            $categories_stmt = $categoryModel->readAll();
            $categories = $categories_stmt ? $categories_stmt->fetchAll() : [];
            
            // Get unique departments and courses from reviewers
            $departments = [];
            $courses = [];
            $reviewers_stmt2 = $this->user->getUsersByRole('reviewer');
            if ($reviewers_stmt2) {
                while ($rr = $reviewers_stmt2->fetch()) {
                    if (!empty($rr['department'])) {
                        $departments[$rr['department']] = $rr['department'];
                    }
                    if (!empty($rr['course'])) {
                        $courses[$rr['course']] = $rr['course'];
                    }
                }
            }
            $departments = array_values($departments);
            sort($departments);
            $courses = array_values($courses);
            sort($courses);
            
            // This report view was merged into the All Proposals page.
            header('Location: index.php?page=admin/proposals');
            exit;
            
        } catch (Exception $e) {
            error_log("Error in reviewerReport: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading the report';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * Export reviewer report as PDF
     */
    public function reviewerExportPdf() {
        try {
            $filters = $this->sanitizeFilters();
            
            if (!empty($filters)) {
                $assignments = $this->assignment->getFiltered($filters);
            } else {
                $assignments = $this->assignment->readAll();
            }
            
            ob_start();
            $report_title = 'Reviewer Assignments Report';
            // This export was merged into the proposals export. Redirect to proposals export.
            header('Location: index.php?page=admin/proposals/export');
            exit;
            $html = ob_get_clean();
            
            // Attempt to use mPDF if installed via Composer
            if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
                require_once __DIR__ . '/../vendor/autoload.php';
                if (class_exists('Mpdf\\Mpdf')) {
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
                        $mpdf->SetFooter('{PAGENO} of {nbpg}');
                        // Extract <style> blocks and register as header CSS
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
                            try { $mpdf->SetHTMLHeader($headerHtml); } catch (\Throwable $e) { }
                        }
                        if (preg_match('/<footer\b[^>]*>.*?<\/footer>/is', $html, $fmatch)) {
                            $footerHtml = $fmatch[0];
                            $html = preg_replace('/<footer\b[^>]*>.*?<\/footer>/is', '', $html);
                            try { $mpdf->SetHTMLFooter($footerHtml); } catch (\Throwable $e) { }
                        }

                        // Remove head/script blocks that could be printed as text
                        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
                        $html = preg_replace('/<head\b[^>]*>.*?<\/head>/is', '', $html);
                        $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
                        $filename = 'reviewer_report_' . date('Ymd_His') . '.pdf';
                        $pdfContent = $mpdf->Output('', 'S');
                        header('Content-Type: application/pdf');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Cache-Control: private, max-age=0, must-revalidate');
                        header('Pragma: public');
                        echo $pdfContent;
                        exit;
                    } catch (\Throwable $e) {
                        error_log('mPDF render error: ' . $e->getMessage());
                        $_SESSION['error'] = 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
                        header('Location: index.php?page=admin/assignments');
                        exit;
                    }
                }
            }

            $_SESSION['error'] = 'PDF export requires mPDF. Please contact administrator.';
            header('Location: index.php?page=admin/assignments');
            exit;
            
        } catch (Exception $e) {
            error_log("Error in reviewerExportPdf: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while generating PDF';
            header('Location: index.php?page=admin/assignments');
            exit;
        }
    }

    /**
     * List proposals with status "Submitted" (ready to assign a reviewer)
     */
    public function showPendingProposals() {
        try {
            // status used across the app for new submissions is 'Pending'
            $status_id = $this->status->getStatusIdByName('Pending');
            if ($status_id === false) {
                error_log("Submitted status not found in database");
                $_SESSION['error'] = 'System configuration error: Submitted status missing';
                $proposals = null;
            } else {
                $proposals = $this->proposal->getByStatus($status_id);
            }
            include 'views/admin/pending_proposals.php';
        } catch (Exception $e) {
            error_log("Error in showPendingProposals: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading pending proposals';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * Show form to assign a reviewer to the given proposal
     */
    public function showAssignForm($proposal_id) {
        $proposal_id = filter_var($proposal_id, FILTER_VALIDATE_INT);
        
        if (!$proposal_id || $proposal_id <= 0) {
            $_SESSION['error'] = 'Invalid proposal ID provided';
            header('Location: index.php?page=admin/pending');
            exit;
        }
        
        try {
            if (!$this->proposal->readOne($proposal_id)) {
                $_SESSION['error'] = 'Proposal not found';
                header('Location: index.php?page=admin/pending');
                exit;
            }
            
            $reviewers = $this->user->getUsersByRole('reviewer');
            $types = (new ReviewType())->readAll();
            $existing_assignments = $this->assignment->getByProposal($proposal_id);
            $proposal = $this->proposal;
            
            // Load authors
            $rp = new ResearchersProposal();
            $main_author = $rp->getMainAuthor($proposal_id);
            $co_authors = $rp->getCoAuthors($proposal_id);
            $category_name = $proposal->category_name ?? 'Unknown';
            $status_name = $proposal->current_status ?? 'Unknown';
            
            include 'views/admin/assign_reviewer.php';
            
        } catch (Exception $e) {
            error_log("Error in showAssignForm for proposal ID {$proposal_id}: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading the assignment form';
            header('Location: index.php?page=admin/pending');
            exit;
        }
    }

    /**
     * Create a new review assignment from POST
     */
    public function assign() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/pending');
            exit;
        }
        
        // Validate CSRF token
        if (!$this->validateCSRFToken()) {
            header('Location: index.php?page=admin/pending');
            exit;
        }
        
        $proposal_id = isset($_POST['proposal_id']) ? filter_var($_POST['proposal_id'], FILTER_VALIDATE_INT) : 0;
        // support multiple reviewers via reviewer_ids[] or single reviewer_id
        $reviewer_ids = [];
        if (!empty($_POST['reviewer_ids']) && is_array($_POST['reviewer_ids'])) {
            foreach ($_POST['reviewer_ids'] as $rid) {
                $rid = filter_var($rid, FILTER_VALIDATE_INT);
                if ($rid && $rid > 0) $reviewer_ids[] = $rid;
            }
        } elseif (!empty($_POST['reviewer_id'])) {
            $rid = filter_var($_POST['reviewer_id'], FILTER_VALIDATE_INT);
            if ($rid && $rid > 0) $reviewer_ids[] = $rid;
        }
        $deadline = isset($_POST['deadline']) ? trim($_POST['deadline']) : '';
        $type_id = isset($_POST['type_id']) && is_numeric($_POST['type_id']) ? intval($_POST['type_id']) : null;
        
        // Validate input
        // validate basic inputs and each reviewer
        $errors = [];
        if (empty($reviewer_ids)) {
            $errors[] = 'No reviewer selected';
        }
        foreach ($reviewer_ids as $rid) {
            $errs = $this->validateAssignmentData($proposal_id, $rid, $deadline);
            if (!empty($errs)) $errors = array_merge($errors, $errs);
        }
        if (!empty($errors)) {
            $_SESSION['error'] = implode(', ', array_unique($errors));
            header('Location: index.php?page=admin/assign&id=' . $proposal_id);
            exit;
        }
        
        try {
            $created = 0;
            $skipped = 0;
            foreach ($reviewer_ids as $rid) {
                if ($this->assignment->isReviewerAssigned($proposal_id, $rid)) {
                    $skipped++;
                    continue;
                }
                $this->assignment->proposal_id = $proposal_id;
                $this->assignment->reviewer_id = $rid;
                $this->assignment->assigner_id = AuthController::getCurrentUserId();
                $this->assignment->deadline = $deadline;
                if ($this->assignment->create()) $created++;
            }

            if ($created > 0) {
                // Optionally set proposal type (admin action)
                if (!empty($type_id)) {
                    if ($this->proposal->readOne($proposal_id)) {
                        $this->proposal->type_id = $type_id;
                        $this->proposal->update();
                    }
                }
                // Update proposal status to Under Review
                $status_id = $this->status->getStatusIdByName('Under Review');
                if ($status_id !== false) {
                    $this->proposal->id = $proposal_id;
                    $this->proposal->updateStatus($status_id);
                }
                $_SESSION['success'] = "Assigned {$created} reviewer(s)" . ($skipped ? ", skipped {$skipped} already-assigned" : '');
                header('Location: index.php?page=admin/pending');
                exit;
            }
            $_SESSION['error'] = 'No new assignments were created (all selected reviewers may already be assigned)';
            header('Location: index.php?page=admin/assign&id=' . $proposal_id);
            exit;
            
        } catch (Exception $e) {
            error_log("Error in assign: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while assigning reviewer';
            header('Location: index.php?page=admin/assign&id=' . $proposal_id);
            exit;
        }
    }

    /**
     * List all review assignments
     */
    public function viewAssignments() {
        try {
            $assignments = $this->assignment->readAll();
            include 'views/admin/assignments.php';
        } catch (Exception $e) {
            error_log("Error in viewAssignments: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading assignments';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * List assignments that do not yet have a review submitted
     */
    public function viewPendingAssignments() {
        try {
            $assignments = $this->assignment->getPendingAssignments();
            include 'views/admin/pending_assignments.php';
        } catch (Exception $e) {
            error_log("Error in viewPendingAssignments: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading pending assignments';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * List assignments past their deadline with no review yet
     */
    public function viewOverdueAssignments() {
        try {
            $status_id = $this->status->getStatusIdByName('Overdue');
            if ($status_id !== false) {
                header('Location: index.php?page=admin/proposals&status=' . intval($status_id));
                exit;
            }
            
            // Fallback: show assignments list if no 'Overdue' status is configured
            error_log("Overdue status not configured, using fallback method");
            $assignments = $this->assignment->getOverdueAssignments();
            include 'views/admin/pending_assignments.php';
            
        } catch (Exception $e) {
            error_log("Error in viewOverdueAssignments: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading overdue assignments';
            header('Location: index.php?page=admin/dashboard');
            exit;
        }
    }

    /**
     * Show edit form for a specific assignment
     */
    public function showEditForm($assignment_id) {
        $assignment_id = filter_var($assignment_id, FILTER_VALIDATE_INT);
        
        if (!$assignment_id || $assignment_id <= 0) {
            $_SESSION['error'] = 'Invalid assignment ID provided';
            header('Location: index.php?page=admin/assignments');
            exit;
        }
        
        try {
            if (!$this->assignment->readOne($assignment_id)) {
                $_SESSION['error'] = 'Assignment not found';
                header('Location: index.php?page=admin/assignments');
                exit;
            }
            
            $reviewers = $this->user->getUsersByRole('reviewer');
            $assignment = $this->assignment;
            
            // Load proposal details for display
            $proposal = null;
            if ($this->proposal->readOne($assignment->proposal_id)) {
                $proposal = $this->proposal;
            }
            
            include 'views/admin/edit_assignment.php';
            
        } catch (Exception $e) {
            error_log("Error in showEditForm for assignment ID {$assignment_id}: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while loading the edit form';
            header('Location: index.php?page=admin/assignments');
            exit;
        }
    }

    /**
     * Update assignment (POST)
     */
    public function updateAssignment() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/assignments');
            exit;
        }
        
        // Validate CSRF token
        if (!$this->validateCSRFToken()) {
            header('Location: index.php?page=admin/assignments');
            exit;
        }
        
        $assignment_id = isset($_POST['assignment_id']) ? filter_var($_POST['assignment_id'], FILTER_VALIDATE_INT) : 0;
        $reviewer_id = isset($_POST['reviewer_id']) ? filter_var($_POST['reviewer_id'], FILTER_VALIDATE_INT) : 0;
        $deadline = isset($_POST['deadline']) ? trim($_POST['deadline']) : '';
        
        // Validate input
        $errors = $this->validateAssignmentData($assignment_id, $reviewer_id, $deadline);
        if (!empty($errors)) {
            $_SESSION['error'] = implode(', ', $errors);
            header('Location: index.php?page=admin/assignment_edit&id=' . $assignment_id);
            exit;
        }
        
        try {
            // Load existing assignment to find proposal_id
            if (!$this->assignment->readOne($assignment_id)) {
                $_SESSION['error'] = 'Assignment not found';
                header('Location: index.php?page=admin/assignments');
                exit;
            }
            
            $proposal_id = $this->assignment->proposal_id;
            
            // Prevent assigning same reviewer twice for same proposal (except this assignment)
            if ($this->assignment->isReviewerAssignedExcept($proposal_id, $reviewer_id, $assignment_id)) {
                $_SESSION['error'] = 'Reviewer already assigned to this proposal';
                header('Location: index.php?page=admin/assignment_edit&id=' . $assignment_id);
                exit;
            }
            
            $this->assignment->id = $assignment_id;
            $this->assignment->reviewer_id = $reviewer_id;
            $this->assignment->deadline = $deadline;
            
            if ($this->assignment->update()) {
                $_SESSION['success'] = 'Assignment updated successfully';
                error_log("Assignment updated: ID {$assignment_id} by admin ID: " . AuthController::getCurrentUserId());
                header('Location: index.php?page=admin/assignments');
                exit;
            } else {
                $_SESSION['error'] = 'Failed to update assignment';
                header('Location: index.php?page=admin/assignment_edit&id=' . $assignment_id);
                exit;
            }
            
        } catch (Exception $e) {
            error_log("Error in updateAssignment for ID {$assignment_id}: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred while updating the assignment';
            header('Location: index.php?page=admin/assignments');
            exit;
        }
    }
}
?>