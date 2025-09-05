<?php
require_once '../includes/admin_header.php';

if (isset($_GET['action']) && isset($_GET['transfer_id'])) {
    $action = $_GET['action'];
    $transfer_id = $_GET['transfer_id'];

    if ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE Transfers SET status = 'rejected' WHERE transfer_id = ? AND status = 'pending_admin_approval'");
        $stmt->bind_param("i", $transfer_id);
        $stmt->execute();
        $feedback_message = "<p style='color:red;'>Transfer rejected by admin.</p>";
    } elseif ($action === 'finalize') {
        $conn->begin_transaction();
        try {
            $t_stmt = $conn->prepare("SELECT * FROM Transfers WHERE transfer_id = ?");
            $t_stmt->bind_param("i", $transfer_id);
            $t_stmt->execute();
            $transfer = $t_stmt->get_result()->fetch_assoc();

            if (!$transfer) throw new Exception("Transfer not found.");

            // --- THIS IS THE CORRECTED LOGIC ---
            $player_id = $transfer['player_id'];
            $new_team_id = $transfer['from_team_id']; // The BUYING team's ID
            // --- END OF CORRECTION ---

            $p_stmt = $conn->prepare("UPDATE Players SET current_team_id = ? WHERE player_id = ?");
            $p_stmt->bind_param("ii", $new_team_id, $player_id);
            $p_stmt->execute();
            if ($p_stmt->affected_rows === 0) throw new Exception("Failed to update the Players table.");

            $c_stmt = $conn->prepare("UPDATE Contracts SET team_id = ? WHERE player_id = ? AND status = 'active'");
            $c_stmt->bind_param("ii", $new_team_id, $player_id);
            $c_stmt->execute();
            if ($c_stmt->affected_rows === 0) throw new Exception("Failed to update the Contracts table. No active contract found.");
            
            $fee_paying_team = ($transfer['fee_paid_by'] == 'from_team') ? $transfer['from_team_id'] : $transfer['to_team_id'];
            $mgmt_fee_amount = -abs($transfer['management_fee']);
            $log1_stmt = $conn->prepare("INSERT INTO FinanceLogs (team_id, transaction_type, amount, reference_transfer_id) VALUES (?, 'admin_adjustment', ?, ?)");
            $log1_stmt->bind_param("idi", $fee_paying_team, $mgmt_fee_amount, $transfer_id);
            $log1_stmt->execute();
            
            if ($transfer['transfer_fee'] > 0) {
                $from_team_amount = -abs($transfer['transfer_fee']);
                $to_team_amount = abs($transfer['transfer_fee']);
                $log2_stmt = $conn->prepare("INSERT INTO FinanceLogs (team_id, transaction_type, amount, reference_transfer_id) VALUES (?, 'purchase', ?, ?)");
                $log2_stmt->bind_param("idi", $transfer['from_team_id'], $from_team_amount, $transfer_id);
                $log2_stmt->execute();
                $log3_stmt = $conn->prepare("INSERT INTO FinanceLogs (team_id, transaction_type, amount, reference_transfer_id) VALUES (?, 'sale', ?, ?)");
                $log3_stmt->bind_param("idi", $transfer['to_team_id'], $to_team_amount, $transfer_id);
                $log3_stmt->execute();
            }

            $final_stmt = $conn->prepare("UPDATE Transfers SET status = 'completed' WHERE transfer_id = ?");
            $final_stmt->bind_param("i", $transfer_id);
            $final_stmt->execute();
            
            $conn->commit();
            $feedback_message = "<p style='color:green;'>Transfer finalized successfully!</p>";

        } catch (Exception $e) {
            $conn->rollback();
            $feedback_message = "<p style='color:red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}

$sql = "SELECT t.*, p.name as player_name, from_t.name as from_team_name, to_t.name as to_team_name
        FROM Transfers t
        JOIN Players p ON t.player_id = p.player_id
        LEFT JOIN Teams from_t ON t.from_team_id = from_t.team_id
        JOIN Teams to_t ON t.to_team_id = to_t.team_id
        WHERE t.status = 'pending_admin_approval'";
$pending_transfers = $conn->query($sql);

?>
<div class="content-box">
    <h2>Approve Final Transfers</h2>
    <p>Review and finalize transfers that have been agreed upon by both managers.</p>
    <?php if (isset($feedback_message)) { echo $feedback_message; } ?>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Player</th>
                <th>From</th>
                <th>To</th>
                <th>Type</th>
                <th>Team Fee</th>
                <th>Mgmt Fee</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($pending_transfers->num_rows > 0): ?>
                <?php while ($transfer = $pending_transfers->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($transfer['player_name']); ?></td>
                    <td><?php echo htmlspecialchars($transfer['from_team_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($transfer['to_team_name']); ?></td>
                    <td><?php echo ucfirst(htmlspecialchars($transfer['type'])); ?></td>
                    <td><?php echo number_format($transfer['transfer_fee'], 2); ?></td>
                    <td><?php echo number_format($transfer['management_fee'], 2); ?></td>
                    <td>
                        <a href="approve_transfers.php?action=finalize&transfer_id=<?php echo $transfer['transfer_id']; ?>" style="color:green;">Finalize</a> |
                        <a href="approve_transfers.php?action=reject&transfer_id=<?php echo $transfer['transfer_id']; ?>" style="color:red;">Reject</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">No transfers are pending final approval.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>