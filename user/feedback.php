<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

include '../includes/db.php';
include '../includes/auth_check.php';
include '../includes/header.php';

$pageClass = "bg-user";

if (isset($_POST['send'])) {
    $msg = $conn->real_escape_string($_POST['message']); // sanitize input
    $rating = (int)$_POST['rating'];
    $uid = $_SESSION['user_id'];

    $conn->query("INSERT INTO feedbacks (user_id, feedback, rating) VALUES ('$uid','$msg','$rating')");
}

// Fetch all feedbacks with user names
$all = $conn->query("
    SELECT f.*, u.name 
    FROM feedbacks f 
    JOIN users u ON f.user_id=u.id 
    ORDER BY f.id DESC
");
?>
<link rel="stylesheet" href="../assets/css/style.css">
<div class="container">
    <h2>Feedback</h2>
    <form method="POST">
        <textarea name="message" required></textarea>
        <select name="rating">
            <option value="5">⭐⭐⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="2">⭐⭐</option>
            <option value="1">⭐</option>
        </select>
        <button name="send">Submit</button>
    </form>

    <h3>All Reviews</h3>
    <?php while($f = $all->fetch_assoc()): ?>
        <div class="card">
            <p><strong><?= htmlspecialchars($f['name']) ?></strong> - ⭐<?= $f['rating'] ?></p>
            <p><?= htmlspecialchars($f['feedback']) ?></p>
            <?php if($f['admin_reply']): ?>
                <p><b>Admin:</b> <?= htmlspecialchars($f['admin_reply']) ?></p>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
</div>

<?php include '../includes/footer.php'; ?>