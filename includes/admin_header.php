<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/db.php';

$pending_player_count_result = $conn->query("SELECT COUNT(*) as count FROM Players WHERE status = 'Pending Approval'");
$pending_player_count = $pending_player_count_result->fetch_assoc()['count'];

$pending_transfer_count_result = $conn->query("SELECT COUNT(*) as count FROM Transfers WHERE status = 'pending_admin_approval'");
$pending_transfer_count = $pending_transfer_count_result->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sagedian FM</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f4f7f6; }
        .navbar { background-color: #2c3e50; overflow: hidden; }
        .navbar a { float: left; display: block; color: white; text-align: center; padding: 14px 20px; text-decoration: none; }
        .navbar a:hover { background-color: #34495e; }
        .navbar a.logout { float: right; background-color: #c0392b; }
        .container { padding: 20px; }
        .content-box { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-top: 20px;}
        h1, h2 { color: #2c3e50; }
        .notification-badge { background-color: #e74c3c; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.8em; margin-left: 5px; }
    </style>
</head>
<body>

<div class="navbar">
    <a href="dashboard.php">Dashboard</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="manage_teams.php">Manage Teams</a>
    <a href="manage_players.php">Manage Players</a>
    <a href="approve_players.php">Approve Players <?php if($pending_player_count > 0) { echo "<span class='notification-badge'>$pending_player_count</span>"; } ?></a>
    <a href="approve_transfers.php">Approve Transfers <?php if($pending_transfer_count > 0) { echo "<span class='notification-badge'>$pending_transfer_count</span>"; } ?></a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="container">