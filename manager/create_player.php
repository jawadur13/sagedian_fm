<?php
require_once '../includes/manager_header.php'; // This header fetches the manager's team info ($team_info)

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_player'])) {
    // Player details
    $name = $_POST['name'];
    $nationality = $_POST['nationality'];
    $position = $_POST['position'];
    
    // Simplified contract detail
    $season = $_POST['season'];
    
    if (!$team_info) {
        $error_message = "You are not assigned to a team and cannot create players.";
    } elseif (empty($name) || empty($nationality) || empty($position) || empty($season)) {
        $error_message = "All fields are required.";
    } else {
        $conn->begin_transaction();
        try {
            // Step 1: Insert player with 'Pending Approval' status
            $stmt1 = $conn->prepare("INSERT INTO Players (name, nationality, position, status, current_team_id) VALUES (?, ?, ?, 'Pending Approval', ?)");
            $stmt1->bind_param("sssi", $name, $nationality, $position, $team_info['team_id']);
            $stmt1->execute();
            
            $new_player_id = $conn->insert_id;

            // Step 2: Insert the contract with 'pending' status and season number
            $stmt2 = $conn->prepare("INSERT INTO Contracts (player_id, team_id, contracted_until_season, status) VALUES (?, ?, ?, 'pending')");
            $stmt2->bind_param("iii", $new_player_id, $team_info['team_id'], $season);
            $stmt2->execute();

            $conn->commit();
            $success_message = "Player submitted for admin approval!";

        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error submitting player: " . $e->getMessage();
        }
    }
}
?>

<div class="content-box">
    <h2>Submit New Player for Approval</h2>
    <p>Enter the player's details and the season their contract will run until. An admin will review the submission.</p>
    
    <?php if(isset($success_message)) { echo "<p style='color:green;'>" . $success_message . "</p>"; } ?>
    <?php if(isset($error_message)) { echo "<p style='color:red;'>" . $error_message . "</p>"; } ?>

    <?php if ($team_info): ?>
    <form action="create_player.php" method="post">
        <h4>Player Information</h4>
        <label for="name">Player Name:</label><br>
        <input type="text" id="name" name="name" required><br><br>
        
        <label for="nationality">Nationality:</label><br>
        <input type="text" id="nationality" name="nationality" required><br><br>
        
        <label for="position">Position:</label><br>
        <select id="position" name="position" required>
            <option value="">-- Select Position --</option>
            <option value="Goalkeeper">Goalkeeper</option>
            <option value="Defender">Defender</option>
            <option value="Midfielder">Midfielder</option>
            <option value="Forward">Forward</option>
        </select><br><br>
        
        <h4>Proposed Contract</h4>
        <label for="season">Contracted Until Season:</label><br>
        <input type="number" id="season" name="season" min="1" step="1" required placeholder="e.g., 7"><br><br>
        
        <button type="submit" name="submit_player">Submit for Approval</button>
    </form>
    <?php else: ?>
        <p style="color:red; font-weight:bold;">You must be assigned to a team to create players.</p>
    <?php endif; ?>
</div>

<?php require_once '../includes/manager_footer.php'; ?>