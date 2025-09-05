<?php
require_once '../includes/manager_header.php';

if (!$team_info) {
    echo "<div class'content-box'><p style='color:red;'>You must be assigned to a team to view transfer history.</p></div>";
    require_once '../includes/manager_footer.php';
    exit();
}
$team_id = $team_info['team_id'];

// Fetch all transfers involving this team (incoming and outgoing)
// -- UPDATED SQL: Added t.transfer_fee
$sql = "SELECT 
            t.status, p.name as player_name, t.type, t.transfer_fee,
            from_t.name as from_team_name,
            to_t.name as to_team_name
        FROM Transfers t
        JOIN Players p ON t.player_id = p.player_id
        LEFT JOIN Teams from_t ON t.from_team_id = from_t.team_id
        JOIN Teams to_t ON t.to_team_id = to_t.team_id
        WHERE t.from_team_id = ? OR t.to_team_id = ?
        ORDER BY t.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $team_id, $team_id);
$stmt->execute();
$history = $stmt->get_result();
$stmt->close();
?>

<div class="content-box">
    <h2>Transfer History</h2>
    <p>A log of all your transfer activities.</p>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Player</th>
                <th>From</th>
                <th>To</th>
                <th>Type</th>
                <th>Team-to-Team Fee</th> <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($history->num_rows > 0): ?>
                <?php while ($row = $history->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['player_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['from_team_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['to_team_name']); ?></td>
                        <td><?php echo ucfirst(htmlspecialchars($row['type'])); ?></td>
                        <td><?php echo number_format($row['transfer_fee'], 2); ?> BDT</td> <td><?php echo ucwords(str_replace('_', ' ', htmlspecialchars($row['status']))); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">You have no transfer history.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/manager_footer.php'; ?>