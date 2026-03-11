<?php
include '../includes/db.php';
include '../includes/admin_check.php'; // ensures only admin can access

$pageClass = "bg-admin";
$title = "Admin Dashboard";
include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<?php
// Fetch counts
$hotels    = $conn->query("SELECT COUNT(*) AS total FROM hotels")->fetch_assoc()['total'];
$rooms     = $conn->query("SELECT COUNT(*) AS total FROM rooms")->fetch_assoc()['total'];
$users     = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='user'")->fetch_assoc()['total'];
$bookings  = $conn->query("SELECT COUNT(*) AS total FROM bookings")->fetch_assoc()['total'];
$feedbacks = $conn->query("SELECT COUNT(*) AS total FROM feedbacks")->fetch_assoc()['total'];
$messages  = $conn->query("SELECT COUNT(*) AS total FROM contacts")->fetch_assoc()['total'];
?>

<div class="container mt-4">
    <h2 class="mb-4">Admin Dashboard</h2>

    <div class="row g-3">

        <!-- Hotels Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="hotels.php" class="text-decoration-none">
                <div class="card text-white text-center p-3 shadow" style="background-color: #6f42c1;">
                    <i class="fas fa-hotel fa-2x mb-2"></i>
                    <h4>Hotels</h4>
                    <strong><?= $hotels ?></strong>
                </div>
            </a>
        </div>

        <!-- Rooms Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="rooms.php" class="text-decoration-none">
                <div class="card text-white bg-primary text-center p-3 shadow">
                    <i class="fas fa-bed fa-2x mb-2"></i>
                    <h4>Rooms</h4>
                    <strong><?= $rooms ?></strong>
                </div>
            </a>
        </div>

        <!-- Users Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="users.php" class="text-decoration-none">
                <div class="card text-white bg-success text-center p-3 shadow">
                    <i class="fas fa-users fa-2x mb-2"></i>
                    <h4>Users</h4>
                    <strong><?= $users ?></strong>
                </div>
            </a>
        </div>

        <!-- Bookings Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="bookings.php" class="text-decoration-none">
                <div class="card text-dark bg-warning text-center p-3 shadow">
                    <i class="fas fa-calendar-check fa-2x mb-2"></i>
                    <h4>Bookings</h4>
                    <strong><?= $bookings ?></strong>
                </div>
            </a>
        </div>

        <!-- Feedbacks Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="feedbacks.php" class="text-decoration-none">
                <div class="card text-white bg-danger text-center p-3 shadow">
                    <i class="fas fa-comment-dots fa-2x mb-2"></i>
                    <h4>Feedbacks</h4>
                    <strong><?= $feedbacks ?></strong>
                </div>
            </a>
        </div>

        <!-- Messages Card -->
        <div class="col-lg-3 col-md-4 col-sm-6">
            <a href="messages.php" class="text-decoration-none">
                <div class="card text-white text-center p-3 shadow" style="background-color: #17a2b8;">
                    <i class="fas fa-envelope fa-2x mb-2"></i>
                    <h4>Messages</h4>
                    <strong><?= $messages ?></strong>
                </div>
            </a>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>