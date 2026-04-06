<?php
$page_title = 'Edit Review';
include 'views/layout/header.php';
$review = $this->review;
?>
<div class="card card-center">
    <div class="card-header">
        <h2>Edit Review</h2>
    </div>
    <form method="POST" action="index.php?page=reviewer/update_review" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
        <input type="hidden" name="review_id" value="<?= htmlspecialchars($review->id ?? '') ?>">
        <div class="form-group">
            <label>Result</label>
            <select name="result" class="form-control" required>
                <option value="approved" <?= $review->result == 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $review->result == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="revision" <?= $review->result == 'revision' ? 'selected' : '' ?>>Revision</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Comments</label>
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

                // Map form keys to review model EC properties
                $ecValues = [
                    'conflict_of_interest' => $review->ec3_1 ?? '',
                    'privacy_confidentiality' => $review->ec3_2 ?? '',
                    'informed_consent' => $review->ec3_3 ?? '',
                    'vulnerability' => $review->ec3_4 ?? '',
                    'recruitment' => $review->ec3_5 ?? '',
                    'assent' => $review->ec3_6 ?? '',
                    'risks' => $review->ec3_7 ?? '',
                    'benefits' => $review->ec3_8 ?? '',
                    'incentives' => $review->ec3_9 ?? '',
                    'community' => $review->ec3_10 ?? '',
                    'collaborative_terms' => $review->ec3_11 ?? '',
                    'other_issues' => $review->ec3_12 ?? ''
                ];

                foreach ($considerations as $label => $key) :
                    $existing = trim((string)($ecValues[$key] ?? ''));
                    $checked = $existing !== '' ? 'checked' : '';
                    $display = $existing !== '' ? 'block' : 'none';
                    $textareaContent = htmlspecialchars($existing);
                ?>
                    <div class="ethical-item">
                        <label>
                            <input type="checkbox" name="ethical_checks[]" value="<?= $key ?>" class="ethical-checkbox" data-target="ethical_<?= $key ?>" <?= $checked ?>> <?= $label ?>
                        </label>
                        <div class="ethical-comment" id="ethical_<?= $key ?>" style="display:<?= $display ?>;margin-top:8px;">
                            <textarea name="ethical_comments[<?= $key ?>]" class="form-control" rows="3" placeholder="Comment on <?= htmlspecialchars($label) ?>"><?= $textareaContent ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <label style="margin-top:12px;">General Comments</label>
            <textarea name="comments" class="form-control" rows="5"><?= htmlspecialchars($review->comments) ?></textarea>
        </div>
        <div class="form-group">
            <label>Current Document</label>
            <?php if (!empty($review->review_document_path)): $rname = basename($review->review_document_path); ?>
                <a href="<?= htmlspecialchars($review->review_document_path) ?>" target="_blank">View</a>
                <span> — <?= htmlspecialchars($rname) ?></span>
            <?php else: ?>
                <span>No document</span>
            <?php endif; ?>
            <input type="file" name="review_document" class="form-control" accept=".pdf,.doc,.docx">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Update Review</button>
            <a href="index.php?page=reviewer/my_reviews" class="btn">Cancel</a>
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