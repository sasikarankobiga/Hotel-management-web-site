<?php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Basic validation
    if ($name === '' || $email === '' || $pass === '') {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($pass) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {

        // Hash password
        $hashedPassword = password_hash($pass, PASSWORD_DEFAULT);

        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        if (!$check) {
            die("Prepare failed: " . $conn->error);
        }

        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Email already registered!";
            $check->close();
        } else {
            $check->close();

            $role = 'user'; // default role
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }

            $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Registration successful! You can login now.";
                $stmt->close();
                header("Location: login.php");
                exit;
            } else {
                $error = "Registration failed. Try again.";
                $stmt->close();
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="../assets/css/style.css">

<div class="auth-page register-page">
    <form method="POST" class="auth-card" autocomplete="off">
        <h2>Register</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <p class="success"><?= htmlspecialchars($_SESSION['success']) ?></p>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <input type="text" name="name" placeholder="Full Name" required
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

        <input type="email" name="email" placeholder="Email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <input type="password" name="password" placeholder="Password" required autocomplete="new-password">

        <button type="submit" name="register">Register</button>

        <p>Already have an account? <a href="login.php">Login here</a></p>
    </form>
</div>

<?php include '../includes/footer.php'; ?>