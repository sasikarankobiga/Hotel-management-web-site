<?php
include '../includes/auth_check.php';
include '../includes/db.php';

/* Page settings */
$pageClass = "bg-user";
$title = "Rooms";

include '../includes/header.php';

$user_id = $_SESSION['user_id'] ?? 0;

/* =========================
   VALIDATE HOTEL ID
========================= */
$hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0;

if ($hotel_id <= 0) {
    echo "<div class='mt-4'><div class='alert alert-danger'>Invalid hotel ID</div></div>";
    include '../includes/footer.php';
    exit;
}

/* =========================
   FETCH SELECTED HOTEL
========================= */
$stmt_hotel = $conn->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt_hotel->bind_param("i", $hotel_id);
$stmt_hotel->execute();
$hotel_result = $stmt_hotel->get_result();

if ($hotel_result->num_rows == 0) {
    echo "<div class='mt-4'><div class='alert alert-danger'>Hotel not found</div></div>";
    include '../includes/footer.php';
    exit;
}

$hotel = $hotel_result->fetch_assoc();
$stmt_hotel->close();

/* =========================
   GET FILTERS
========================= */
$price = isset($_GET['price']) ? (float)$_GET['price'] : 0;
$location = isset($_GET['location']) ? trim($_GET['location']) : '';

/* =========================
   FETCH ROOMS FOR SELECTED HOTEL
========================= */
$sql = "
    SELECT r.*, h.name AS hotel_name, h.location
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.id
    WHERE r.hotel_id = ?
";

$params = [$hotel_id];
$types = "i";

if ($price > 0) {
    $sql .= " AND r.price <= ?";
    $params[] = $price;
    $types .= "d";
}

if (!empty($location)) {
    $sql .= " AND h.location LIKE ?";
    $params[] = "%$location%";
    $types .= "s";
}

$sql .= " ORDER BY r.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rooms = $stmt->get_result();

/* =========================
   SUGGEST OTHER AVAILABLE ROOMS
========================= */
$suggestedRooms = false;

if ($rooms->num_rows == 0 && ($price > 0 || !empty($location))) {
    $sql_suggest = "
        SELECT r.*, h.name AS hotel_name, h.location
        FROM rooms r
        JOIN hotels h ON r.hotel_id = h.id
        WHERE r.hotel_id != ?
          AND r.status = 'available'
    ";

    $params_suggest = [$hotel_id];
    $types_suggest = "i";

    if ($price > 0) {
        $sql_suggest .= " AND r.price <= ?";
        $params_suggest[] = $price;
        $types_suggest .= "d";
    }

    if (!empty($location)) {
        $sql_suggest .= " AND h.location LIKE ?";
        $params_suggest[] = "%$location%";
        $types_suggest .= "s";
    }

    $sql_suggest .= " ORDER BY r.id DESC";

    $stmt_suggest = $conn->prepare($sql_suggest);
    $stmt_suggest->bind_param($types_suggest, ...$params_suggest);
    $stmt_suggest->execute();
    $suggestedRooms = $stmt_suggest->get_result();
}
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="mt-4">
    <h2 class="mb-3">Rooms in <?= htmlspecialchars($hotel['name']) ?></h2>

    <!-- Filter Form -->
    <form method="GET" class="card p-3 mb-4 shadow-sm">
        <input type="hidden" name="hotel_id" value="<?= (int)$hotel_id ?>">

        <div class="row">
            <div class="col-md-4">
                <label>Max Price</label>
                <input
                    type="number"
                    name="price"
                    value="<?= htmlspecialchars($price) ?>"
                    class="form-control"
                    placeholder="Enter price"
                >
            </div>

            <div class="col-md-6">
                <label>Location</label>
                <input
                    type="text"
                    name="location"
                    value="<?= htmlspecialchars($location) ?>"
                    class="form-control"
                    placeholder="Enter city or area"
                >
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
            </div>
        </div>
    </form>

    <!-- Room Cards -->
    <div class="row">
        <?php if ($rooms->num_rows > 0): ?>
            <?php while ($r = $rooms->fetch_assoc()): ?>
                <?php
                    $imgFile = $r['image'] ?? '';
                    $imgDiskPath = __DIR__ . "/../uploads/rooms/" . $imgFile;

                    if (!empty($imgFile) && file_exists($imgDiskPath)) {
                        $img = "../uploads/rooms/" . $imgFile;
                    } else {
                        $img = "../assets/images/no-image.png";
                    }
                ?>

                <div class="col-md-4">
                    <div class="card mb-4 shadow-sm h-100">
                        <img
                            src="<?= htmlspecialchars($img) ?>"
                            class="card-img-top"
                            alt="Room Image"
                            style="height:220px; object-fit:cover;"
                        >

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">
                                <?= htmlspecialchars($r['room_type'] ?? 'Room') ?>
                            </h5>

                            <p class="mb-1"><strong>Category:</strong> <?= htmlspecialchars($r['room_category'] ?? '-') ?></p>
                            <p class="mb-1"><strong>Price:</strong> Rs. <?= number_format((float)$r['price'], 2) ?></p>
                            <p class="mb-1"><strong>Status:</strong> <?= htmlspecialchars($r['status']) ?></p>

                            <p class="card-text">
                                <?= !empty($r['description'])
                                    ? htmlspecialchars($r['description'])
                                    : 'No description available'; ?>
                            </p>

                            <div class="mt-auto">
                                <?php if (($r['status'] ?? '') === 'available'): ?>
                                    <a href="booking.php?room_id=<?= (int)$r['id'] ?>" class="btn btn-primary w-100">Book This Room</a>
                                <?php else: ?>
                                    <span class="badge bg-danger w-100 p-2">Booked</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning">
                    No rooms match your filter in <?= htmlspecialchars($hotel['name']) ?>.
                </div>
            </div>

            <?php if ($suggestedRooms && $suggestedRooms->num_rows > 0): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        But we found rooms in other hotels matching your criteria:
                    </div>
                </div>

                <?php while ($sr = $suggestedRooms->fetch_assoc()): ?>
                    <?php
                        $sImgFile = $sr['image'] ?? '';
                        $sImgDiskPath = __DIR__ . "/../uploads/rooms/" . $sImgFile;

                        if (!empty($sImgFile) && file_exists($sImgDiskPath)) {
                            $sImg = "../uploads/rooms/" . $sImgFile;
                        } else {
                            $sImg = "../assets/images/no-image.png";
                        }
                    ?>

                    <div class="col-md-4">
                        <div class="card mb-4 shadow-sm h-100">
                            <img
                                src="<?= htmlspecialchars($sImg) ?>"
                                class="card-img-top"
                                alt="Room Image"
                                style="height:220px; object-fit:cover;"
                            >

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <?= htmlspecialchars($sr['room_type'] ?? 'Room') ?>
                                </h5>

                                <p class="mb-1"><strong>Hotel:</strong> <?= htmlspecialchars($sr['hotel_name']) ?></p>
                                <p class="mb-1"><strong>Location:</strong> <?= htmlspecialchars($sr['location']) ?></p>
                                <p class="mb-1"><strong>Category:</strong> <?= htmlspecialchars($sr['room_category'] ?? '-') ?></p>
                                <p class="mb-1"><strong>Price:</strong> Rs. <?= number_format((float)$sr['price'], 2) ?></p>
                                <p class="mb-1"><strong>Status:</strong> <?= htmlspecialchars($sr['status']) ?></p>

                                <p class="card-text">
                                    <?= !empty($sr['description'])
                                        ? htmlspecialchars($sr['description'])
                                        : 'No description available'; ?>
                                </p>

                                <div class="mt-auto">
                                    <?php if (($sr['status'] ?? '') === 'available'): ?>
                                        <a href="booking.php?room_id=<?= (int)$sr['id'] ?>" class="btn btn-primary w-100">Book This Room</a>
                                    <?php else: ?>
                                        <span class="badge bg-danger w-100 p-2">Booked</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Back Button -->
    <div class="mt-4">
        <a href="hotels.php" class="btn btn-secondary">Back</a>
    </div>
</div>

<?php
$stmt->close();
if ($suggestedRooms && isset($stmt_suggest)) {
    $stmt_suggest->close();
}
include '../includes/footer.php';
?>