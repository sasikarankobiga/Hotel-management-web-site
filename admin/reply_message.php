<?php
include '../includes/db.php';
include '../includes/admin_check.php';

$pageClass = "bg-admin";
$title = "Reply Message";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: messages.php");
    exit;
}

$success = "";
$error = "";

/* Get message */
$stmt = $conn->prepare("
    SELECT id, name, email, message, status, admin_reply, created_at
    FROM contacts
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$messageData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$messageData) {
    header("Location: messages.php");
    exit;
}

/* Mark as read automatically when opening reply page */
if (($messageData['status'] ?? 'new') === 'new') {
    $mark = $conn->prepare("UPDATE contacts SET status='read' WHERE id=?");
    $mark->bind_param("i", $id);
    $mark->execute();
    $mark->close();

    $messageData['status'] = 'read';
}

/* Save reply */
if (isset($_POST['send_reply'])) {
    $reply = trim($_POST['admin_reply'] ?? '');

    if ($reply === '') {
        $error = "Please enter your reply.";
    } else {
        $stmt = $conn->prepare("
            UPDATE contacts
            SET admin_reply = ?, status = 'replied', replied_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("si", $reply, $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: messages.php?msg=replied");
            exit;
        } else {
            $error = "Failed to save reply.";
            $stmt->close();
        }
    }
}

include '../includes/header.php';
?>

<div class="mt-4">
    <h2>Reply to Message</h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card p-3 mb-3">
        <p><strong>Name:</strong> <?= htmlspecialchars($messageData['name'] ?? '') ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($messageData['email'] ?? '') ?></p>
        <p><strong>Message:</strong><br><?= nl2br(htmlspecialchars($messageData['message'] ?? '')) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars(ucfirst($messageData['status'] ?? 'new')) ?></p>
        <p><strong>Sent At:</strong> <?= htmlspecialchars($messageData['created_at'] ?? '') ?></p>
    </div>

    <form method="POST" class="card p-3">
        <label class="form-label"><strong>Admin Reply</strong></label>
        <textarea
            name="admin_reply"
            class="form-control mb-3"
            rows="6"
            placeholder="Write your reply here..."><?= htmlspecialchars($messageData['admin_reply'] ?? '') ?></textarea>

        <div>
            <button type="submit" name="send_reply" class="btn btn-success">Save Reply</button>
            <a href="messages.php" class="btn btn-secondary">Back</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>