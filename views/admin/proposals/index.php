<?php
$page_title = 'All Proposals';
include 'views/layout/header.php';
$proposals = $proposals ?? null;
$statuses = $statuses ?? null;
$status_filter = $_GET['status'] ?? null;
$position_filter = $_GET['position'] ?? null;
$department_filter = $_GET['department'] ?? null;
$course_filter = $_GET['course'] ?? null;
$positions = $positions ?? [];
$departments = $departments ?? [];
$courses = $courses ?? [];
 $categories = $categories ?? [];
 $filters = $filters ?? [];
 // build export URL preserving current filters (used in header)
 $export_q = [];
 if (!empty($filters['status'])) $export_q['status'] = $filters['status'];
 if (!empty($filters['category'])) $export_q['category'] = $filters['category'];
 if (!empty($filters['position'])) $export_q['position'] = $filters['position'];
 if (!empty($filters['department'])) $export_q['department'] = $filters['department'];
 if (!empty($filters['course'])) $export_q['course'] = $filters['course'];
if (!empty($filters['reviewer'])) $export_q['reviewer'] = $filters['reviewer'];
 if (!empty($filters['q'])) $export_q['q'] = $filters['q'];
 $export_url = 'index.php?page=admin/proposals/export' . (empty($export_q) ? '' : '&' . http_build_query($export_q));
?>
<div class="card">
    <div class="card-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
        <h2 style="margin:0;">All Research Proposals</h2>
        <div class="header-actions">
            <a href="<?= htmlspecialchars($export_url) ?>" class="btn btn-primary ripple" style="display:flex; align-items:center; gap:8px;"><i class="fas fa-file-pdf"></i> Export</a>
        </div>
    </div>
    <?php $filters = $filters ?? []; ?>
    <div class="table-controls">
        <div class="controls-left">
            <div class="card-filters" style="padding:12px;">
                <form method="GET" action="index.php" style="display:flex; gap:8px; flex-wrap:nowrap; align-items:center; overflow-x:auto;">
            <input type="hidden" name="page" value="admin/proposals">
                <div class="form-group" style="margin:0;">
                <select name="status" aria-label="Status" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <?php if (!empty($statuses)): foreach ($statuses as $status): $sel = (isset($filters['status']) && $filters['status']==$status['status_id']) ? 'selected' : ''; ?>
                        <option value="<?= $status['status_id'] ?>" <?= $sel ?>><?= htmlspecialchars($status['current_status']) ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <select name="category" aria-label="Category" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php if (!empty($categories)): foreach ($categories as $cat): $csel = (isset($filters['category']) && $filters['category']==$cat['category_id']) ? 'selected' : ''; ?>
                        <option value="<?= $cat['category_id'] ?>" <?= $csel ?>><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <select name="position" aria-label="Position" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Positions</option>
                    <option value="Student" <?= (isset($filters['position']) && $filters['position']==='Student') ? 'selected' : '' ?>>Student</option>
                    <option value="Faculty" <?= (isset($filters['position']) && $filters['position']==='Faculty') ? 'selected' : '' ?>>Faculty</option>
                    <option value="Non-teaching" <?= (isset($filters['position']) && $filters['position']==='Non-teaching') ? 'selected' : '' ?>>Non-teaching</option>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <select name="department" aria-label="Department" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    <option value="School of Advanced Studies (SAS)" <?= (isset($filters['department']) && $filters['department']==='School of Advanced Studies (SAS)') ? 'selected' : '' ?>>School of Advanced Studies (SAS)</option>
                    <option value="College of Fisheries and Marine Sciences (CFMS)" <?= (isset($filters['department']) && $filters['department']==='College of Fisheries and Marine Sciences (CFMS)') ? 'selected' : '' ?>>College of Fisheries and Marine Sciences (CFMS)</option>
                    <option value="College of Teacher Education (CTE)" <?= (isset($filters['department']) && $filters['department']==='College of Teacher Education (CTE)') ? 'selected' : '' ?>>College of Teacher Education (CTE)</option>
                    <option value="College of Business and Management (CBM)" <?= (isset($filters['department']) && $filters['department']==='College of Business and Management (CBM)') ? 'selected' : '' ?>>College of Business and Management (CBM)</option>
                    <option value="College of Sciences (COS)" <?= (isset($filters['department']) && $filters['department']==='College of Sciences (COS)') ? 'selected' : '' ?>>College of Sciences (COS)</option>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <select name="course" aria-label="Course" class="form-control form-control-sm" style="width:160px;" data-selected="<?= isset($filters['course']) ? htmlspecialchars($filters['course']) : '' ?>" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                </select>
            </div>

            <input type="hidden" name="q" id="hidden-admin-q" value="<?= isset($filters['q']) ? htmlspecialchars($filters['q']) : '' ?>">

            <div class="form-group" style="margin:0;">
                <select name="reviewer" aria-label="Reviewer" class="form-control form-control-sm" style="width:200px;" onchange="this.form.submit()">
                    <option value="">All Reviewers</option>
                    <?php if (!empty($reviewers)): foreach ($reviewers as $rv): $rsel = (isset($filters['reviewer']) && $filters['reviewer']==$rv['id']) ? 'selected' : ''; ?>
                        <option value="<?= intval($rv['id']) ?>" <?= $rsel ?>><?= htmlspecialchars(trim($rv['first_name'] . ' ' . $rv['last_name'])) ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
                    <div style="margin-left:auto; display:flex; gap:10px; align-items:center;">
                        <a href="index.php?page=admin/proposals" class="btn btn-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="controls-right">
            <div class="table-toolbar" style="display:flex; align-items:center; justify-content:flex-end; gap:8px;">
                <input type="search" id="admin-proposals-search" class="form-control form-control-sm" placeholder="Search proposals..." aria-label="Search proposals" style="width:220px;" value="<?= isset($filters['q']) ? htmlspecialchars($filters['q']) : '' ?>">
            </div>
        </div>
    </div>
    <div class="table-responsive resizable-table" id="admin-proposals-wrapper">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Position</th>
                <th>Department</th>
                <th>Course</th>
                <th>Submitted</th>
                <th>Reviewer</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($proposal_list)):
                $rows = $proposal_list;
                usort($rows, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
                foreach($rows as $row):
                $status_class = '';
                if ($row['current_status'] == 'Approved') $status_class = 'badge-success';
                elseif ($row['current_status'] == 'Rejected') $status_class = 'badge-danger';
                else $status_class = 'badge-warning';
            ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td>
                    <?php
                    $author = trim((($row['author_first_name'] ?? '') . ' ' . ($row['author_last_name'] ?? '')));
                    echo htmlspecialchars($author ?: 'Unknown');
                    ?>
                </td>
                <td><?= htmlspecialchars($row['position'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['department'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['course'] ?? '') ?></td>
                <td><?= !empty($row['submitted_at']) ? date('F d, Y', strtotime($row['submitted_at'])) : '' ?></td>
                <td>
                    <?php
                    $names = $reviewersByProposal[$row['id']] ?? [];
                    $names = array_values(array_unique($names));
                    if (empty($names)) {
                        echo '<span class="text-muted">-- Unassigned --</span>';
                    } elseif (count($names) === 1) {
                        echo htmlspecialchars($names[0]);
                    } else {
                        echo '<ul style="margin:0; padding-left:16px;">';
                        foreach ($names as $n) {
                            echo '<li>' . htmlspecialchars($n) . '</li>';
                        }
                        echo '</ul>';
                    }
                    ?>
                </td>
                <td><span class="badge <?= $status_class ?>"><?= $row['current_status'] ?></span></td>
                <td>
                    <div class="actions-dropdown">
                        <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                        <div class="actions-menu" role="menu" aria-hidden="true">
                            <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['id'] ?>">View</a>
                            <?php if ($row['current_status'] !== 'Approved'): ?>
                                <a role="menuitem" class="danger" href="index.php?page=admin/proposals/delete&id=<?= $row['id'] ?>" onclick="return confirm('Delete this proposal?')">Delete</a>
                            <?php else: ?>
                                <button class="disabled" disabled title="Approved proposals cannot be deleted">Locked</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="11">No proposals found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<script src="assets/js/courses.js"></script>
<script>
// Sync right-side search input with the hidden form input and submit on Enter
(function(){
    var visible = document.getElementById('admin-proposals-search');
    var hidden = document.getElementById('hidden-admin-q');
    var form = document.querySelector('form[action="index.php"][method="GET"]');
    if(!visible) return;
    // keep visible in sync with hidden value
    visible.addEventListener('input', function(){ hidden && (hidden.value = visible.value); });
    // submit form when Enter is pressed
    visible.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); if(hidden) hidden.value = visible.value; if(form) form.submit(); } });
})();
</script>
<?php include 'views/layout/footer.php'; ?>