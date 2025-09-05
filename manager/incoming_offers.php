<?php
require_once '../includes/manager_header.php';

// This page requires a manager to be logged in and have a team
if (!$team_info) {
    echo "<div class='content-box'><p style='color:red;'>You must be assigned to a team to manage offers.</p></div>";
    require_once '../includes/manager_footer.php';
    exit();
}

$team_id = $team_info['team_id'];

// --- HANDLE ACTIONS (ACCEPT/REJECT) ---
if (isset($_GET['action']) && isset($_GET['transfer_id'])) {
    $action = $_GET['action'];
    $transfer_id = $_GET['transfer_id'];

    if ($action === 'accept') {
        // Change status to 'pending_admin_approval'
        $stmt = $conn->prepare("UPDATE Transfers SET status = 'pending_admin_approval' WHERE transfer_id = ? AND to_team_id = ?");
        $stmt->bind_param("ii", $transfer_id, $team_id);
        if ($stmt->execute()) {
            $feedback_message = "<p style='color:green;'>Offer accepted! It has been sent to the admin for final approval.</p>";
        }
    } elseif ($action === 'reject') {
        // Change status to 'rejected'
        $stmt = $conn->prepare("UPDATE Transfers SET status = 'rejected' WHERE transfer_id = ? AND to_team_id = ?");
        $stmt->bind_param("ii", $transfer_id, $team_id);
        if ($stmt->execute()) {
            $feedback_message = "<p style='color:red;'>Offer rejected.</p>";
        }
    }
    $stmt->close();
}

// Fetch all incoming offers that are waiting for this manager's approval
$sql = "SELECT t.transfer_id, p.name as player_name, f.name as from_team_name, t.type, t.transfer_fee, t.management_fee, t.fee_paid_by
        FROM Transfers t
        JOIN Players p ON t.player_id = p.player_id
        JOIN Teams f ON t.from_team_id = f.team_id
        WHERE t.to_team_id = ? AND t.status = 'pending_manager_approval'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $team_id);
$stmt->execute();
$offers = $stmt->get_result();
$stmt->close();
?>

<div class="content-box">
    <h2>Incoming Transfer Offers</h2>
    <p>Review offers made by other teams for your players.</p>

    <?php if (isset($feedback_message)) { echo $feedback_message; } ?>

    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Player</th>
                <th>From Team</th>
                <th>Type</th>
                <th>Team-to-Team Fee</th>
                <th>Who Pays Mgmt Fee</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($offers->num_rows > 0): ?>
                <?php while ($offer = $offers->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($offer['player_name']); ?></td>
                        <td><?php echo htmlspecialchars($offer['from_team_name']); ?></td>
                        <td><?php echo ucfirst(htmlspecialchars($offer['type'])); ?></td>
                        <td><?php echo number_format($offer['transfer_fee'], 2); ?> BDT</td>
                        <td><?php echo ($offer['fee_paid_by'] == 'from_team') ? 'Buying Team' : 'Your Team'; ?></td>
                        <td>
                            <a href="incoming_offers.php?action=accept&transfer_id=<?php echo $offer['transfer_id']; ?>" style="color:green;">Accept</a> |
                            <a href="incoming_offers.php?action=reject&transfer_id=<?php echo $offer['transfer_id']; ?>" style="color:red;">Reject</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">You have no pending incoming offers.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/manager_footer.php'; ?>