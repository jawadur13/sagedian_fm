<?php
require_once '../includes/admin_header.php';

// Handle form submission for adding a new user
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Basic validation
    if (!empty($username) && !empty($password) && !empty($role)) {
        // Hash the password for security
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Prepare and bind
        $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $password_hash, $role);

        if ($stmt->execute()) {
            $success_message = "User created successfully!";
        } else {
            $error_message = "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "All fields are required.";
    }
}

// Fetch all users to display in a list
$users_result = $conn->query("SELECT user_id, username, role FROM Users ORDER BY username");
?>

<div class="content-box">
    <h2>Add New User</h2>
    
    <?php if(isset($success_message)) { echo "<p style='color:green;'>".$success_message."</p>"; } ?>
    <?php if(isset($error_message)) { echo "<p style='color:red;'>".$error_message."</p>"; } ?>

    <form action="manage_users.php" method="post">
        <label for="username">Username:</label><br>
        <input type="text" id="username" name="username" required><br><br>
        
        <label for="password">Password:</label><br>
        <input type="password" id="password" name="password" required><br><br>
        
        <label for="role">Role:</label><br>
        <select id="role" name="role" required>
            <option value="manager">Manager</option>
            <option value="admin">Admin</option>
        </select><br><br>
        
        <button type="submit" name="add_user">Add User</button>
    </form>
</div>

<div class="content-box">
    <h2>Existing Users</h2>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($users_result->num_rows > 0) {
                while ($user = $users_result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $user['user_id'] . "</td>";
                    echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['role']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='3'>No users found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin_footer.php'; ?>