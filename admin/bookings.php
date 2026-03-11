<?php
include '../includes/db.php';
include '../includes/admin_check.php';

/* Page settings */
$pageClass = "bg-admin";
$title = "Manage Bookings";

$flash = "";

/* =========================
   ADMIN ACTIONS
========================= */
if (isset($_GET['approve_id'])) {
    $bid = (int)($_GET['approve_id'] ?? 0);

    if ($bid > 0) {
        $conn->begin_transaction();

        try {
            // lock booking row
            $stmt = $conn->prepare("
                SELECT id, room_id, admin_status, user_status, payment_status
                FROM bookings
                WHERE id=?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $bid);
            $stmt->execute();
            $bk = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$bk) {
                throw new Exception("Booking not found.");
            }

            if (($bk['user_status'] ?? '') === 'cancelled') {
                throw new Exception("User already cancelled this booking.");
            }

            if (($bk['payment_status'] ?? 'unpaid') !== 'paid') {
                throw new Exception("User has not submitted a valid payment slip yet.");
            }

            if (($bk['admin_status'] ?? '') === 'approved') {
                throw new Exception("This booking is already approved.");
            }

            // approve booking
            $stmt2 = $conn->prepare("
                UPDATE bookings
                SET admin_status = ?,
                    user_status = ?,
                    status = ?,
                    payment_status = ?
                WHERE id = ?
            ");

            $adminApproved   = 'approved';
            $userOk          = 'ok';
            $bookingStatus   = 'confirmed';
            $paymentVerified = 'verified';

            $stmt2->bind_param(
                "ssssi",
                $adminApproved,
                $userOk,
                $bookingStatus,
                $paymentVerified,
                $bid
            );

            if (!$stmt2->execute()) {
                throw new Exception("Failed to approve booking.");
            }

            $stmt2->close();

            // room stays booked
            $stmt3 = $conn->prepare("UPDATE rooms SET status='booked' WHERE id=?");
            $stmt3->bind_param("i", $bk['room_id']);

            if (!$stmt3->execute()) {
                throw new Exception("Failed to update room status.");
            }

            $stmt3->close();

            $conn->commit();
            header("Location: bookings.php?msg=approved");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $flash = "<div class='alert alert-danger'>" . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

if (isset($_GET['reject_id'])) {
    $bid = (int)($_GET['reject_id'] ?? 0);

    if ($bid > 0) {
        $conn->begin_transaction();

        try {
            // lock booking row
            $stmt = $conn->prepare("
                SELECT id, room_id, admin_status, user_status
                FROM bookings
                WHERE id=?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $bid);
            $stmt->execute();
            $bk = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$bk) {
                throw new Exception("Booking not found.");
            }

            if (($bk['user_status'] ?? '') === 'cancelled') {
                throw new Exception("User already cancelled this booking.");
            }

            // reject booking
            $stmt2 = $conn->prepare("
                UPDATE bookings
                SET admin_status = ?,
                    user_status = ?,
                    status = ?,
                    payment_status = ?
                WHERE id = ?
            ");

            $adminRejected = 'rejected';
            $userPending   = 'pending';
            $statusCancel  = 'cancelled';
            $paymentPaid   = 'paid';

            $stmt2->bind_param(
                "ssssi",
                $adminRejected,
                $userPending,
                $statusCancel,
                $paymentPaid,
                $bid
            );

            if (!$stmt2->execute()) {
                throw new Exception("Failed to reject booking.");
            }

            $stmt2->close();

            // room becomes available again
            $stmt3 = $conn->prepare("UPDATE rooms SET status='available' WHERE id=?");
            $stmt3->bind_param("i", $bk['room_id']);

            if (!$stmt3->execute()) {
                throw new Exception("Failed to update room status.");
            }

            $stmt3->close();

            $conn->commit();
            header("Location: bookings.php?msg=rejected");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $flash = "<div class='alert alert-danger'>" . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

/* =========================
   FLASH MESSAGE FROM REDIRECT
========================= */
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'approved') {
        $flash = "<div class='alert alert-success'>Booking approved and payment verified.</div>";
    } elseif ($_GET['msg'] === 'rejected') {
        $flash = "<div class='alert alert-warning'>Booking rejected. Room is now available.</div>";
    }
}

/* =========================
   FETCH BOOKINGS
========================= */
$bookings = $conn->query("
    SELECT 
        b.*,
        u.name AS user_name,
        u.email AS user_email,
        h.name AS hotel_name,
        r.room_type,
        r.room_category,
        r.price
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    ORDER BY b.id DESC
");

include '../includes/header.php';
?>

<style>
.action-buttons{
    display:flex;
    gap:8px;
    justify-content:center;
    align-items:center;
    flex-wrap:nowrap;
}
.action-buttons .btn{
    min-width:80px;
    text-align:center;
}
</style>

<div class="mt-4">
    <h2>Manage Bookings</h2>

    <?= $flash ?>

    <table class="table table-bordered bg-white">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Hotel</th>
                <th>Room</th>
                <th>Price/day</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Total</th>
                <th>Advance</th>
                <th>Payment</th>
                <th>Slip</th>
                <th>User Status</th>
                <th>Admin Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($bookings && $bookings->num_rows > 0): ?>
            <?php while ($b = $bookings->fetch_assoc()): ?>
                <?php
                    $roomLabel = trim(($b['room_type'] ?? '') . " - " . ($b['room_category'] ?? ''));

                    $adminStatus   = $b['admin_status'] ?? 'pending';
                    $userStatus    = $b['user_status'] ?? 'pending';
                    $paymentStatus = $b['payment_status'] ?? 'unpaid';

                    $canAct = (
                        $adminStatus === 'pending' &&
                        $userStatus !== 'cancelled' &&
                        $paymentStatus === 'paid'
                    );
                ?>

                <tr>
                    <td><?= (int)$b['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($b['user_name'] ?? '') ?><br>
                        <small><?= htmlspecialchars($b['user_email'] ?? '') ?></small>
                    </td>

                    <td><?= htmlspecialchars($b['hotel_name'] ?? '') ?></td>

                    <td><?= htmlspecialchars($roomLabel) ?></td>

                    <td>Rs <?= number_format((float)($b['price'] ?? 0), 2) ?></td>

                    <td><?= htmlspecialchars($b['check_in'] ?? '') ?></td>
                    <td><?= htmlspecialchars($b['check_out'] ?? '') ?></td>

                    <td>Rs <?= number_format((float)($b['total_price'] ?? 0), 2) ?></td>

                    <td>Rs <?= number_format((float)($b['advance_amount'] ?? 0), 2) ?></td>

                    <td>
                        <?php if ($paymentStatus === 'paid'): ?>
                            <span class="badge bg-warning text-dark">Paid</span>
                        <?php elseif ($paymentStatus === 'verified'): ?>
                            <span class="badge bg-success">Verified</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Unpaid</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if (!empty($b['payment_slip'])): ?>
                            <a href="../uploads/payments/<?= htmlspecialchars($b['payment_slip']) ?>"
                               target="_blank"
                               class="btn btn-info btn-sm">
                                View Slip
                            </a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($userStatus === 'ok'): ?>
                            <span class="badge bg-success">Ok</span>
                        <?php elseif ($userStatus === 'cancelled'): ?>
                            <span class="badge bg-danger">Cancelled</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Pending</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($adminStatus === 'approved'): ?>
                            <span class="badge bg-success">Approved</span>
                        <?php elseif ($adminStatus === 'rejected'): ?>
                            <span class="badge bg-danger">Rejected</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Pending</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($canAct): ?>
                            <div class="action-buttons">
                                <a class="btn btn-success btn-sm"
                                   href="bookings.php?approve_id=<?= (int)$b['id'] ?>"
                                   onclick="return confirm('Approve this booking and verify payment?');">
                                   Approve
                                </a>

                                <a class="btn btn-danger btn-sm"
                                   href="bookings.php?reject_id=<?= (int)$b['id'] ?>"
                                   onclick="return confirm('Reject this booking? Room will become available.');">
                                   Reject
                                </a>
                            </div>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="14" class="text-center">No bookings found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>