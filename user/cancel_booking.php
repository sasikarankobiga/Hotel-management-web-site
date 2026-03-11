<?php
session_start();
include '../includes/db.php';

$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    header("Location: ../auth/login.php");
    exit;
}

$booking_id = (int)($_GET['booking_id'] ?? 0);
if ($booking_id <= 0) {
    header("Location: bookings.php");
    exit;
}

// Get booking (only user's booking)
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
    header("Location: bookings.php?cancel=notfound");
    exit;
}

// Block cancel if already cancelled or admin approved/confirmed
$adminLocked = ($booking['admin_status'] === 'approved' || $booking['admin_status'] === 'confirmed');
if ($booking['user_status'] === 'cancelled' || $adminLocked) {
    header("Location: bookings.php?cancel=blocked");
    exit;
}

// Free room
$stmt2 = $conn->prepare("UPDATE rooms SET status='available' WHERE id=?");
$stmt2->bind_param("i", $booking['room_id']);
$stmt2->execute();
$stmt2->close();

// Update booking (keep history)
$stmt3 = $conn->prepare("UPDATE bookings SET user_status='cancelled' WHERE id=? AND user_id=?");
$stmt3->bind_param("ii", $booking_id, $uid);
$stmt3->execute();
$stmt3->close();

header("Location: bookings.php?cancel=success");
exit;