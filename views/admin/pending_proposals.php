<?php
$page_title = 'Pending Proposals';
include 'views/layout/header.php';
$proposals = $proposals ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>Proposals Pending Review Assignment</h2>
    </div>
    <div class="table-controls">
        <div class="controls-left"></div>
        <div class="controls-right">
            <div class="table-toolbar">
                <input id="pending-proposals-search" class="search" placeholder="Search pending proposals..." aria-label="Search pending proposals">
            </div>
        </div>
    </div>
    <div class="table-responsive resizable-table" id="pending-proposals-wrapper">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Author</th>
                <th>Category</th>
                <th>Submitted</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($proposals && $proposals->rowCount() > 0): while($row = $proposals->fetch()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?php $author = trim((($row['author_first_name'] ?? '') . ' ' . ($row['author_last_name'] ?? ''))); echo htmlspecialchars($author ?: 'Unknown'); ?></td>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><?= !empty($row['submitted_at']) ? date('F d, Y', strtotime($row['submitted_at'])) : '' ?></td>
                <td>
                    <div class="actions-dropdown">
                        <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                        <div class="actions-menu" role="menu" aria-hidden="true">
                            <a role="menuitem" href="index.php?page=admin/assign&id=<?= $row['id'] ?>">Assign Reviewer</a>
                            <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['id'] ?>">View Proposal</a>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="6">No pending proposals.</td></tr>
        <?php endif; ?>
        </tbody>
        </table>
    </div>
</div>
<?php include 'views/layout/footer.php'; ?>