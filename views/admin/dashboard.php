<?php
/**
 * Admin Dashboard - Stats and quick actions (loaded by index.php?page=admin/dashboard)
 * Shows assignment counts, proposal counts, and links to users, proposals, assignments, reviews.
 */
$page_title = 'Admin Dashboard';
include 'views/layout/header.php';
require_once 'models/ReviewAssignment.php';
require_once 'models/ResearchProposal.php';

$assignmentModel = new ReviewAssignment();
$stats = $assignmentModel->getAssignmentStats();

$proposalModel = new ResearchProposal();
$allProposals = $proposalModel->readAll();
$proposalCount = $allProposals ? $allProposals->rowCount() : 0;
$pendingProposals = 0;
if ($allProposals) {
    while ($row = $allProposals->fetch()) {
        if (in_array($row['current_status'] ?? '', ['Pending', 'Under Review', 'Revision'])) {
            $pendingProposals++;
        }
    }
}
?>


<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon stat-icon--purple"><i class="fas fa-tasks"></i></div>
        <div class="stat-content">
            <h3>Total Assignments</h3>
            <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon stat-icon--orange"><i class="fas fa-clock"></i></div>
        <div class="stat-content">
            <h3>Pending Reviews</h3>
            <div class="stat-number"><?= $stats['status']['pending'] ?? 0 ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon stat-icon--green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-content">
            <h3>Completed</h3>
            <div class="stat-number"><?= $stats['status']['completed'] ?? 0 ?></div>
        </div>
    </div>
    <?php
    $overdue_link = 'index.php?page=admin/assignments';
    try {
        require_once __DIR__ . '/../../models/ProposalStatus.php';
        $ps = new ProposalStatus();
        $oid = $ps->getStatusIdByName('Overdue');
        if ($oid !== false) $overdue_link = 'index.php?page=admin/proposals&status=' . intval($oid);
    } catch (Exception $e) {}
    ?>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-content">
            <h3>Overdue</h3>
            <div class="stat-number"><a href="<?= htmlspecialchars($overdue_link) ?>" class="stat-link"><?= $stats['overdue'] ?? 0 ?></a></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
        <div class="stat-content">
            <h3>Total Proposals</h3>
            <div class="stat-number"><?= $proposalCount ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon stat-icon--orange"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-content">
            <h3>Pending Proposals</h3>
            <div class="stat-number"><a href="index.php?page=admin/pending" class="stat-link"><?= $pendingProposals ?></a></div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h2>Quick Actions</h2>
    </div>
    <div class="quick-actions">
        <a href="index.php?page=admin/users" class="btn btn-primary"><i class="fas fa-users"></i> Manage Users</a>
        <a href="index.php?page=admin/proposals" class="btn btn-primary"><i class="fas fa-file-alt"></i> All Proposals</a>
        <a href="index.php?page=admin/pending" class="btn btn-secondary"><i class="fas fa-clock"></i> Pending Proposals</a>
        <a href="index.php?page=admin/assignments" class="btn btn-secondary"><i class="fas fa-tasks"></i> Assignments</a>
        <a href="<?= htmlspecialchars($overdue_link) ?>" class="btn btn-secondary"><i class="fas fa-exclamation-triangle"></i> Overdue Reviews</a>
        
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>
