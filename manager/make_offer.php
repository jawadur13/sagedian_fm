<?php
require_once '../includes/manager_header.php';

if (!isset($_GET['player_id']) || !is_numeric($_GET['player_id'])) {
    header("Location: market.php");
    exit();
}

$player_id = $_GET['player_id'];

$stmt = $conn->prepare("SELECT p.player_id, p.name, p.position, t.team_id as current_team_id, t.name as current_team_name 
                        FROM Players p 
                        JOIN Teams t ON p.current_team_id = t.team_id 
                        WHERE p.player_id = ?");
$stmt->bind_param("i", $player_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) {
    header("Location: market.php");
    exit();
}
$player_to_buy = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_offer'])) {
    
    // --- THIS IS THE CORRECTED LOGIC ---
    $from_team_id = $player_to_buy['current_team_id']; // The player's CURRENT team (Seller)
    $to_team_id = $team_info['team_id'];               // YOUR team (Buyer)
    // --- END OF CORRECTION ---

    $transfer_type = $_POST['transfer_type'];
    $transfer_fee = empty($_POST['transfer_fee']) ? 0 : $_POST['transfer_fee'];
    $fee_paid_by = $_POST['fee_paid_by'];
    $management_fee = ($transfer_type === 'permanent') ? 5.00 : 2.00;

    $sql = "INSERT INTO Transfers (player_id, from_team_id, to_team_id, type, transfer_fee, management_fee, fee_paid_by, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_manager_approval')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiisdds", $player_id, $from_team_id, $to_team_id, $transfer_type, $transfer_fee, $management_fee, $fee_paid_by);

    if ($stmt->execute()) {
        $success_message = "Offer submitted successfully! The other manager has been notified.";
    } else {
        $error_message = "Failed to submit offer. Please try again.";
    }
    $stmt->close();
}

?>

<div class="content-box">
    <h2>Make Transfer Offer</h2>
    <p>
        You are making an offer for player: <strong><?php echo htmlspecialchars($player_to_buy['name']); ?></strong><br>
        Current Team: <strong><?php echo htmlspecialchars($player_to_buy['current_team_name']); ?></strong>
    </p>

    <?php if (isset($success_message)): ?>
        <p style="color:green;"><?php echo $success_message; ?></p>
        <a href="market.php">Back to Transfer Market</a>
    <?php elseif (isset($error_message)): ?>
        <p style="color:red;"><?php echo $error_message; ?></p>
    <?php else: ?>
        <form action="make_offer.php?player_id=<?php echo $player_id; ?>" method="post">
            <h4>Offer Terms</h4>
            
            <label>Transfer Type:</label><br>
            <input type="radio" id="permanent" name="transfer_type" value="permanent" checked>
            <label for="permanent">Permanent (Management Fee: 5 BDT)</label><br>
            <input type="radio" id="loan" name="transfer_type" value="loan">
            <label for="loan">Loan (Management Fee: 2 BDT)</label><br><br>

            <label for="transfer_fee">Team-to-Team Fee (BDT):</label><br>
            <input type="number" id="transfer_fee" name="transfer_fee" min="0" step="1" placeholder="e.g., 10000"><br>
            <small>This is the amount your team will pay the other team directly. Can be 0.</small><br><br>

            <label>Who Pays the Management Fee?</label><br>
            <input type="radio" id="from_team" name="fee_paid_by" value="from_team" checked>
            <label for="from_team">My Team (The Buyer)</label><br>
            <input type="radio" id="to_team" name="fee_paid_by" value="to_team">
            <label for="to_team">Their Team (The Seller)</label><br><br>

            <button type="submit" name="submit_offer">Submit Offer</button>
        </form>
    <?php endif; ?>
</div>

<?php require_once '../includes/manager_footer.php'; ?>