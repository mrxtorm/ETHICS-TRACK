<?php
$page_title = 'Reviewer Dashboard';
include 'views/layout/header.php';

require_once 'models/ReviewAssignment.php';
require_once 'models/Review.php';

$assignmentModel = new ReviewAssignment();
$reviewModel = new Review();
$reviewerId = $_SESSION['user_id'];

$assignments = $assignmentModel->getByReviewer($reviewerId);
$pendingCount = 0;
$overdueCount = 0;
$completedCount = 0;
$pendingList = [];
$recentReviews = [];

    if ($assignments) {
    $all = $assignments->fetchAll();
    usort($all, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
    foreach ($all as $row) {
        if (is_null($row['review_id'])) {
            $pendingCount++;
            if (strtotime($row['deadline']) < time()) {
                $overdueCount++;
            }
            if (count($pendingList) < 5) {
                $pendingList[] = $row;
            }
        } else {
            $completedCount++;
            if (count($recentReviews) < 5) {
                $recentReviews[] = $row;
            }
        }
    }
}
?>


<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-inbox"></i></div>
        <div class="stat-content">
            <h3>Pending Reviews</h3>
            <div class="stat-number"><?= $pendingCount ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-content">
            <h3>Completed</h3>
            <div class="stat-number"><?= $completedCount ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-content">
            <h3>Overdue</h3>
            <div class="stat-number"><?= $overdueCount ?></div>
        </div>
    </div>
</div>

<!-- Pending Assignments -->
<div class="table-container">
    <h3><i class="fas fa-clock"></i> Pending Assignments</h3>
    <table>
        <thead>
            <tr>
                <th>Proposal</th>
                <th>Deadline</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($pendingList)): ?>
                <?php foreach ($pendingList as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['research_title']) ?></td>
                    <td><?= !empty($row['deadline']) ? date('F d, Y', strtotime($row['deadline'])) : '' ?></td>
                    <td>
                        <?php if (strtotime($row['deadline']) < time()): ?>
                            <span class="badge badge-danger">Overdue</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions-dropdown">
                            <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                            <div class="actions-menu" role="menu" aria-hidden="true">
                                <a role="menuitem" href="index.php?page=reviewer/review&id=<?= $row['id'] ?>">Submit Review</a>
                                <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['proposal_id'] ?? '' ?>">View Proposal</a>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No pending assignments.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <div class="card-actions">
        <a href="index.php?page=reviewer/assignments" class="btn btn-sm btn-primary">View All Assignments</a>
    </div>
</div>

<!-- Recent Reviews -->
<div class="table-container">
    <h3><i class="fas fa-star"></i> Recent Reviews</h3>
    <table>
        <thead>
            <tr>
                <th>Proposal</th>
                <th>Result</th>
                <th>Reviewed At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($recentReviews)): ?>
                <?php foreach ($recentReviews as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['research_title']) ?></td>
                    <td><span class="badge badge-<?= $row['result'] == 'approved' ? 'success' : ($row['result'] == 'rejected' ? 'danger' : 'warning') ?>"><?= ucfirst($row['result']) ?></span></td>
                    <td><?= !empty($row['reviewed_at']) ? date('F d, Y', strtotime($row['reviewed_at'])) : '' ?></td>
                    <td>
                        <div class="actions-dropdown">
                            <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                            <div class="actions-menu" role="menu" aria-hidden="true">
                                <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['id'] ?>">View Proposal</a>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No reviews yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <div class="card-actions">
        <a href="index.php?page=reviewer/my_reviews" class="btn btn-sm btn-primary">View All Reviews</a>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>