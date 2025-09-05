<?php
require_once '../includes/admin_header.php';

// Handle form submission for adding a new team
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_team'])) {
    $name = $_POST['name'];
    $budget = $_POST['budget'];
    $manager_id = $_POST['manager_id'];

    // Basic validation
    if (!empty($name) && !empty($budget) && !empty($manager_id)) {
        // Prepare and bind
        $stmt = $conn->prepare("INSERT INTO Teams (name, budget, manager_id) VALUES (?, ?, ?)");
        $stmt->bind_param("sdi", $name, $budget, $manager_id);

        if ($stmt->execute()) {
            $success_message = "Team created successfully and assigned to manager!";
        } else {
            // Check for duplicate entry for manager_id
            if ($conn->errno == 1062) {
                 $error_message = "Error: This manager is already assigned to another team.";
            } else {
                 $error_message = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    } else {
        $error_message = "All fields are required.";
    }
}

// Fetch unassigned managers for the dropdown
$unassigned_managers_sql = "SELECT user_id, username FROM Users WHERE role = 'manager' AND user_id NOT IN (SELECT manager_id FROM Teams)";
$unassigned_managers_result = $conn->query($unassigned_managers_sql);

// Fetch all teams with their manager's name
$teams_sql = "SELECT t.team_id, t.name, t.budget, u.username as manager_name 
              FROM Teams t 
              JOIN Users u ON t.manager_id = u.user_id 
              ORDER BY t.name";
$teams_result = $conn->query($teams_sql);
?>

<div class="content-box">
    <h2>Add New Team</h2>

    <?php if(isset($success_message)) { echo "<p style='color:green;'>".$success_message."</p>"; } ?>
    <?php if(isset($error_message)) { echo "<p style='color:red;'>".$error_message."</p>"; } ?>

    <form action="manage_teams.php" method="post">
        <label for="name">Team Name:</label><br>
        <input type="text" id="name" name="name" required><br><br>
        
        <label for="budget">Initial Budget:</label><br>
        <input type="number" id="budget" name="budget" step="1000" value="50000000" required><br><br>
        
        <label for="manager_id">Assign Manager:</label><br>
        <select id="manager_id" name="manager_id" required>
            <option value="">-- Select a Manager --</option>
            <?php
            if ($unassigned_managers_result->num_rows > 0) {
                while ($manager = $unassigned_managers_result->fetch_assoc()) {
                    echo "<option value='" . $manager['user_id'] . "'>" . htmlspecialchars($manager['username']) . "</option>";
                }
            }
            ?>
        </select><br><br>
        
        <button type="submit" name="add_team">Add Team</button>
    </form>
</div>

<div class="content-box">
    <h2>Existing Teams</h2>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Team ID</th>
                <th>Team Name</th>
                <th>Budget</th>
                <th>Manager</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($teams_result->num_rows > 0) {
                while ($team = $teams_result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $team['team_id'] . "</td>";
                    echo "<td>" . htmlspecialchars($team['name']) . "</td>";
                    echo "<td>$" . number_format($team['budget'], 2) . "</td>";
                    echo "<td>" . htmlspecialchars($team['manager_name']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No teams found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>