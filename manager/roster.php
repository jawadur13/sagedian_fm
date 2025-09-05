<?php
require_once '../includes/manager_header.php';

$roster_players = [];
if ($team_info) {
    $team_id = $team_info['team_id'];
    
    // Updated SQL query to get the season number
    $sql = "SELECT p.name, p.nationality, p.position, p.status, c.contracted_until_season
            FROM Players p
            JOIN Contracts c ON p.player_id = c.player_id
            WHERE p.current_team_id = ? 
              AND c.team_id = ? 
              AND c.status = 'active'
            ORDER BY p.name";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $team_id, $team_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $roster_players[] = $row;
    }
    $stmt->close();
}
?>

<div class="content-box">
    <h2>Team Roster</h2>
    <?php if ($team_info): ?>
        <table border="1" cellpadding="5" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>Player Name</th>
                    <th>Nationality</th>
                    <th>Position</th>
                    <th>Status</th>
                    <th>Contracted Until</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($roster_players)): ?>
                    <?php foreach ($roster_players as $player): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($player['name']); ?></td>
                            <td><?php echo htmlspecialchars($player['nationality']); ?></td>
                            <td><?php echo htmlspecialchars($player['position']); ?></td>
                            <td><?php echo htmlspecialchars($player['status']); ?></td>
                            <td>End of Season <?php echo htmlspecialchars($player['contracted_until_season']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">Your roster is empty. You can submit new players for approval via the "Create Player" page.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color:red; font-weight:bold;">You are not assigned to a team, so you cannot view a roster.</p>
    <?php endif; ?>
</div>

<?php require_once '../includes/manager_footer.php'; ?>