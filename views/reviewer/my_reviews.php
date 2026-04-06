<?php
$page_title = 'My Reviews';
include 'views/layout/header.php';
$reviews = $reviews ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>My Submitted Reviews</h2>
    </div>
    <div class="table-controls">
        <div class="controls-left"></div>
        <div class="controls-right">
            <div class="table-toolbar">
                <input id="review-search" class="search" placeholder="Search reviews..." aria-label="Search reviews">
            </div>
        </div>
    </div>
    <div class="table-responsive resizable-table" id="reviews-table-wrapper">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Reviewed</th>
                <th>Type</th>
                <th>Result</th>
                
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($reviews && $reviews->rowCount() > 0): while($row = $reviews->fetch()): ?>
            <tr>
                <td><?= $row['review_id'] ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?= !empty($row['reviewed_at']) ? date('F d, Y', strtotime($row['reviewed_at'])) : '' ?></td>
                <td><?= htmlspecialchars($row['review_type'] ?? '') ?></td>
                <td><span class="badge badge-<?= $row['result'] == 'approved' ? 'success' : ($row['result'] == 'rejected' ? 'danger' : 'warning') ?>"><?= ucfirst($row['result']) ?></span></td>

                <td>
                    <div class="actions-dropdown">
                        <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                        <div class="actions-menu" role="menu" aria-hidden="true">
                            <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['proposal_id'] ?? '' ?>">View Proposal</a>
                            <a role="menuitem" href="index.php?page=reviewer/edit_review&id=<?= $row['review_id'] ?>">Edit Review</a>
                            <a role="menuitem" class="danger" href="index.php?page=reviewer/delete_review&id=<?= $row['review_id'] ?>" onclick="return confirm('Delete this review?')">Delete</a>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6">No reviews submitted.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include 'views/layout/footer.php'; ?>