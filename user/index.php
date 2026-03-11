<?php
session_start();
include '../includes/db.php';
include '../includes/auth_check.php';

$pageClass = "bg-user";
$title = "User Dashboard";
include '../includes/header.php';

$uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

$totalBookings = 0;
$latestBooking = null;

if ($uid > 0) {

    /* ===== Total bookings (SAFE) ===== */
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM bookings WHERE user_id=?");
    if ($stmt) {
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $totalBookings = (int)($row['total'] ?? 0);
        }
        $stmt->close();
    }

    /* ===== Latest booking (SAFE) ===== */
    $sql = "
        SELECT r.room_type AS room_name, h.name AS hotel_name
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN hotels h ON r.hotel_id = h.id
        WHERE b.user_id=?
        ORDER BY b.id DESC
        LIMIT 1
    ";

    $stmt2 = $conn->prepare($sql);
    if ($stmt2) {
        $stmt2->bind_param("i", $uid);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        if ($res2) {
            $latestBooking = $res2->fetch_assoc();
        }
        $stmt2->close();
    }
}
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="container mt-4">
    <h2>Welcome Back 👋</h2>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <h5>Total Bookings</h5>
                    <p><?= (int)$totalBookings ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <h5>Last Booked Room</h5>
                    <p>
                        <?php if ($latestBooking): ?>
                            <?= htmlspecialchars($latestBooking['room_name'] ?? 'Room') ?>
                            (<?= htmlspecialchars($latestBooking['hotel_name'] ?? '') ?>)
                        <?php else: ?>
                            No bookings yet
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <a href="hotels.php" class="btn btn-primary me-2 mb-2">Book New Room</a>
        <a href="bookings.php" class="btn btn-success me-2 mb-2">My Bookings</a>
        <a href="feedback.php" class="btn btn-info me-2 mb-2">Give Feedback</a>
        <a href="contact.php" class="btn btn-warning mb-2">Contact Admin</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>