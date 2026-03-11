<?php
include '../includes/db.php';
include '../includes/admin_check.php';

/* Page settings */
$pageClass = "bg-admin";
$title = "Manage Rooms";

$err = "";
$editRoom = null;
$selected_hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0;

/* ======================
   ADD ROOM
====================== */
if (isset($_POST['add'])) {

    $hotel_id      = (int)($_POST['hotel_id'] ?? 0);
    $room_type     = trim($_POST['room_type'] ?? '');
    $room_category = trim($_POST['room_category'] ?? '');
    $price         = (float)($_POST['price'] ?? 0);
    $desc          = trim($_POST['description'] ?? '');

    if ($hotel_id <= 0 || $room_type === '' || $room_category === '' || $price <= 0) {
        $err = "Please fill all required fields.";
    } else {

        $imageName = null;

        if (!empty($_FILES['image']['name'])) {
            $uploadDir = __DIR__ . "/../uploads/rooms/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $tmp  = $_FILES['image']['tmp_name'];
            $size = (int)($_FILES['image']['size'] ?? 0);

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                $err = "Only JPG, JPEG, PNG, WEBP images are allowed.";
            } elseif ($size > 2 * 1024 * 1024) {
                $err = "Image too large. Max 2MB.";
            } else {
                $imageName = "room_" . time() . "_" . rand(1000,9999) . "." . $ext;

                if (!move_uploaded_file($tmp, $uploadDir . $imageName)) {
                    $err = "Failed to upload room image.";
                }
            }
        }

        if ($err === "") {
            $stmt = $conn->prepare("
                INSERT INTO rooms (hotel_id, room_type, room_category, price, image, description, status)
                VALUES (?, ?, ?, ?, ?, ?, 'available')
            ");
            $stmt->bind_param("issdss", $hotel_id, $room_type, $room_category, $price, $imageName, $desc);
            $stmt->execute();
            $stmt->close();

            header("Location: rooms.php?success=1");
            exit;
        }
    }
}

/* ======================
   UPDATE ROOM
====================== */
if (isset($_POST['update'])) {

    $id            = (int)($_POST['id'] ?? 0);
    $hotel_id      = (int)($_POST['hotel_id'] ?? 0);
    $room_type     = trim($_POST['room_type'] ?? '');
    $room_category = trim($_POST['room_category'] ?? '');
    $price         = (float)($_POST['price'] ?? 0);
    $desc          = trim($_POST['description'] ?? '');
    $old_image     = trim($_POST['old_image'] ?? '');

    if ($id <= 0 || $hotel_id <= 0 || $room_type === '' || $room_category === '' || $price <= 0) {
        $err = "Please fill all required fields.";
    } else {

        $imageName = $old_image;

        if (!empty($_FILES['image']['name'])) {
            $uploadDir = __DIR__ . "/../uploads/rooms/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $tmp  = $_FILES['image']['tmp_name'];
            $size = (int)($_FILES['image']['size'] ?? 0);

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                $err = "Only JPG, JPEG, PNG, WEBP images are allowed.";
            } elseif ($size > 2 * 1024 * 1024) {
                $err = "Image too large. Max 2MB.";
            } else {
                $imageName = "room_" . time() . "_" . rand(1000,9999) . "." . $ext;

                if (move_uploaded_file($tmp, $uploadDir . $imageName)) {
                    if (!empty($old_image)) {
                        $oldPath = $uploadDir . $old_image;
                        if (file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                } else {
                    $err = "Failed to upload room image.";
                }
            }
        }

        if ($err === "") {
            $stmt = $conn->prepare("
                UPDATE rooms
                SET hotel_id=?, room_type=?, room_category=?, price=?, image=?, description=?
                WHERE id=?
            ");
            $stmt->bind_param("issdssi", $hotel_id, $room_type, $room_category, $price, $imageName, $desc, $id);
            $stmt->execute();
            $stmt->close();

            header("Location: rooms.php?updated=1");
            exit;
        }
    }
}

/* ======================
   DELETE ROOM
====================== */
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $imgQ = $conn->prepare("SELECT image FROM rooms WHERE id=? LIMIT 1");
    $imgQ->bind_param("i", $id);
    $imgQ->execute();
    $imgRes = $imgQ->get_result()->fetch_assoc();
    $imgQ->close();

    if (!empty($imgRes['image'])) {
        $path = __DIR__ . "/../uploads/rooms/" . $imgRes['image'];
        if (file_exists($path)) {
            unlink($path);
        }
    }

    $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: rooms.php?deleted=1");
    exit;
}

/* ======================
   FETCH ROOM FOR EDIT
====================== */
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editRoom = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* ======================
   FETCH ROOMS
====================== */
$rooms = $conn->query("
    SELECT r.*, h.name AS hotel_name
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.id
    ORDER BY r.id ASC
");

/* ======================
   FETCH HOTELS
====================== */
$hotels = $conn->query("SELECT * FROM hotels ORDER BY name ASC");

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="mt-4">

    <h2>Manage Rooms</h2>

    <?php if ($err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Room added successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Room updated successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger">Room deleted successfully!</div>
    <?php endif; ?>

    <form method="POST" class="card p-3 mb-4" enctype="multipart/form-data" id="room-form">
        <h4><?= $editRoom ? 'Edit Room' : 'Add New Room' ?></h4>

        <input type="hidden" name="id" value="<?= htmlspecialchars($editRoom['id'] ?? '') ?>">
        <input type="hidden" name="old_image" value="<?= htmlspecialchars($editRoom['image'] ?? '') ?>">

        <select name="hotel_id" class="form-control mb-2" required>
            <option value="">Select Hotel</option>
            <?php
            mysqli_data_seek($hotels, 0);
            while ($h = $hotels->fetch_assoc()):
            ?>
                <option value="<?= (int)$h['id'] ?>"
                    <?= (
                        (isset($editRoom['hotel_id']) && $editRoom['hotel_id'] == $h['id']) ||
                        (!isset($editRoom['hotel_id']) && $selected_hotel_id == $h['id'])
                    ) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($h['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="room_type" class="form-control mb-2" required>
            <option value="">Select Room Type</option>
            <option value="A/C" <?= (($editRoom['room_type'] ?? '') === 'A/C') ? 'selected' : '' ?>>A/C</option>
            <option value="Non A/C" <?= (($editRoom['room_type'] ?? '') === 'Non A/C') ? 'selected' : '' ?>>Non A/C</option>
        </select>

        <select name="room_category" class="form-control mb-2" required>
            <option value="">Select Room Category</option>
            <option value="Single" <?= (($editRoom['room_category'] ?? '') === 'Single') ? 'selected' : '' ?>>Single</option>
            <option value="Double" <?= (($editRoom['room_category'] ?? '') === 'Double') ? 'selected' : '' ?>>Double</option>
            <option value="Family" <?= (($editRoom['room_category'] ?? '') === 'Family') ? 'selected' : '' ?>>Family</option>
            <option value="Suite" <?= (($editRoom['room_category'] ?? '') === 'Suite') ? 'selected' : '' ?>>Suite</option>
        </select>

        <textarea name="description" class="form-control mb-2" rows="3"
            placeholder="Room description (optional)"><?= htmlspecialchars($editRoom['description'] ?? '') ?></textarea>

        <div class="input-group mb-2">
            <span class="input-group-text">Rs</span>
            <input type="number" step="0.01" name="price" class="form-control"
                   placeholder="Price per day" required
                   value="<?= htmlspecialchars($editRoom['price'] ?? '') ?>">
        </div>

        <?php
            $editImgFile = $editRoom['image'] ?? '';
            $editImgDiskPath = __DIR__ . "/../uploads/rooms/" . $editImgFile;
        ?>
        <?php if (!empty($editImgFile) && file_exists($editImgDiskPath)): ?>
            <div class="mb-2">
                <img src="../uploads/rooms/<?= htmlspecialchars($editImgFile) ?>"
                     alt="Room Image"
                     style="width:120px;height:80px;object-fit:cover;border-radius:8px;">
            </div>
        <?php endif; ?>

        <label class="form-label">Room Image (jpg/png/webp)</label>
        <input type="file" name="image" class="form-control mb-2" accept=".jpg,.jpeg,.png,.webp">

        <?php if ($editRoom): ?>
            <button name="update" class="btn btn-success mt-2">Update Room</button>
            <a href="rooms.php" class="btn btn-secondary mt-2">Cancel</a>
        <?php else: ?>
            <button name="add" class="btn btn-primary mt-2">Add Room</button>
        <?php endif; ?>
    </form>

    <h4>Existing Rooms</h4>

    <table class="table table-bordered bg-white">
        <thead>
            <tr>
                <th>ID</th>
                <th>Hotel</th>
                <th>Room Type</th>
                <th>Category</th>
                <th>Price</th>
                <th>Image</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($r = $rooms->fetch_assoc()): ?>
            <?php
                $imgFile = $r['image'] ?? '';
                $imgDiskPath = __DIR__ . "/../uploads/rooms/" . $imgFile;

                if (!empty($imgFile) && file_exists($imgDiskPath)) {
                    $img = "../uploads/rooms/" . $imgFile;
                } else {
                    $img = "../assets/images/room-default.jpg";
                }
            ?>
            <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><?= htmlspecialchars($r['hotel_name']) ?></td>
                <td><?= htmlspecialchars($r['room_type']) ?></td>
                <td><?= htmlspecialchars($r['room_category']) ?></td>
                <td>Rs <?= number_format((float)$r['price'], 0) ?></td>
                <td>
                    <img src="<?= htmlspecialchars($img) ?>"
                         alt="Room Image"
                         style="width:80px;height:55px;object-fit:cover;border-radius:8px;">
                </td>
                <td><?= htmlspecialchars($r['status']) ?></td>
                <td>
                    <a href="rooms.php?edit=<?= (int)$r['id'] ?>#room-form" class="btn btn-warning btn-sm">Edit</a>

                    <a href="rooms.php?delete=<?= (int)$r['id'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete this room?')">
                        Delete
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

</div>

<?php include '../includes/footer.php'; ?>