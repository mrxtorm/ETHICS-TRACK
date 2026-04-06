<?php
$page_title = 'View User';
include 'views/layout/header.php';
$user = $user ?? null;
$return_to = isset($_GET['return_to']) ? rawurldecode($_GET['return_to']) : null;
?>
<div class="card">
    <div class="card-header">
        <h2>User Details</h2>
    </div>
    <?php if ($user): ?>
    <table>
        <tr><th>ID</th><td><?= htmlspecialchars($user->id) ?></td></tr>
        <tr><th>Name</th><td><?= htmlspecialchars($user->first_name . ' ' . $user->last_name) ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($user->email) ?></td></tr>
        <tr><th>Role</th><td><?= htmlspecialchars(ucfirst($user->role)) ?></td></tr>
        <tr><th>Phone</th><td><?= htmlspecialchars($user->phone_number ?? '-') ?></td></tr>
        <tr><th>Department</th><td><?= htmlspecialchars($user->department ?? '-') ?></td></tr>
        <tr><th>Course</th><td><?= htmlspecialchars($user->course ?? '-') ?></td></tr>
        <tr><th>Position</th><td><?= htmlspecialchars($user->position ?? '-') ?></td></tr>
        <?php if ($user->role === 'reviewer'): ?>
            <tr><th>Expertise</th>
                <td>
                    <?php if (!empty($expertise) && is_array($expertise) && count($expertise) > 0): ?>
                        <ul>
                            <?php foreach($expertise as $e): ?>
                                <li><?= htmlspecialchars($e['expertise_name'] ?? $e['name'] ?? '-') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span>-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <div style="margin-top:12px;">
        <a href="<?= $return_to ? htmlspecialchars($return_to) : 'index.php?page=admin/users' ?>" class="btn">← Back to Users</a>
        <a href="index.php?page=admin/users/edit&id=<?= $user->id ?><?= $return_to ? '&return_to=' . rawurlencode($return_to) : '' ?>" class="btn btn-primary">Edit</a>
    </div>
    <?php else: ?>
        <div class="alert alert-danger">User not found.</div>
        <a href="<?= $return_to ? htmlspecialchars($return_to) : 'index.php?page=admin/users' ?>" class="btn">← Back to Users</a>
    <?php endif; ?>
</div>
<?php include 'views/layout/footer.php'; ?>
