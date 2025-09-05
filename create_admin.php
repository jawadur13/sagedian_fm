<?php
// create_admin.php
require 'config/db.php';

$username = 'admin';
$password = 'password123'; // Choose a strong password
$role = 'admin';

// Hash the password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Prepare and bind
$stmt = $conn->prepare("INSERT INTO Users (username, password_hash, role) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $password_hash, $role);

// Execute the statement
if ($stmt->execute()) {
    echo "Admin user created successfully! You can now log in with username 'admin' and the password you set.";
    echo "<br><b>IMPORTANT: Please delete this file (create_admin.php) now!</b>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>