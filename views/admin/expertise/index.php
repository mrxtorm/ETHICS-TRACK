<?php
$page_title = 'Manage Expertise';
include 'views/layout/header.php';
$expertise = $expertise ?? null;
?>
<div class="card">
    <div class="card-header"><h2>Expertise Areas</h2></div>
    <div style="padding:12px">
        <form method="POST" action="index.php?page=admin/expertise/create">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" class="form-control">
            </div>
            <div class="form-group">
                <button class="btn btn-primary">Add Expertise</button>
            </div>
        </form>
    </div>
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Description</th></tr></thead>
        <tbody>
            <?php if ($expertise && $expertise->rowCount() > 0): while($e = $expertise->fetch()): ?>
            <tr>
                <td><?= $e['id'] ?></td>
                <td><?= htmlspecialchars($e['name']) ?></td>
                <td><?= htmlspecialchars($e['description']) ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="3">No expertise defined.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'views/layout/footer.php'; ?>
