<?php
$page_title = 'My Proposals';
include 'views/layout/header.php';
$proposals = $proposals ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>My Proposals</h2>
        <a href="index.php?page=researcher/submit" class="btn btn-primary"><i class="fas fa-plus"></i> Submit New</a>
    </div>
    <div class="table-toolbar">
        <input id="proposal-search" class="search" placeholder="Search proposals..." aria-label="Search proposals">
    </div>
    <div class="table-responsive resizable-table" id="proposals-table-wrapper">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($proposals && $proposals->rowCount() > 0): while($row = $proposals->fetch()): 
                $status_class = '';
                if ($row['current_status'] == 'Approved') $status_class = 'badge-success';
                elseif ($row['current_status'] == 'Rejected') $status_class = 'badge-danger';
                else $status_class = 'badge-warning';
            ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><span class="badge <?= $status_class ?>"><?= $row['current_status'] ?></span></td>
                <td><?= !empty($row['submitted_at']) ? date('F d, Y', strtotime($row['submitted_at'])) : '' ?></td>
                <td>
                    <div class="actions-dropdown">
                        <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false">
                            <i class="fas fa-ellipsis-h"></i>
                        </button>
                        <div class="actions-menu" role="menu" aria-hidden="true">
                            <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['id'] ?>">View</a>
                            <?php if ($row['current_status'] !== 'Approved'): ?>
                                <a role="menuitem" href="index.php?page=researcher/edit&id=<?= $row['id'] ?>">Edit</a>
                                <a role="menuitem" class="danger" href="index.php?page=researcher/delete&id=<?= $row['id'] ?>" onclick="return confirm('Delete this proposal?')">Delete</a>
                            <?php else: ?>
                                <button class="disabled" disabled title="Approved proposals cannot be edited or deleted">Locked</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6">No proposals found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>