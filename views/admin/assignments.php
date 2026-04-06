<?php
$page_title = 'All Assignments';
include 'views/layout/header.php';
$assignments = $assignments ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>All Review Assignments</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Author</th>
                <th>Reviewer</th>
                <th>Assigned</th>
                <th>Deadline</th>
                <th>Review Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($assignments && $assignments->rowCount() > 0): while($row = $assignments->fetch()): ?>
            <tr>
                <td><?= htmlspecialchars($row['proposal_id'] ?? $row['proposal_id']) ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?= htmlspecialchars(trim((($row['author_first_name'] ?? '') . ' ' . ($row['author_last_name'] ?? ''))) ?: 'Unknown') ?></td>
                <td><?= htmlspecialchars($row['reviewer_name']) ?></td>
                <td><?= !empty($row['assigned_at']) ? date('F d, Y', strtotime($row['assigned_at'])) : '' ?></td>
                <td><?= !empty($row['deadline']) ? date('F d, Y', strtotime($row['deadline'])) : '' ?></td>
                <td>
                    <?php 
                    if (isset($row['review_id'])) {
                        echo '<span class="badge badge-success">Completed</span>';
                    } elseif (strtotime($row['deadline']) < strtotime('today')) {
                        echo '<span class="badge badge-error">Overdue</span>';
                    } else {
                        echo '<span class="badge badge-warning">Pending</span>';
                    }
                    ?>
                </td>
                <td>
                    <?php if (!isset($row['review_id'])): ?>
                        <a class="btn" href="index.php?page=admin/assignment_edit&id=<?= $row['id'] ?>">Edit</a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="8">No assignments.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include 'views/layout/footer.php'; ?>