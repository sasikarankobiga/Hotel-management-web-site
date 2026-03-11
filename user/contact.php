<?php
include '../includes/db.php';
include '../includes/auth_check.php';

$pageClass = "bg-user";
$title = "Contact Admin";

$user_id = (int)($_SESSION['user_id'] ?? 0);
$user_name = $_SESSION['user_name'] ?? '';

if ($user_id <= 0) {
    header("Location: ../auth/login.php");
    exit;
}

$success = "";
$error = "";

/* get logged user email */
$email = "";
$stmtUser = $conn->prepare("SELECT name, email FROM users WHERE id=? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$userData = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if ($userData) {
    $user_name = $userData['name'];
    $email = $userData['email'];
}

if (isset($_POST['send'])) {
    $name = trim($_POST['name'] ?? '');
    $emailInput = trim($_POST['email'] ?? '');
    $msg = trim($_POST['message'] ?? '');

    if ($name === '' || $emailInput === '' || $msg === '') {
        $error = "All fields are required.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO contacts (user_id, name, email, message, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("isss", $user_id, $name, $emailInput, $msg);

        if ($stmt->execute()) {
            $success = "Message sent successfully!";
        } else {
            $error = "Failed to send message.";
        }

        $stmt->close();
    }
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="container mt-4">
    <h2>Contact Admin</h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="card p-3">
        <label>Your Name</label>
        <input type="text" name="name" class="form-control mb-3"
               value="<?= htmlspecialchars($user_name) ?>" required>

        <label>Your Email</label>
        <input type="email" name="email" class="form-control mb-3"
               value="<?= htmlspecialchars($email) ?>" required>

        <label>Your Message</label>
        <textarea name="message" class="form-control mb-3" rows="5" required></textarea>

        <button type="submit" name="send" class="btn btn-primary">Send Message</button>
    </form>

    <hr class="my-4">

    <h3>My Messages</h3>

    <?php
    $stmtMsgs = $conn->prepare("
        SELECT id, message, admin_reply, status, created_at, replied_at
        FROM contacts
        WHERE user_id=?
        ORDER BY id DESC
    ");
    $stmtMsgs->bind_param("i", $user_id);
    $stmtMsgs->execute();
    $messages = $stmtMsgs->get_result();
    ?>

    <?php if ($messages && $messages->num_rows > 0): ?>
        <table class="table table-bordered bg-white">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>My Message</th>
                    <th>Status</th>
                    <th>Admin Reply</th>
                    <th>Sent At</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = $messages->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$m['id'] ?></td>
                        <td><?= nl2br(htmlspecialchars($m['message'])) ?></td>
                        <td>
                            <?php if (($m['status'] ?? '') === 'replied'): ?>
                                <span class="badge bg-success">Replied</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= !empty($m['admin_reply']) ? nl2br(htmlspecialchars($m['admin_reply'])) : '—' ?>
                        </td>
                        <td><?= htmlspecialchars($m['created_at']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No messages sent yet.</p>
    <?php endif; ?>

    <?php $stmtMsgs->close(); ?>
</div>

<?php include '../includes/footer.php'; ?>