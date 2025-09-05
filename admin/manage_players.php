<?php
require_once '../includes/admin_header.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_player'])) {
    $name = $_POST['name'];
    $nationality = $_POST['nationality'];
    $position = $_POST['position'];
    $team_id = $_POST['team_id'];
    $season = $_POST['season'];

    $conn->begin_transaction();
    try {
        $player_status = empty($team_id) ? 'Free Agent' : 'Active';
        $current_team_id = empty($team_id) ? NULL : $team_id;

        $stmt1 = $conn->prepare("INSERT INTO Players (name, nationality, position, status, current_team_id) VALUES (?, ?, ?, ?, ?)");
        $stmt1->bind_param("ssssi", $name, $nationality, $position, $player_status, $current_team_id);
        $stmt1->execute();
        
        $new_player_id = $conn->insert_id;

        if (!empty($team_id)) {
            if (empty($season)) {
                throw new Exception("Contract season is required when assigning a player to a team.");
            }
            $stmt2 = $conn->prepare("INSERT INTO Contracts (player_id, team_id, contracted_until_season, status) VALUES (?, ?, ?, 'active')");
            $stmt2->bind_param("iii", $new_player_id, $team_id, $season);
            $stmt2->execute();
        }
        
        $conn->commit();
        $success_message = "Player created successfully!";

    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Error creating player: " . $e->getMessage();
    }
}

$teams_result = $conn->query("SELECT team_id, name FROM Teams ORDER BY name");
$players_sql = "SELECT p.player_id, p.name, p.nationality, p.position, p.status, t.name as team_name
                FROM Players p
                LEFT JOIN Teams t ON p.current_team_id = t.team_id
                ORDER BY p.name";
$players_result = $conn->query($players_sql);
?>

<div class="content-box">
    <h2>Add New Player</h2>

    <?php if(isset($success_message)) { echo "<p style='color:green;'>".$success_message."</p>"; } ?>
    <?php if(isset($error_message)) { echo "<p style='color:red;'>".$error_message."</p>"; } ?>

    <form action="manage_players.php" method="post">
        <h4>Player Information</h4>
        <label for="name">Player Name:</label><br>
        <input type="text" id="name" name="name" required><br><br>
        <label for="nationality">Nationality:</label><br>
        <input type="text" id="nationality" name="nationality" required><br><br>
        <label for="position">Position:</label><br>
        <select id="position" name="position" required>
            <option value="Goalkeeper">Goalkeeper</option>
            <option value="Defender">Defender</option>
            <option value="Midfielder">Midfielder</option>
            <option value="Forward">Forward</option>
        </select><br><br>
        <h4>Team & Contract</h4>
        <label for="team_id">Assign to Team:</label><br>
        <select id="team_id" name="team_id">
            <option value="">-- Free Agent --</option>
            <?php
            while ($team = $teams_result->fetch_assoc()) {
                echo "<option value='" . $team['team_id'] . "'>" . htmlspecialchars($team['name']) . "</option>";
            }
            ?>
        </select><br><br>

        <p><i>Fill contract details only if assigning to a team:</i></p>
        <label for="season">Contracted Until Season:</label><br>
        <input type="number" id="season" name="season" min="1" step="1" placeholder="e.g., 7"><br><br>

        <button type="submit" name="add_player">Add Player</button>
    </form>
</div>

<div class="content-box">
    <h2>Existing Players</h2>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Name</th>
                <th>Nationality</th>
                <th>Position</th>
                <th>Status</th>
                <th>Current Team</th>
            </tr>
        </thead>
        <tbody>
            <?php
            while ($player = $players_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($player['name']) . "</td>";
                echo "<td>" . htmlspecialchars($player['nationality']) . "</td>";
                echo "<td>" . htmlspecialchars($player['position']) . "</td>";
                echo "<td>" . htmlspecialchars($player['status']) . "</td>";
                echo "<td>" . ($player['team_name'] ? htmlspecialchars($player['team_name']) : 'Free Agent') . "</td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>