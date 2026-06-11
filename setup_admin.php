<?php
/**
 * DPWH Inventory System — Admin Setup
 * Run this ONCE after importing inven.sql to set the correct admin password.
 * DELETE THIS FILE IMMEDIATELY AFTER RUNNING.
 */
require_once 'db.php';

echo "<h2>DPWH Inventory — Admin Password Setup</h2>";

$password = 'DPWH@2ND';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
if ($stmt) {
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    echo "<p style='color:green;font-weight:bold'>✅ Admin password set successfully.</p>";
    echo "<p>Username: <strong>admin</strong><br>Password: <strong>DPWH@2ND</strong></p>";
} else {
    echo "<p style='color:red'>❌ Failed to update password: " . $conn->error . "</p>";
}

echo "<hr>";
echo "<p>You can now <a href='login.php'>login here</a>.</p>";
echo "<p style='color:red;font-weight:bold'>⚠️ DELETE THIS FILE (setup_admin.php) IMMEDIATELY FOR SECURITY!</p>";
?>
