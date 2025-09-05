<?php
require_once '../includes/admin_header.php';

// --- APPROVAL AND REJECTION LOGIC (No changes needed here) ---
if (isset($_GET['action']) && $_GET['action'] == 'reject' && isset($_GET['player_id'])) {
    $player_id = $_GET['player_id'];
    $stmt = $conn->prepare("DELETE FROM Players WHERE player_id = ? AND status = 'Pending Approval'");
    $stmt->bind_param("i", $player_id);
    if ($stmt->execute()) {
        $feedback_message = "<p style='color:green;'>Player submission rejected and deleted.</p>";
    } else {
        $feedback_message = "<p style='color:red;'>Error rejecting player.</p>";
    }
    $stmt->close();
}

if (isset($_GET['action']) && $_GET['action'] == 'approve' && isset($_GET['player_id'])) {
    $player_id = $_GET['player_id'];
    $conn->begin_transaction();
    try {
        $stmt1 = $conn->prepare("UPDATE Players SET status = 'Active' WHERE player_id = ? AND status = 'Pending Approval'");
        $stmt1->bind_param("i", $player_id);
        $stmt1->execute();
        $stmt2 = $conn->prepare("UPDATE Contracts SET status = 'active' WHERE player_id = ? AND status = 'pending'");
        $stmt2->bind_param("i", $player_id);
        $stmt2->execute();
        $conn->commit();
        $feedback_message = "<p style='color:green;'>Player approved and contract activated!</p>";
    } catch (Exception $e) {
        $conn->rollback();
        $feedback_message = "<p style='color:red;'>Error approving player: " . $e->getMessage() . "</p>";
    }
}
// --- END OF LOGIC ---

// Fetch all pending players with their new contract detail
$pending_sql = "SELECT p.player_id, p.name, p.nationality, p.position, t.name as team_name, c.contracted_until_season
                FROM Players p
                JOIN Teams t ON p.current_team_id = t.team_id
                JOIN Contracts c ON p.player_id = c.player_id
                WHERE p.status = 'Pending Approval' AND c.status = 'pending'
                ORDER BY p.name";
$pending_players_result = $conn->query($pending_sql);
?>

<div class="content-box">
    <h2>Pending Player Approvals</h2>
    <?php if(isset($feedback_message)) { echo $feedback_message; } ?>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Player Name</th>
                <th>Position</th>
                <th>Nationality</th>
                <th>Submitting Team</th>
                <th>Contracted Until Season</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($pending_players_result && $pending_players_result->num_rows > 0) {
                while ($player = $pending_players_result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($player['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($player['position']) . "</td>";
                    echo "<td>" . htmlspecialchars($player['nationality']) . "</td>";
                    echo "<td>" . htmlspecialchars($player['team_name']) . "</td>";
                    echo "<td>Season " . htmlspecialchars($player['contracted_until_season']) . "</td>";
                    echo "<td>
                            <a href='approve_players.php?action=approve&player_id=" . $player['player_id'] . "' style='color:green;'>Approve</a> | 
                            <a href='approve_players.php?action=reject&player_id=" . $player['player_id'] . "' style='color:red;' onclick='return confirm(\"Are you sure you want to reject and delete this submission?\");'>Reject</a>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No players are currently pending approval.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>