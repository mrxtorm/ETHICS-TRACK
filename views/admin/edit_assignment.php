<?php
$page_title = 'Edit Assignment';
include 'views/layout/header.php';
$assignment = $assignment ?? null;
$reviewers = $reviewers ?? null;
$proposal = $proposal ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>Edit Review Assignment</h2>
    </div>

    <?php if ($assignment): ?>
        <h3>Proposal</h3>
        <p><strong>ID:</strong> <?= $assignment->proposal_id ?> — <strong>Title:</strong> <?= htmlspecialchars($proposal->research_title ?? 'Unknown') ?></p>

        <form method="POST" action="index.php?page=admin/assignment_update">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
            <input type="hidden" name="assignment_id" value="<?= $assignment->id ?>">
            <div class="form-group">
                <label>Reviewer</label>
                <select name="reviewer_id" id="edit-reviewer-select" class="form-control" required>
                    <option value="" data-expertise="">Select Reviewer</option>
                    <?php if ($reviewers): while($rev = $reviewers->fetch()): ?>
                    <option value="<?= $rev['id'] ?>" data-expertise="<?= htmlspecialchars($rev['expertise'] ?? '') ?>" <?= ($rev['id'] == $assignment->reviewer_id) ? 'selected' : '' ?>><?= htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']) ?><?= !empty($rev['expertise']) ? ' (' . htmlspecialchars($rev['expertise']) . ')' : '' ?></option>
                    <?php endwhile; endif; ?>
                </select>
                <div id="edit-reviewer-expertise" class="helper-text" style="margin-top:8px">Select a reviewer to see their expertise.</div>
            </div>
            <div class="form-group">
                <label>Deadline</label>
                <input type="date" name="deadline" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($assignment->deadline) ?>" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Save Changes</button>
                <a href="index.php?page=admin/assignments" class="btn">Cancel</a>
            </div>
        </form>

    <?php else: ?>
        <div class="alert alert-danger">Assignment not found.</div>
        <a href="index.php?page=admin/assignments" class="btn">← Back to Assignments</a>
    <?php endif; ?>
</div>

<?php include 'views/layout/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var sel = document.getElementById('edit-reviewer-select');
    var preview = document.getElementById('edit-reviewer-expertise');
    if(!sel || !preview) return;
    function update(){
        var opt = sel.options[sel.selectedIndex];
        var exp = opt ? (opt.getAttribute('data-expertise') || '') : '';
        if(exp) {
            preview.innerHTML = 'Expertise: <strong>' + exp + '</strong>';
        } else {
            preview.textContent = sel.value ? 'No expertise listed for this reviewer.' : 'Select a reviewer to see their expertise.';
        }
    }
    sel.addEventListener('change', update);
    update();
});
</script>
