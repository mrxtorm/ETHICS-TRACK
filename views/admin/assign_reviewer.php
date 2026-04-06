<?php
$page_title = 'Assign Reviewer';
include 'views/layout/header.php';
$proposal = $proposal ?? null;
$category_name = $category_name ?? 'Unknown';
$status_name = $status_name ?? 'Unknown';
$reviewers = $reviewers ?? null;
$existing_assignments = $existing_assignments ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>Assign Reviewer to Proposal</h2>
    </div>

    <?php if ($proposal): ?>
        <h3>Proposal Details</h3>
        <table>
            <?php if (!empty($main_author)): ?>
            <tr><th>Main Author</th><td><strong><?= htmlspecialchars($main_author['first_name'] . ' ' . $main_author['last_name']) ?></strong> &ndash; <?= htmlspecialchars($main_author['email']) ?> <br><small style="color:#666; display:block; margin-top:4px"><?= htmlspecialchars($main_author['position'] ?? '') ?> | <?= htmlspecialchars($main_author['department'] ?? '') ?></small></td></tr>
            <?php endif; ?>
            <tr><th>Title</th><td><?= htmlspecialchars($proposal->research_title) ?></td></tr>
            <tr><th>Category</th><td><?= htmlspecialchars($category_name) ?></td></tr>
            <tr><th>Funding</th><td><?= htmlspecialchars($proposal->funds_name ?? '') ?></td></tr>
            <tr><th>Type</th><td><?= htmlspecialchars($proposal->type_name ?? '') ?></td></tr>
            <tr><th>Proposed Start</th><td><?= !empty($proposal->proposed_start_date) ? date('F d, Y', strtotime($proposal->proposed_start_date)) : '-' ?></td></tr>
            <tr><th>Proposed End</th><td><?= !empty($proposal->proposed_end_date) ? date('F d, Y', strtotime($proposal->proposed_end_date)) : '-' ?></td></tr>
            <tr><th>Submitted</th><td><?= !empty($proposal->submitted_at) ? date('F d, Y', strtotime($proposal->submitted_at)) : '-' ?></td></tr>
            <tr><th>Status</th><td><?= htmlspecialchars($status_name) ?></td></tr>
            <tr><th>Document</th><td>
                <?php if (!empty($proposal->research_document_path)): $aname = basename($proposal->research_document_path); ?>
                    <a href="<?= htmlspecialchars($proposal->research_document_path) ?>" target="_blank">Download</a>
                    <span> — <?= htmlspecialchars($aname) ?></span>
                <?php else: ?>
                    <span>No document</span>
                <?php endif; ?>
            </td></tr>
        </table>

        <h3 style="margin-top:12px;">Co-Authors</h3>
        <div>
            <?php if ($co_authors && $co_authors->rowCount() > 0): ?>
                <ul style="margin:0; padding-left:18px;">
                <?php while($ca = $co_authors->fetch()): ?>
                    <li><?= htmlspecialchars($ca['first_name'] . ' ' . $ca['last_name']) ?> &ndash; <?= htmlspecialchars($ca['email']) ?></li>
                <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <span>No co-authors.</span>
            <?php endif; ?>
        </div>
        <br>

        <h3 style="margin-top:12px;">Existing Assignments</h3>
        <table>
            <thead><tr><th>Reviewer</th><th>Assigned By</th><th>Assigned Date</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($existing_assignments && $existing_assignments->rowCount() > 0): while($row = $existing_assignments->fetch()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['reviewer_name']) ?></td>
                    <td><?= htmlspecialchars($row['admin_name']) ?></td>
                    <td><?= !empty($row['assigned_at']) ? date('F d, Y', strtotime($row['assigned_at'])) : '' ?></td>
                    <td><?= !empty($row['deadline']) ? date('F d, Y', strtotime($row['deadline'])) : '' ?></td>
                    <td><?= isset($row['review_id']) ? '<span class="badge badge-success">Completed</span>' : '<span class="badge badge-warning">Pending</span>' ?></td>
                    <td>
                        <?php if (!isset($row['review_id'])): ?>
                            <a class="btn" href="index.php?page=admin/assignment_edit&id=<?= $row['id'] ?>">Edit</a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="6">No assignments yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <br>
        <h3 style="margin-top:12px;">Assign New Reviewer(s)</h3>
        <form method="POST" action="index.php?page=admin/assign_submit">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
            <input type="hidden" name="proposal_id" value="<?= $proposal->id ?>">
            <div class="form-group">
                <label>Review Type (set by admin)</label>
                <select name="type_id" class="form-control">
                    <option value="">Select Review Type</option>
                    <?php if (!empty($types) && $types->rowCount()>0): while($t = $types->fetch()): ?>
                        <option value="<?= $t['id'] ?>" <?= (isset($proposal->type_id) && $proposal->type_id==$t['id']) ? 'selected' : '' ?>><?= htmlspecialchars($t['review_type']) ?></option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Reviewer(s)</label>
                <div>
                    <button type="button" id="open-reviewers-modal" class="btn">Select Reviewer</button>
                    <div id="selected-reviewers" style="display:inline-block; margin-left:12px; vertical-align:middle;"></div>
                </div>
                

                <!-- Modal -->
                <div id="reviewers-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000;">
                    <div style="background:#fff; max-width:800px; margin:5% auto; padding:16px; border-radius:6px; position:relative;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <h3 style="margin:0;">Select Reviewers</h3>
                            <button type="button" id="close-reviewers-modal" class="btn">Close</button>
                        </div>
                        <div style="margin-bottom:8px; display:flex; gap:8px;">
                            <input type="search" id="reviewer-search" class="form-control" placeholder="Search reviewers by name, email, or expertise" style="flex:1;" />
                        </div>
                        <div id="reviewer-list" style="max-height:360px; overflow:auto; border:1px solid #eee; padding:8px;">
                            <?php if ($reviewers): while($rev = $reviewers->fetch()): ?>
                                <div class="reviewer-row" style="display:flex; align-items:flex-start; gap:8px; padding:8px 6px; border-bottom:1px solid #f9f9f9;">
                                    <div style="flex:0 0 28px;">
                                        <input type="checkbox" name="reviewer_ids[]" value="<?= $rev['id'] ?>" class="reviewer-checkbox" id="rev-<?= $rev['id'] ?>">
                                    </div>
                                    <div style="flex:1;">
                                        <label for="rev-<?= $rev['id'] ?>" style="font-weight:600; cursor:pointer; display:block;"><?= htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']) ?></label>
                                            <div style="color:#666; font-size:0.9em; margin-top:4px;"><?= htmlspecialchars($rev['email']) ?></div>
                                    </div>
                                        <div style="flex:0 0 220px; text-align:right; color:#333;">
                                            <div style="font-weight:600;">Expertise</div>
                                            <div class="expertise-text" style="color:#666; font-size:0.9em; margin-top:6px;"><?= htmlspecialchars($rev['expertise'] ?? '-') ?></div>
                                        </div>
                                </div>
                            <?php endwhile; else: ?>
                                <div>No reviewers found.</div>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top:12px; text-align:right;">
                            <button type="button" id="reviewers-done" class="btn btn-primary">Done</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Deadline</label>
                <input type="date" name="deadline" class="form-control" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Assign</button>
                <a href="index.php?page=admin/pending" class="btn">Cancel</a>
            </div>
        </form>
    <?php else: ?>
        <div class="alert alert-danger">Proposal not found.</div>
        <a href="index.php?page=admin/pending" class="btn">← Back to Pending Proposals</a>
    <?php endif; ?>
</div>
<?php include 'views/layout/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var list = document.getElementById('reviewer-list');
    var selectedContainer = document.getElementById('selected-reviewers');
    var openBtn = document.getElementById('open-reviewers-modal');
    var modal = document.getElementById('reviewers-modal');
    var closeBtn = document.getElementById('close-reviewers-modal');
    var doneBtn = document.getElementById('reviewers-done');
    var search = document.getElementById('reviewer-search');
        if(!list || !openBtn || !modal || !closeBtn || !doneBtn) return;
    function update(){
        var checked = Array.from(list.querySelectorAll('input.reviewer-checkbox:checked'));
            var exps = [];
        checked.forEach(function(cb){
            var parent = cb.closest('div');
            var expElem = cb.parentElement.nextElementSibling.querySelector('div');
            if (expElem) {
                var text = expElem.textContent || '';
                // extract expertise after '—' if present
                var idx = text.indexOf('—');
                if (idx !== -1) {
                    var exp = text.slice(idx + 1).trim();
                    if (exp) exps.push(exp.replace(/^\s*|\s*$/g, ''));
                }
            }
        });
        exps = Array.from(new Set(exps)).filter(Boolean);
            // render selected reviewer chips
            if (selectedContainer) {
                selectedContainer.innerHTML = '';
                checked.forEach(function(cb){
                    var row = cb.closest('.reviewer-row');
                    var nameEl = row ? row.querySelector('label') : null;
                    var name = nameEl ? nameEl.textContent.trim() : ('Reviewer ' + cb.value);
                    var chip = document.createElement('span');
                    chip.className = 'rev-chip';
                    chip.setAttribute('data-id', cb.value);
                    chip.style.cssText = 'display:inline-block; padding:6px 8px; margin-right:6px; border-radius:16px; background:#f1f1f1; color:#333; font-size:0.9em; cursor:default;';
                    chip.textContent = name + ' ';
                    var rem = document.createElement('a');
                    rem.href = '#';
                    rem.textContent = '×';
                    rem.style.cssText = 'margin-left:6px; color:#888; text-decoration:none; font-weight:600;';
                    rem.addEventListener('click', function(ev){ ev.preventDefault(); // uncheck corresponding checkbox
                        cb.checked = false; cb.dispatchEvent(new Event('change')); update();
                    });
                    chip.appendChild(rem);
                    selectedContainer.appendChild(chip);
                });
                if (checked.length === 0) selectedContainer.innerHTML = '';
            }

        // render selected reviewer chips
        if (selectedContainer) {
            selectedContainer.innerHTML = '';
            checked.forEach(function(cb){
                var row = cb.closest('.reviewer-row');
                var nameEl = row ? row.querySelector('label') : null;
                var name = nameEl ? nameEl.textContent.trim() : ('Reviewer ' + cb.value);
                var chip = document.createElement('span');
                chip.className = 'rev-chip';
                chip.setAttribute('data-id', cb.value);
                chip.style.cssText = 'display:inline-block; padding:6px 8px; margin-right:6px; border-radius:16px; background:#f1f1f1; color:#333; font-size:0.9em; cursor:default;';
                chip.textContent = name + ' ';
                var rem = document.createElement('a');
                rem.href = '#';
                rem.textContent = '×';
                rem.style.cssText = 'margin-left:6px; color:#888; text-decoration:none; font-weight:600;';
                rem.addEventListener('click', function(ev){ ev.preventDefault(); // uncheck corresponding checkbox
                    cb.checked = false; cb.dispatchEvent(new Event('change')); update();
                });
                chip.appendChild(rem);
                selectedContainer.appendChild(chip);
            });
            if (checked.length === 0) selectedContainer.innerHTML = '';
        }
    }
    list.addEventListener('change', function(e){
        if (e.target && e.target.classList.contains('reviewer-checkbox')) update();
    });
    // open/close modal
    openBtn.addEventListener('click', function(){ modal.style.display = 'block'; if (search) search.focus(); });
    closeBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
    doneBtn.addEventListener('click', function(){ modal.style.display = 'none'; update(); });
    // click outside modal to close
    modal.addEventListener('click', function(e){ if (e.target === modal) modal.style.display = 'none'; });
    // search
    if (search && list) {
        search.addEventListener('input', function(e){
            var q = e.target.value.trim().toLowerCase();
            var rows = list.querySelectorAll('.reviewer-row');
            rows.forEach(function(row){
                var text = row.textContent.toLowerCase();
                row.style.display = (q === '' || text.indexOf(q) !== -1) ? 'flex' : 'none';
            });
        });
    }
    update();
});
</script>