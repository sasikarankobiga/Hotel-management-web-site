<?php
include '../includes/db.php';
include '../includes/admin_check.php';

$pageClass = "bg-admin";
$title = "Manage Messages";

$flash = "";

/* Optional: mark message as read from list page */
if (isset($_GET['read_id'])) {
    $id = (int)($_GET['read_id'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE contacts SET status='read' WHERE id=? AND status='new'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: messages.php?msg=read");
        exit;
    }
}

/* flash */
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'read') {
        $flash = "<div class='alert alert-success'>Message marked as read.</div>";
    } elseif ($_GET['msg'] === 'replied') {
        $flash = "<div class='alert alert-success'>Reply sent successfully.</div>";
    }
}

/* fetch messages */
$contacts = $conn->query("
    SELECT id, user_id, name, email, message, admin_reply, status, created_at, replied_at
    FROM contacts
    ORDER BY id DESC
");

include '../includes/header.php';
?>

<div class="container mt-4">
    <h2>Manage User Messages</h2>

    <?= $flash ?>

    <?php if ($contacts && $contacts->num_rows > 0): ?>
        <table class="table table-bordered bg-white">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Sent At</th>
                    <th>Reply At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($c = $contacts->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$c['id'] ?></td>

                        <td><?= htmlspecialchars($c['name'] ?? '') ?></td>

                        <td><?= htmlspecialchars($c['email'] ?? '') ?></td>

                        <td><?= nl2br(htmlspecialchars($c['message'] ?? '')) ?></td>

                        <td>
                            <?php
                                $status = $c['status'] ?? 'new';
                                if ($status === 'replied') {
                                    echo '<span class="badge bg-success">Replied</span>';
                                } elseif ($status === 'read') {
                                    echo '<span class="badge bg-info text-dark">Read</span>';
                                } else {
                                    echo '<span class="badge bg-warning text-dark">New</span>';
                                }
                            ?>
                        </td>

                        <td><?= htmlspecialchars($c['created_at'] ?? '') ?></td>

                        <td>
                            <?= !empty($c['replied_at']) ? htmlspecialchars($c['replied_at']) : '—' ?>
                        </td>

                        <td>
                            <a href="reply_message.php?id=<?= (int)$c['id'] ?>" class="btn btn-primary btn-sm me-1">
                                Reply
                            </a>

                            <?php if (($c['status'] ?? 'new') === 'new'): ?>
                                <a href="messages.php?read_id=<?= (int)$c['id'] ?>"
                                   class="btn btn-secondary btn-sm"
                                   onclick="return confirm('Mark this message as read?');">
                                   Mark Read
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <?php if (!empty($c['admin_reply'])): ?>
                        <tr>
                            <td colspan="8" style="background:#f8f9fa;">
                                <strong>Admin Reply:</strong><br>
                                <?= nl2br(htmlspecialchars($c['admin_reply'])) ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No user messages found.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>