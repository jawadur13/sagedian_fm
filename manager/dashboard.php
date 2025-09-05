<?php
require_once '../includes/manager_header.php';

// --- ADD THIS BLOCK TO FETCH PLAYERS ---
$roster_players = [];
if ($team_info) {
    $team_id = $team_info['team_id'];
    $sql = "SELECT p.name FROM Players p JOIN Contracts c ON p.player_id = c.player_id WHERE p.current_team_id = ? AND c.status = 'active' ORDER BY p.name";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $team_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $roster_players[] = $row;
    }
    $stmt->close();
}
// --- END OF NEW BLOCK ---

?>

<?php if ($team_info): ?>
    
    <div class="content-box">
        <h1>Dashboard: <?php echo htmlspecialchars($team_info['name']); ?></h1>
        <p>Welcome, Manager <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
    </div>

    <div class="content-box">
        <h2>Team Finances</h2>
        <p><strong>Total Budget:</strong> $<?php echo number_format($team_info['budget'], 2); ?></p>
        <p><strong>Remaining Budget:</strong> $<?php echo number_format($team_info['budget'], 2); ?> (Wages not yet deducted)</p>
    </div>

    <div class="content-box">
        <h2>Current Roster (<?php echo count($roster_players); ?> Players)</h2>
        <?php if (!empty($roster_players)): ?>
            <ul>
                <?php foreach ($roster_players as $player): ?>
                    <li><?php echo htmlspecialchars($player['name']); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>You currently have no players on your team.</p>
        <?php endif; ?>
        <a href="roster.php">View Full Roster Details</a>
    </div>

<?php else: ?>

    <div class="content-box">
        <h1>Welcome, Manager <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
        <p style="color:red; font-weight:bold;">You have not been assigned to a team yet. Please contact an admin.</p>
    </div>

<?php endif; ?>

<?php require_once '../includes/manager_footer.php'; ?>