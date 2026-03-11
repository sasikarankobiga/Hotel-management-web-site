<?php
include '../includes/db.php';
include '../includes/admin_check.php';

$pageClass = "bg-admin";
// ======================
// GET SEARCH VALUE FIRST
// ======================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ======================
// HANDLE REPLY
// ======================
if (isset($_POST['reply'])) {

    $reply = trim($_POST['admin_reply'] ?? '');
    $fid = (int)($_POST['fid'] ?? 0);
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';

    if ($fid > 0) {

        $stmt = $conn->prepare("UPDATE feedbacks SET admin_reply=? WHERE id=?");
        $stmt->bind_param("si", $reply, $fid);
        $stmt->execute();
        $stmt->close();
    }

    // Keep search after reply
    header("Location: feedbacks.php?replied=1&search=" . urlencode($search));
    exit;
}

// ======================
// FETCH FEEDBACKS
// ======================
if ($search != '') {

    $stmt = $conn->prepare("
        SELECT f.*, u.name AS user_name
        FROM feedbacks f
        JOIN users u ON f.user_id = u.id
        WHERE u.name LIKE ?
        ORDER BY f.id DESC
    ");

    $like = "%$search%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $feedbacks = $stmt->get_result();

} else {

    $feedbacks = $conn->query("
        SELECT f.*, u.name AS user_name
        FROM feedbacks f
        JOIN users u ON f.user_id = u.id
        ORDER BY f.id DESC
    ");
}

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="container mt-4">
    <h2>User Feedbacks</h2>

    <?php if(isset($_GET['replied'])): ?>
        <div class="alert alert-success">
            Reply sent successfully!
        </div>
    <?php endif; ?>

    <!-- SEARCH -->
    <form method="GET" action="feedbacks.php" class="mb-3">
        <input 
            type="text"
            name="search"
            placeholder="Search by user..."
            value="<?= htmlspecialchars($search) ?>"
        >
        <button type="submit" class="btn btn-primary btn-sm">
            Search
        </button>
    </form>

    <?php if($feedbacks->num_rows == 0): ?>
        <div class="alert alert-warning">No feedback found.</div>
    <?php endif; ?>

    <?php while($f = $feedbacks->fetch_assoc()): ?>
        <div class="card p-3 mb-3 shadow">

            <p>
                <strong><?= htmlspecialchars($f['user_name']) ?></strong>
                ⭐<?= (int)$f['rating'] ?>
            </p>

            <p><?= htmlspecialchars($f['feedback']) ?></p>

            <form method="POST">
                <input type="hidden" name="fid" value="<?= (int)$f['id'] ?>">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">

                <textarea 
                    name="admin_reply"
                    class="form-control mb-2"
                    placeholder="Reply to user"
                ><?= htmlspecialchars($f['admin_reply'] ?? '') ?></textarea>

                <button name="reply" class="btn btn-primary btn-sm">
                    Send Reply
                </button>
            </form>

        </div>
    <?php endwhile; ?>
</div>

<?php include '../includes/footer.php'; ?>