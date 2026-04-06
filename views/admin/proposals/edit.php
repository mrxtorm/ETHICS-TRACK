<?php
$page_title = 'Edit Proposal';
include 'views/layout/header.php';
$proposal = $this->proposal;
$categories = $categories ?? null;
$statuses = $statuses ?? null;
?>
<div class="card card-center">
    <div class="card-header">
        <h2>Edit Proposal</h2>
    </div>
    <form method="POST" action="index.php?page=admin/proposals/update">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
        <input type="hidden" name="proposal_id" value="<?= $proposal->id ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="research_title" class="form-control" value="<?= htmlspecialchars($proposal->research_title) ?>" required>
        </div>
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" class="form-control" required>
                <?php if ($categories): while($cat = $categories->fetch()): ?>
                <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id'] == $proposal->category_id ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status_id" class="form-control" required>
                <?php if ($statuses): while($stat = $statuses->fetch()): ?>
                <option value="<?= $stat['status_id'] ?>" <?= $stat['status_id'] == $proposal->status_id ? 'selected' : '' ?>><?= htmlspecialchars($stat['current_status']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Current Document</label>
            <?php if (!empty($proposal->research_document_path)): $aname = basename($proposal->research_document_path); ?>
                <a href="<?= htmlspecialchars($proposal->research_document_path) ?>" target="_blank">View</a>
                <span> — <?= htmlspecialchars($aname) ?></span>
            <?php else: ?>
                <span>No document</span>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>Funding / Grants</label>
            <select name="funds_id" class="form-control">
                <option value="">-- None --</option>
                <?php if (!empty($funds) && $funds->rowCount()>0): while($f = $funds->fetch()): ?>
                    <option value="<?= $f['id'] ?>" <?= (isset($proposal->funds_id) && $proposal->funds_id==$f['id']) ? 'selected' : '' ?>><?= htmlspecialchars($f['source_of_funding']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Proposal Type</label>
            <select name="type_id" class="form-control">
                <option value="">-- None --</option>
                <?php if (!empty($types) && $types->rowCount()>0): while($t = $types->fetch()): ?>
                    <option value="<?= $t['id'] ?>" <?= (isset($proposal->type_id) && $proposal->type_id==$t['id']) ? 'selected' : '' ?>><?= htmlspecialchars($t['review_type']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Update</button>
            <a href="index.php?page=admin/proposals" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php include 'views/layout/footer.php'; ?>