<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: ../login.php");
    exit();
}
require_once '../config/db.php';

$manager_id = $_SESSION['user_id'];
$team_info = null;

$stmt = $conn->prepare("SELECT team_id, name FROM Teams WHERE manager_id = ?");
$stmt->bind_param("i", $manager_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $team_info = $result->fetch_assoc();
}
$stmt->close();

$incoming_offer_count = 0;
if ($team_info) {
    $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM Transfers WHERE to_team_id = ? AND status = 'pending_manager_approval'");
    $count_stmt->bind_param("i", $team_info['team_id']);
    $count_stmt->execute();
    $incoming_offer_count = $count_stmt->get_result()->fetch_assoc()['count'];
    $count_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Sagedian FM</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f4f7f6; }
        .navbar { background-color: #16a085; overflow: hidden; }
        .navbar a { float: left; display: block; color: white; text-align: center; padding: 14px 20px; text-decoration: none; }
        .navbar a:hover { background-color: #1abc9c; }
        .navbar a.logout { float: right; background-color: #c0392b; }
        .container { padding: 20px; }
        .content-box { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-top: 20px;}
        h1, h2 { color: #16a085; }
        .notification-badge { background-color: #e74c3c; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.8em; margin-left: 5px; }
    </style>
</head>
<body>

<div class="navbar">
    <a href="dashboard.php">Dashboard</a>
    <a href="roster.php">Roster</a>
    <a href="market.php">Transfer Market</a>
    <a href="incoming_offers.php">Incoming Offers <?php if($incoming_offer_count > 0) { echo "<span class='notification-badge'>$incoming_offer_count</span>"; } ?></a>
    <a href="transfer_history.php">Transfer History</a>
    <a href="create_player.php">Create Player</a>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="container">