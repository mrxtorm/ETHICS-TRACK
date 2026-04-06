<?php
$page_title = 'Reviewer Dashboard';
include 'views/layout/header.php';
?>
<div class="card">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']); ?></h2>
    <p>Use the sidebar to view your assignments and reviews.</p>
</div>
<?php include 'views/layout/footer.php'; ?>