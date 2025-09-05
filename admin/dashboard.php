<?php require_once '../includes/admin_header.php'; ?>

<div class="content-box">
    <h1>Welcome, Admin <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
    <p>This is the main control panel. From here you can manage all aspects of the Sagedian eFootball league.</p>
    <p>Use the navigation bar above to manage users, teams, and other system settings.</p>
</div>

<?php require_once '../includes/admin_footer.php'; ?>