<?php
$page_title = 'Submit Review';
include 'views/layout/header.php';
$assignment = $this->assignment;
$proposal = $this->proposal;
?>
<div class="card">
    <div class="card-header">
        <h2>Submit Review</h2>
    </div>
    <h3>Proposal: <?= htmlspecialchars($proposal->research_title) ?></h3>
    <table>
        <tr><th>Category</th><td><?= htmlspecialchars($proposal->category_name) ?></td></tr>
        <tr><th>Submitted</th><td><?= !empty($proposal->submitted_at) ? date('F d, Y', strtotime($proposal->submitted_at)) : '' ?></td></tr>
        <tr><th>Deadline</th><td><?= !empty($assignment->deadline) ? date('F d, Y', strtotime($assignment->deadline)) : '' ?></td></tr>
        <tr><th>Document</th><td>
            <?php if (!empty($proposal->research_document_path)): $rname = basename($proposal->research_document_path); ?>
                <a href="<?= htmlspecialchars($proposal->research_document_path) ?>" target="_blank">Download</a>
                <span> — <?= htmlspecialchars($rname) ?></span>
            <?php else: ?>
                <span>No document</span>
            <?php endif; ?>
        </td></tr>
    </table>
    <form method="POST" action="index.php?page=reviewer/review_submit" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
        <input type="hidden" name="assignment_id" value="<?= $assignment->id ?>">
        <div class="form-group">
            <label>Result *</label><br>
            <label><input type="radio" name="result" value="approved" required> Reviewed/Approved</label>
            <label><input type="radio" name="result" value="rejected" required> Rejected</label>
            <label><input type="radio" name="result" value="revision" required> Revision</label>
        </div>
        
        <div class="form-group">
            <label>Ethical Considerations</label>
            <div class="ethical-considerations">
                <?php
                $considerations = [
                    '3.1 Conflict of interest' => 'conflict_of_interest',
                    '3.2 Privacy and confidentiality' => 'privacy_confidentiality',
                    '3.3 Informed consent process' => 'informed_consent',
                    '3.4 Vulnerability' => 'vulnerability',
                    '3.5 Recruitment' => 'recruitment',
                    '3.6 Assent' => 'assent',
                    '3.7 Risks' => 'risks',
                    '3.8 Benefits' => 'benefits',
                    '3.9 Incentives or compensation' => 'incentives',
                    '3.10 Community considerations' => 'community',
                    '3.11 Collaborative study terms of reference' => 'collaborative_terms',
                    '3.12 Other issues' => 'other_issues'
                ];
                foreach ($considerations as $label => $key) : ?>
                    <div class="ethical-item">
                        <label>
                            <input type="checkbox" name="ethical_checks[]" value="<?= $key ?>" class="ethical-checkbox" data-target="ethical_<?= $key ?>"> <?= $label ?>
                        </label>
                        <div class="ethical-comment" id="ethical_<?= $key ?>" style="display:none;margin-top:8px;">
                            <textarea name="ethical_comments[<?= $key ?>]" class="form-control" rows="3" placeholder="Comment on <?= htmlspecialchars($label) ?>"></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <label style="margin-top:12px;">General Comments</label>
            <textarea name="comments" class="form-control" rows="5" placeholder="Enter your review comments"></textarea>
        </div>
        <div class="form-group">
            <label>Review Document (optional)</label>
            <input type="file" name="review_document" class="form-control" accept=".pdf,.doc,.docx">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Submit Review</button>
            <a href="index.php?page=reviewer/assignments" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php include 'views/layout/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ethical-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            var target = document.getElementById(cb.getAttribute('data-target'));
            if (!target) return;
            target.style.display = cb.checked ? 'block' : 'none';
        });
    });
});
</script>