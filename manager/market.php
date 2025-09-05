<?php
require_once '../includes/manager_header.php';

// Fetch all players NOT on the current manager's team
$market_players = [];
if ($team_info) {
    $team_id = $team_info['team_id'];
    $sql = "SELECT p.player_id, p.name, p.position, p.nationality, t.name as team_name
            FROM Players p
            JOIN Teams t ON p.current_team_id = t.team_id
            WHERE p.current_team_id != ? AND p.status = 'Active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $team_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $market_players[] = $row;
    }
    $stmt->close();
}
?>
<div class="content-box">
    <h2>Transfer Market</h2>
    <p>Browse players from other teams. Click 'Make Offer' to start a transfer negotiation.</p>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Player Name</th>
                <th>Position</th>
                <th>Nationality</th>
                <th>Current Team</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($market_players)): ?>
                <?php foreach ($market_players as $player): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($player['name']); ?></td>
                        <td><?php echo htmlspecialchars($player['position']); ?></td>
                        <td><?php echo htmlspecialchars($player['nationality']); ?></td>
                        <td><?php echo htmlspecialchars($player['team_name']); ?></td>
                        <td><a href="make_offer.php?player_id=<?php echo $player['player_id']; ?>">Make Offer</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No other active players in the league.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/manager_footer.php'; ?>