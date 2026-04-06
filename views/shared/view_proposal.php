<?php
$page_title = 'Proposal Details';
include 'views/layout/header.php';
$proposal = $this->proposal;
$main_author = $main_author ?? null;
$co_authors = $co_authors ?? null;
$reviews_stmt = $proposal->getReviews();
$reviewRows = $reviews_stmt ? $reviews_stmt->fetchAll() : [];
?>
<div class="card">
    <a href="javascript:history.back()" class="btn"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card">
    <h2>Proposal Details</h2>
    <table>
        <tr><th>Title</th><td><?= htmlspecialchars($proposal->research_title) ?></td></tr>
        <tr><th>Category</th><td><?= htmlspecialchars($proposal->category_name) ?></td></tr>
        <tr><th>Type</th><td><?= htmlspecialchars($proposal->type_name ?? '') ?></td></tr>
        <tr><th>Funding</th><td><?= htmlspecialchars($proposal->funds_name ?? ($proposal->funds ?? '')) ?></td></tr>
        <tr><th>Status</th><td><span class="badge badge-<?= $proposal->current_status == 'Approved' ? 'success' : ($proposal->current_status == 'Rejected' ? 'danger' : 'warning') ?>"><?= $proposal->current_status ?></span></td></tr>
        <tr><th>Submitted</th><td><?= !empty($proposal->submitted_at) ? date('F d, Y', strtotime($proposal->submitted_at)) : '' ?></td></tr>
        <tr><th>Proposed Start</th><td><?= !empty($proposal->proposed_start_date) ? date('F d, Y', strtotime($proposal->proposed_start_date)) : '-' ?></td></tr>
        <tr><th>Proposed End</th><td><?= !empty($proposal->proposed_end_date) ? date('F d, Y', strtotime($proposal->proposed_end_date)) : '-' ?></td></tr>
        <tr><th>Document</th><td>
            <?php if (!empty($proposal->research_document_path)): $pname = basename($proposal->research_document_path); ?>
                <a href="<?= htmlspecialchars($proposal->research_document_path) ?>" target="_blank"><i class="fas fa-download"></i> Download</a>
                <span> — <?= htmlspecialchars($pname) ?></span>
            <?php else: ?>
                <span>No document</span>
            <?php endif; ?>
        </td></tr>
    </table>
</div>

<div class="card">
    <h3>Main Author</h3>
    <?php if ($main_author): ?>
        <p><strong><?= htmlspecialchars($main_author['first_name'] . ' ' . $main_author['last_name']) ?></strong> &ndash; <?= htmlspecialchars($main_author['email']) ?></p>
        <p style="color:#666; margin-top:4px;"><?= htmlspecialchars($main_author['position'] ?? '') ?> | <?= htmlspecialchars($main_author['department'] ?? '') ?> | <?= htmlspecialchars($main_author['course'] ?? '') ?></p>
    <?php endif; ?>
    <h3>Co-Authors</h3>
    <?php if ($co_authors && $co_authors->rowCount() > 0): ?>
        <ul>
        <?php while($ca = $co_authors->fetch()): ?>
            <li><?= htmlspecialchars($ca['first_name'] . ' ' . $ca['last_name']) ?> (<?= $ca['email'] ?>)</li>
        <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p>No co-authors.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Assigned Reviewers</h3>
    <?php if (!empty($assignments) && count($assignments) > 0):
        if (is_array($assignments)) {
            usort($assignments, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
        }
    ?>
        <table>
            <thead>
                <tr><th>Reviewer</th><th>Email</th><th>Department</th><th>Expertise</th><th>Assigned</th><th>Deadline</th><th>Assigned By</th></tr>
            </thead>
            <tbody>
            <?php foreach ($assignments as $as): ?>
                <tr>
                    <td><?= htmlspecialchars($as['reviewer_name'] ?? ($as['first_name'] . ' ' . $as['last_name'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($as['reviewer_email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($as['reviewer_department'] ?? '') ?></td>
                    <td>
                        <?php if (!empty($as['expertise'])): foreach($as['expertise'] as $ex): ?>
                            <span class="badge badge-info" style="margin-right:6px;"><?= htmlspecialchars($ex) ?></span>
                        <?php endforeach; else: ?>
                            <span style="color:#666;">No expertise listed</span>
                        <?php endif; ?>
                    </td>
                    <td><?= !empty($as['assigned_at']) ? date('F d, Y', strtotime($as['assigned_at'])) : '-' ?></td>
                    <td><?= !empty($as['deadline']) ? date('F d, Y', strtotime($as['deadline'])) : '-' ?></td>
                    <td><?= htmlspecialchars($as['admin_name'] ?? $as['assigner_name'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No reviewer has been assigned to this proposal yet.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Review Result</h3>
    <?php if (!empty($reviewRows)): ?>
        <table>
            <thead>
                <tr><th>Reviewer</th><th>Reviewed Date</th><th>Document</th><th>Result</th></tr>
            </thead>
            <tbody>
            <?php foreach($reviewRows as $rev): ?>
                <tr>
                    <td><?= htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']) ?></td>
                    <td><?= !empty($rev['reviewed_at']) ? date('F d, Y', strtotime($rev['reviewed_at'])) : '' ?></td>
                    <td>
                        <?php if (!empty($rev['review_document_path'])): $rfn = basename($rev['review_document_path']); ?>
                            <a href="<?= htmlspecialchars($rev['review_document_path']) ?>">Download</a>
                            <span> — <?= htmlspecialchars($rfn) ?></span>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= $rev['result'] == 'approved' ? 'success' : ($rev['result'] == 'rejected' ? 'danger' : 'warning') ?>"><?= ucfirst($rev['result']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No reviews yet.</p>
    <?php endif; ?>
</div>



<?php
// Show ethical consideration comments separately (not inside tables)
$ecLabels = [
    'ec3_1' => '3.1 Conflict of interest',
    'ec3_2' => '3.2 Privacy and confidentiality',
    'ec3_3' => '3.3 Informed consent process',
    'ec3_4' => '3.4 Vulnerability',
    'ec3_5' => '3.5 Recruitment',
    'ec3_6' => '3.6 Assent',
    'ec3_7' => '3.7 Risks',
    'ec3_8' => '3.8 Benefits',
    'ec3_9' => '3.9 Incentives or compensation',
    'ec3_10' => '3.10 Community considerations',
    'ec3_11' => '3.11 Collaborative study terms of reference',
    'ec3_12' => '3.12 Other issues'
];

$anyEc = false;
foreach ($reviewRows as $r) {
    foreach (array_keys($ecLabels) as $k) {
        if (!empty(trim($r[$k] ?? ''))) { $anyEc = true; break 2; }
    }
}
?>
<?php if ($anyEc): ?>
<div class="card">
    <h3>Ethical Considerations (Review comments)</h3>
    <?php foreach ($reviewRows as $r):
        $hasAny = false;
        foreach ($ecLabels as $field => $label) {
            if (!empty(trim($r[$field] ?? ''))) { $hasAny = true; break; }
        }
        if (!$hasAny) continue;
    ?>
        <div style="border:1px solid #eee; padding:10px; margin-bottom:8px; background:#fff;">
            <strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong>
            <div style="margin-top:6px;">
                <?php foreach ($ecLabels as $field => $label): if (!empty(trim($r[$field] ?? ''))): ?>
                    <div style="margin-bottom:8px;">
                        <label style="display:block; font-weight:600; margin-bottom:4px;"><?= htmlspecialchars($label) ?></label>
                        <textarea class="form-control" rows="3" readonly style="width:100%; resize:vertical;"><?= htmlspecialchars($r[$field]) ?></textarea>
                    </div>
                <?php endif; endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php
// Reviewer general comments (shown outside the table in readonly textareas)
$anyComments = false;
foreach ($reviewRows as $r) {
    if (!empty(trim($r['comments'] ?? ''))) { $anyComments = true; break; }
}
?>
<?php if ($anyComments): ?>
<div class="card">
    <h3>Reviewer Comments</h3>
    <?php foreach ($reviewRows as $r): if (!empty(trim($r['comments'] ?? ''))): ?>
        <div style="border:1px solid #eee; padding:10px; margin-bottom:8px; background:#fff;">
            <strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong>
            <div style="margin-top:6px;">
                <textarea class="form-control" rows="4" readonly style="width:100%; resize:vertical;"><?= htmlspecialchars($r['comments']) ?></textarea>
            </div>
        </div>
    <?php endif; endforeach; ?>
</div>
<?php endif; ?>

<?php include 'views/layout/footer.php'; ?>