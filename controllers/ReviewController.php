<?php
/**
 * ReviewController - Reviews: reviewer submits/edits reviews; admin lists/edits all reviews
 *
 * Reviewer: my assignments, submit review, my reviews, edit/delete own. Admin: list all reviews, edit, delete.
 * All actions require login; role is checked per method.
 */
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../models/ReviewAssignment.php';
require_once __DIR__ . '/../models/ResearchProposal.php';
require_once __DIR__ . '/../models/ProposalStatus.php';
require_once __DIR__ . '/AuthController.php';

class ReviewController {
    private $review;
    private $assignment;
    private $proposal;
    private $status;

    public function __construct() {
        if (!AuthController::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }
        $this->review = new Review();
        $this->assignment = new ReviewAssignment();
        $this->proposal = new ResearchProposal();
        $this->status = new ProposalStatus();
    }

    // --- Reviewer functions ---
    public function myAssignments() {
        if (AuthController::getUserRole() !== 'reviewer') {
            $_SESSION['error'] = 'Unauthorized';
            header('Location: index.php?page=home');
            exit;
        }
        $reviewer_id = AuthController::getCurrentUserId();
        $assignments = $this->assignment->getByReviewer($reviewer_id);
        include 'views/reviewer/my_assignments.php';
    }

    public function showReviewForm($assignment_id) {
        if (AuthController::getUserRole() !== 'reviewer') {
            header('Location: index.php?page=home');
            exit;
        }
        $reviewer_id = AuthController::getCurrentUserId();
        if (!$this->assignment->readOne($assignment_id)) {
            $_SESSION['error'] = 'Assignment not found';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        if ($this->assignment->reviewer_id != $reviewer_id) {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        if ($this->review->assignmentHasReview($assignment_id)) {
            $_SESSION['error'] = 'Review already submitted for this assignment';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        $this->proposal->readOne($this->assignment->proposal_id);
        include 'views/reviewer/submit_review.php';
    }

    public function submitReview() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        $assignment_id = $_POST['assignment_id'] ?? 0;
        $result = $_POST['result'] ?? '';
        $comments = $_POST['comments'] ?? '';
        if (empty($assignment_id) || empty($result)) {
            $_SESSION['error'] = 'Review result is required';
            header('Location: index.php?page=reviewer/review&id=' . $assignment_id);
            exit;
        }
        if (!$this->assignment->readOne($assignment_id)) {
            $_SESSION['error'] = 'Assignment not found';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        if ($this->assignment->reviewer_id != AuthController::getCurrentUserId()) {
            $_SESSION['error'] = 'Unauthorized access';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        if ($this->review->assignmentHasReview($assignment_id)) {
            $_SESSION['error'] = 'Review already submitted';
            header('Location: index.php?page=reviewer/assignments');
            exit;
        }
        $review_document_path = null;
        if (isset($_FILES['review_document']) && $_FILES['review_document']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "uploads/reviews/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . '_' . uniqid() . '_' . basename($_FILES["review_document"]["name"]);
            $target_file = $target_dir . $file_name;
            $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (in_array($_FILES["review_document"]["type"], $allowed_types)) {
                if (move_uploaded_file($_FILES["review_document"]["tmp_name"], $target_file)) {
                    $review_document_path = $target_file;
                }
            }
        }
        $this->review->assignment_id = $assignment_id;
        $this->review->result = $result;
        $this->review->comments = $comments;
        // map ethical comments from form to review model EC fields
        $eth = $_POST['ethical_comments'] ?? [];
        $map = [
            'conflict_of_interest' => 'ec3_1',
            'privacy_confidentiality' => 'ec3_2',
            'informed_consent' => 'ec3_3',
            'vulnerability' => 'ec3_4',
            'recruitment' => 'ec3_5',
            'assent' => 'ec3_6',
            'risks' => 'ec3_7',
            'benefits' => 'ec3_8',
            'incentives' => 'ec3_9',
            'community' => 'ec3_10',
            'collaborative_terms' => 'ec3_11',
            'other_issues' => 'ec3_12'
        ];
        // Only overwrite EC fields when the form provided a value for that key.
        // This preserves existing EC comments that the user didn't change on the edit form.
        foreach ($map as $k => $prop) {
            if (array_key_exists($k, $eth)) {
                $this->review->{$prop} = strlen(trim($eth[$k])) ? $eth[$k] : null;
            }
        }
        $this->review->review_document_path = $review_document_path;
        if ($this->review->create()) {
            $proposal_id = $this->assignment->proposal_id;
            if ($result === 'approved') $new_status = 'Approved';
            elseif ($result === 'rejected') $new_status = 'Rejected';
            else $new_status = 'Revision';
            $status_id = $this->status->getStatusIdByName($new_status);
            $this->proposal->id = $proposal_id;
            $this->proposal->updateStatus($status_id);
            $_SESSION['success'] = 'Review submitted successfully';
        } else {
            $_SESSION['error'] = 'Failed to submit review';
        }
        header('Location: index.php?page=reviewer/assignments');
        exit;
    }

    public function myReviews() {
        if (AuthController::getUserRole() !== 'reviewer') {
            header('Location: index.php?page=home');
            exit;
        }
        $reviewer_id = AuthController::getCurrentUserId();
        $reviews = $this->review->getByReviewer($reviewer_id);
        include 'views/reviewer/my_reviews.php';
    }

    public function edit($id) {
        if (AuthController::getUserRole() !== 'reviewer') {
            header('Location: index.php?page=home');
            exit;
        }
        $reviewer_id = AuthController::getCurrentUserId();
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        $this->assignment->readOne($this->review->assignment_id);
        if ($this->assignment->reviewer_id != $reviewer_id) {
            $_SESSION['error'] = 'Unauthorized.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        include 'views/reviewer/edit_review.php';
    }

    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        $id = $_POST['review_id'];
        $reviewer_id = AuthController::getCurrentUserId();
        $this->review->id = $id;
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        $this->assignment->readOne($this->review->assignment_id);
        if ($this->assignment->reviewer_id != $reviewer_id) {
            $_SESSION['error'] = 'Unauthorized.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        $this->review->result = $_POST['result'];
        $this->review->comments = $_POST['comments'];
        // map ethical comments when updating
        $eth = $_POST['ethical_comments'] ?? [];
        $map = [
            'conflict_of_interest' => 'ec3_1',
            'privacy_confidentiality' => 'ec3_2',
            'informed_consent' => 'ec3_3',
            'vulnerability' => 'ec3_4',
            'recruitment' => 'ec3_5',
            'assent' => 'ec3_6',
            'risks' => 'ec3_7',
            'benefits' => 'ec3_8',
            'incentives' => 'ec3_9',
            'community' => 'ec3_10',
            'collaborative_terms' => 'ec3_11',
            'other_issues' => 'ec3_12'
        ];
        foreach ($map as $k => $prop) {
            $this->review->{$prop} = isset($eth[$k]) && strlen(trim($eth[$k])) ? $eth[$k] : null;
        }
        if (isset($_FILES['review_document']) && $_FILES['review_document']['error'] === UPLOAD_ERR_OK) {
            // upload new doc
            $target_dir = "uploads/reviews/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . '_' . uniqid() . '_' . basename($_FILES["review_document"]["name"]);
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($_FILES["review_document"]["tmp_name"], $target_file)) {
                $this->review->review_document_path = $target_file;
            }
        }
        if ($this->review->update()) {
            // update proposal status according to edited review result
            $proposal_id = $this->assignment->proposal_id;
            if ($this->review->result === 'approved') $new_status = 'Approved';
            elseif ($this->review->result === 'rejected') $new_status = 'Rejected';
            else $new_status = 'Revision';
            $status_id = $this->status->getStatusIdByName($new_status);
            if ($status_id !== false) {
                $this->proposal->id = $proposal_id;
                $this->proposal->updateStatus($status_id);
            }
            $_SESSION['success'] = 'Review updated.';
        } else {
            $_SESSION['error'] = 'Update failed.';
        }
        header('Location: index.php?page=reviewer/my_reviews');
        exit;
    }

    public function delete($id) {
        $reviewer_id = AuthController::getCurrentUserId();
        $this->review->id = $id;
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        $this->assignment->readOne($this->review->assignment_id);
        if ($this->assignment->reviewer_id != $reviewer_id) {
            $_SESSION['error'] = 'Unauthorized.';
            header('Location: index.php?page=reviewer/my_reviews');
            exit;
        }
        if ($this->review->delete($id)) {
            // also move proposal back to under review so it shows in assignments
            $proposal_id = $this->assignment->proposal_id;
            $status_id = $this->status->getStatusIdByName('Under Review');
            if ($status_id !== false) {
                $this->proposal->id = $proposal_id;
                $this->proposal->updateStatus($status_id);
            }
            $_SESSION['success'] = 'Review deleted.';
        } else {
            $_SESSION['error'] = 'Delete failed.';
        }
        // after deletion, go back to assignments rather than reviews
        header('Location: index.php?page=reviewer/assignments');
        exit;
    }
    // --- Admin functions: list, edit, update, delete reviews ---
    public function adminIndex() {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        $reviews = $this->review->readAll();
        include 'views/admin/reviews/index.php';
    }

    public function adminEdit($id) {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=admin/reviews');
            exit;
        }
        include 'views/admin/reviews/edit.php';
    }

    public function adminUpdate() {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=admin/reviews');
            exit;
        }
        $id = $_POST['review_id'] ?? 0;
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=admin/reviews');
            exit;
        }
        $this->review->id = $id;
        $this->review->result = $_POST['result'] ?? $this->review->result;
        $this->review->comments = $_POST['comments'] ?? $this->review->comments;
        if (isset($_FILES['review_document']) && $_FILES['review_document']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "uploads/reviews/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . '_' . uniqid() . '_' . basename($_FILES["review_document"]["name"]);
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($_FILES["review_document"]["tmp_name"], $target_file)) {
                $this->review->review_document_path = $target_file;
            }
        }
        if ($this->review->update()) {
            $_SESSION['success'] = 'Review updated.';
        } else {
            $_SESSION['error'] = 'Update failed.';
        }
        header('Location: index.php?page=admin/reviews');
        exit;
    }

    public function adminDelete($id) {
        if (AuthController::getUserRole() !== 'admin') {
            header('Location: index.php?page=home');
            exit;
        }
        if (!$this->review->readOne($id)) {
            $_SESSION['error'] = 'Review not found.';
            header('Location: index.php?page=admin/reviews');
            exit;
        }
        if ($this->review->delete($id)) {
            $_SESSION['success'] = 'Review deleted.';
        } else {
            $_SESSION['error'] = 'Delete failed.';
        }
        header('Location: index.php?page=admin/reviews');
        exit;
    }
}
?>