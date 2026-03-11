<?php
include '../includes/db.php';
include '../includes/auth_check.php';

/* Page settings */
$pageClass = "bg-user";
$title = "My Bookings";

$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    header("Location: ../auth/login.php");
    exit;
}

$flash = "";

/* =========================
   CANCEL BOOKING
========================= */
if (isset($_GET['cancel_id'])) {
    $booking_id = (int)$_GET['cancel_id'];

    $stmt = $conn->prepare("
        SELECT id, room_id, user_status, admin_status
        FROM bookings
        WHERE id=? AND user_id=?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $booking_id, $uid);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        $flash = "<div class='alert alert-danger'>Booking not found.</div>";
    } else {
        $adminLocked = (($booking['admin_status'] ?? '') === 'approved');

        if (($booking['user_status'] ?? '') === 'cancelled') {
            $flash = "<div class='alert alert-warning'>This booking is already cancelled.</div>";
        } elseif ($adminLocked) {
            $flash = "<div class='alert alert-danger'>Cannot cancel. Admin already approved this booking.</div>";
        } else {
            $conn->begin_transaction();

            try {
                // free room
                $stmt2 = $conn->prepare("UPDATE rooms SET status='available' WHERE id=?");
                $stmt2->bind_param("i", $booking['room_id']);
                $stmt2->execute();
                $stmt2->close();

                // update booking
                $stmt3 = $conn->prepare("
                    UPDATE bookings
                    SET user_status='cancelled',
                        status='cancelled'
                    WHERE id=? AND user_id=?
                ");
                $stmt3->bind_param("ii", $booking_id, $uid);
                $stmt3->execute();
                $stmt3->close();

                $conn->commit();
                $flash = "<div class='alert alert-success'>Booking cancelled successfully.</div>";

            } catch (Exception $e) {
                $conn->rollback();
                $flash = "<div class='alert alert-danger'>Failed to cancel booking.</div>";
            }
        }
    }
}

/* =========================
   FETCH BOOKINGS
========================= */
$stmtB = $conn->prepare("
    SELECT 
      b.id,
      b.created_at,
      b.user_status,
      b.admin_status,
      b.status,
      b.check_in,
      b.check_out,
      b.total_price,
      b.advance_amount,
      r.price,
      r.room_type,
      r.room_category,
      h.name AS hotel_name
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE b.user_id=?
    ORDER BY b.id DESC
");
$stmtB->bind_param("i", $uid);
$stmtB->execute();
$bookings = $stmtB->get_result();
$stmtB->close();

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="container mt-4">
    <h2>My Bookings</h2>

    <?= $flash ?>

    <?php if (!$bookings || $bookings->num_rows == 0): ?>
        <p>You have no bookings yet.</p>
    <?php else: ?>

        <table class="table table-bordered bg-white">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hotel</th>
                    <th>Room</th>
                    <th>Price/Day</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total</th>
                    <th>Advance</th>
                    <th>User Status</th>
                    <th>Admin Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php while($b = $bookings->fetch_assoc()): ?>
                    <?php
                        $roomLabel = trim(($b['room_type'] ?? '') . " - " . ($b['room_category'] ?? ''));
                        
                        $userStatusRaw  = $b['user_status'] ?? 'pending';
                        $adminStatusRaw = $b['admin_status'] ?? 'pending';

                        $adminLocked = ($adminStatusRaw === 'approved');
                        $canCancel = ($userStatusRaw !== 'cancelled') && !$adminLocked;

                        // user status label
                        if ($userStatusRaw === 'cancelled') {
                            $userStatusLabel = 'Cancelled';
                        } elseif ($userStatusRaw === 'ok' || $adminStatusRaw === 'approved') {
                            $userStatusLabel = 'Approved';
                        } else {
                            $userStatusLabel = 'Pending';
                        }

                        // admin status label
                        if ($adminStatusRaw === 'approved') {
                            $adminStatusLabel = 'Approved';
                        } elseif ($adminStatusRaw === 'rejected') {
                            $adminStatusLabel = 'Rejected';
                        } else {
                            $adminStatusLabel = 'Pending';
                        }
                    ?>
                    <tr>
                        <td><?= (int)$b['id'] ?></td>

                        <td><?= htmlspecialchars($b['hotel_name'] ?? '') ?></td>

                        <td><?= htmlspecialchars($roomLabel) ?></td>

                        <td>Rs <?= number_format((float)($b['price'] ?? 0), 2) ?></td>

                        <td><?= htmlspecialchars($b['check_in'] ?? '') ?></td>

                        <td><?= htmlspecialchars($b['check_out'] ?? '') ?></td>

                        <td>Rs <?= number_format((float)($b['total_price'] ?? 0), 2) ?></td>

                        <td>Rs <?= number_format((float)($b['advance_amount'] ?? 0), 2) ?></td>

                        <td>
                            <?php if ($userStatusRaw === 'cancelled'): ?>
                                <span class="badge bg-danger"><?= htmlspecialchars($userStatusLabel) ?></span>
                            <?php elseif ($userStatusRaw === 'ok' || $adminStatusRaw === 'approved'): ?>
                                <span class="badge bg-success"><?= htmlspecialchars($userStatusLabel) ?></span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><?= htmlspecialchars($userStatusLabel) ?></span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($adminStatusRaw === 'approved'): ?>
                                <span class="badge bg-success"><?= htmlspecialchars($adminStatusLabel) ?></span>
                            <?php elseif ($adminStatusRaw === 'rejected'): ?>
                                <span class="badge bg-danger"><?= htmlspecialchars($adminStatusLabel) ?></span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($adminStatusLabel) ?></span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if($canCancel): ?>
                                <a href="bookings.php?cancel_id=<?= (int)$b['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to cancel this booking?')">
                                   Cancel
                                </a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>