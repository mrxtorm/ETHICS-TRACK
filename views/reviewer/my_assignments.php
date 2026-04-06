<?php
$page_title = 'My Assignments';
include 'views/layout/header.php';
$assignments = $assignments ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>My Review Assignments</h2>
    </div>
        
    <div class="table-container">
        <div class="table-controls">
            <div class="controls-left"><h3>Pending Reviews</h3></div>
            <div class="controls-right">
                <div class="table-toolbar">
                    <input id="assignments-search" class="search" placeholder="Search assignments..." aria-label="Search assignments">
                </div>
            </div>
        </div>
        <div class="table-responsive resizable-table" id="assignments-pending-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Proposal Title</th>
                    <th>Assigned</th>
                    <th>Deadline</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $has_pending = false;
                if ($assignments && $assignments->rowCount() > 0):
                    $all = $assignments->fetchAll();
                    usort($all, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
                    foreach ($all as $row):
                        if (is_null($row['review_id'])):
                            $has_pending = true;
                            $days_remaining = ceil((strtotime($row['deadline']) - time()) / 86400);
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['research_title']) ?></td>
                    <td><?= !empty($row['assigned_at']) ? date('F d, Y', strtotime($row['assigned_at'])) : '' ?></td>
                    <td><?= !empty($row['deadline']) ? date('F d, Y', strtotime($row['deadline'])) : '' ?></td>
                    <td>
                        <div class="actions-dropdown">
                            <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                            <div class="actions-menu" role="menu" aria-hidden="true">
                                <a role="menuitem" href="index.php?page=reviewer/review&id=<?= $row['id'] ?>">Submit Review</a>
                                <a role="menuitem" href="index.php?page=proposal/view&id=<?= $row['proposal_id'] ?? '' ?>">View Proposal</a>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php 
                        endif;
                    endforeach;
                endif;
                if (!$has_pending): echo '<tr><td colspan="4">No pending assignments.</td></tr>'; endif;
                ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- Completed reviews removed per UX request: only pending assignments shown -->
</div>
<?php include 'views/layout/footer.php'; ?>