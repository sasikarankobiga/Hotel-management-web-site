<?php
include '../includes/db.php';
include '../includes/auth_check.php';
include '../includes/header.php';

$pageClass = "bg-user";
$uid = $_SESSION['user_id'];

$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();

if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];

    if (!empty($_POST['password'])) {
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET name='$name', email='$email', password='$pass' WHERE id=$uid");
    } else {
        $conn->query("UPDATE users SET name='$name', email='$email' WHERE id=$uid");
    }

    echo "<p class='success'>Profile updated successfully!</p>";
}
?>
<link rel="stylesheet" href="../assets/css/style.css">
<div class="container">
    <h2>My Profile</h2>

    <form method="POST">
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        <input type="password" name="password" placeholder="New password (leave blank to keep old)">
        <button name="update">Update Profile</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>