<?php
include 'includes/db.php'; // Adjust path if needed

$email = 'admin@gmail.com';
$password = 'admin123';
$name = 'Admin';
$role = 'admin';

// Delete existing admin with this email if exists
$conn->query("DELETE FROM users WHERE email='$email'");

// Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new admin
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

if($stmt->execute()){
    echo "✅ Admin reset successfully!<br>";
    echo "Email: $email <br>Password: $password";
} else {
    echo "❌ Error: " . $stmt->error;
}
?>