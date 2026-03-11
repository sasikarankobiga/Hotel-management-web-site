<?php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter email and password.";
    } else {

        // ✅ Prepare statement safely
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result(); // ✅ easier than bind_result/store_result

        if ($result && $result->num_rows === 1) {

            $user = $result->fetch_assoc();

            $id      = (int)$user['id'];
            $name    = $user['name'];
            $db_pass = $user['password']; // must be hashed in DB
            $role    = $user['role'];

            // ✅ Verify hashed password
            if (password_verify($password, $db_pass)) {

                session_regenerate_id(true);

                $_SESSION['user_id']   = $id;
                $_SESSION['user_name'] = $name;
                $_SESSION['role']      = $role;

                // Redirect based on role
                if ($role === 'admin') {
                    header("Location: ../admin/index.php");
                } else {
                    header("Location: ../user/index.php");
                }
                exit;

            } else {
                $error = "Incorrect password!";
            }

        } else {
            $error = "Email not registered!";
        }

        $stmt->close();
    }
}
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="../assets/css/style.css">

<div class="auth-page login-page">
    <form method="POST" class="auth-card" autocomplete="off">
        <h2>Login</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <input
            type="email"
            name="email"
            placeholder="Email"
            required
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            autocomplete="email"
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
            autocomplete="current-password"
        >

        <button type="submit" name="login">Login</button>

        <p>Don't have an account?
            <a href="register.php">Register here</a>
        </p>
    </form>
</div>

<?php include '../includes/footer.php'; ?>