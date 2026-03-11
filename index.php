<?php
include 'includes/db.php';

/* Page settings BEFORE header */
$pageClass = "bg-home";
$title = "Home";

/* include header */
include 'includes/header.php';

/* Fetch latest available rooms (one per hotel) */
$rooms = $conn->query("
    SELECT r.*, h.name AS hotel_name
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.id
    WHERE r.status='available'
      AND r.id IN (
        SELECT MAX(r2.id)
        FROM rooms r2
        WHERE r2.status='available'
        GROUP BY r2.hotel_id
      )
    ORDER BY r.id DESC
    LIMIT 3
");

/* ===== Fetch Latest Feedbacks ===== */
$feedbacks = $conn->query("
    SELECT f.*, u.name AS user_name
    FROM feedbacks f
    JOIN users u ON f.user_id = u.id
    ORDER BY f.id DESC
    LIMIT 3
");

/* ===== Fetch Average Rating ===== */
$avg = "No ratings yet";
$avg_result = $conn->query("SELECT ROUND(AVG(rating),1) AS avg_rating FROM feedbacks");

if ($avg_result && $avg_result->num_rows > 0) {
    $row = $avg_result->fetch_assoc();
    if ($row && $row['avg_rating'] !== null) {
        $avg = $row['avg_rating'];
    }
}
?>

<!-- Hero Section -->
<div class="hero home-hero" style="background-image:url('assets/images/hero.jpg');">
    <div class="hero-content text-center text-white">
        <h1>Welcome to Our Website</h1>
        <p>Comfort • Luxury • Affordable</p>

        <a href="auth/login.php" class="btn btn-light mt-3">
            Login to Book
        </a>
        <a href="about.php" class="btn btn-primary">
Learn More
</a>
    </div>
</div>

<div class="container mt-5">

    <h2 class="text-center mb-4">Available Rooms</h2>

    <div class="room-grid">

        <?php if ($rooms && $rooms->num_rows > 0): ?>
            <?php while($r = $rooms->fetch_assoc()): ?>

                <?php
                $img = !empty($r['image'])
                        ? "uploads/rooms/" . $r['image']
                        : "assets/images/room-default.jpg";

                $price = number_format((float)($r['price'] ?? 0), 0);
                ?>

                <div class="room-card">

                    <span class="room-price">Rs <?= $price ?></span>

                    <img class="room-img"
                         src="<?= htmlspecialchars($img) ?>"
                         alt="Room Image">

                    <div class="room-body">

                        <h3 class="room-title">
                            <?= htmlspecialchars($r['hotel_name'] ?? '') ?>
                        </h3>

                        <!-- Type -->
                        <div class="room-meta">
                            <span>
                                <strong>Type:</strong>
                                <?= htmlspecialchars($r['room_type'] ?? '-') ?>
                            </span>
                        </div>
                        <!-- Category -->
                        <div class="room-meta">
                            <span>
                                <strong>Category:</strong>
                                <?= htmlspecialchars($r['room_category'] ?? '-') ?>
                            </span>
                        </div>
                                                <!-- Description -->
                        <p class="room-desc">
                            <?= !empty($r['description'])
                                ? htmlspecialchars($r['description'])
                                : 'No description available'; ?>
                        </p>

                    </div>

                </div>

            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center">No available rooms right now.</p>
        <?php endif; ?>

    </div>


    <!-- Rating -->
    <h2 class="text-center mt-5">Customer Rating</h2>

    <p class="text-center fs-5">
        ⭐ Average Rating: <?= htmlspecialchars((string)$avg) ?>
    </p>


    <!-- Latest Reviews -->
    <h2 class="text-center mt-5 mb-4">Latest Reviews</h2>

    <?php if ($feedbacks && $feedbacks->num_rows > 0): ?>

        <?php while($f = $feedbacks->fetch_assoc()): ?>

            <div class="card mb-3 shadow-sm">

                <div class="card-body">

                    <strong>
                        <?= htmlspecialchars($f['user_name'] ?? 'User') ?>
                    </strong>

                    ⭐<?= htmlspecialchars((string)($f['rating'] ?? '0')) ?>

                    <p class="mt-2">
                        <?= htmlspecialchars($f['feedback'] ?? '') ?>
                    </p>

                    <?php if (!empty($f['admin_reply'])): ?>

                        <p class="mt-2">
                            <strong>Admin Reply:</strong>
                            <?= htmlspecialchars($f['admin_reply']) ?>
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p class="text-center">No reviews yet.</p>

    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>