<?php
$page_title = 'Researcher Dashboard';
include 'views/layout/header.php';

require_once 'models/ResearchProposal.php';
$proposalModel = new ResearchProposal();
$userId = $_SESSION['user_id'];
$proposals = $proposalModel->getByResearcher($userId);

$totalProposals = 0;
$statusCounts = ['Pending' => 0, 'Under Review' => 0, 'Revision' => 0, 'Approved' => 0, 'Rejected' => 0];
$recentProposals = [];

if ($proposals) {
    $all = $proposals->fetchAll();
    usort($all, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
    $totalProposals = count($all);
    foreach ($all as $row) {
        $status = $row['current_status'];
        if (isset($statusCounts[$status])) $statusCounts[$status]++;
        // Collect recent 5
        if (count($recentProposals) < 5) {
            $recentProposals[] = $row;
        }
    }
}
?>


<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
        <div class="stat-content">
            <h3>Total Proposals</h3>
            <div class="stat-number"><?= $totalProposals ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-content">
            <h3>Under Review</h3>
            <div class="stat-number"><?= $statusCounts['Under Review'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-content">
            <h3>Approved</h3>
            <div class="stat-number"><?= $statusCounts['Approved'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-content">
            <h3>Rejected</h3>
            <div class="stat-number"><?= $statusCounts['Rejected'] ?></div>
        </div>
    </div>
</div>

<!-- Recent Proposals -->
<div class="table-container">
    <h3><i class="fas fa-file-alt"></i> Recent Proposals</h3>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($recentProposals)): ?>
                <?php foreach ($recentProposals as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['research_title']) ?></td>
                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                    <td><span class="badge badge-<?= $row['current_status'] == 'Approved' ? 'success' : ($row['current_status'] == 'Rejected' ? 'danger' : 'warning') ?>"><?= $row['current_status'] ?></span></td>
                    <td><?= !empty($row['submitted_at']) ? date('F d, Y', strtotime($row['submitted_at'])) : '' ?></td>
                    <td><a href="index.php?page=proposal/view&id=<?= $row['id'] ?>" class="btn btn-sm btn-teal"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No proposals yet. <a href="index.php?page=researcher/submit">Submit your first proposal</a></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <div class="card-actions">
        <a href="index.php?page=researcher/my_proposals" class="btn btn-sm btn-primary">View All Proposals</a>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>