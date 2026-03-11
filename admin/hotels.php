<?php
include '../includes/db.php';
include '../includes/admin_check.php';

/* Page settings */
$pageClass = "bg-admin";
$title = "Manage Hotels";

// ======================
// ADD HOTEL
// ======================
if (isset($_POST['add'])) {

    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("INSERT INTO hotels (name, location, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $location, $description);
    $stmt->execute();
    $stmt->close();

    header("Location: hotels.php?success=1");
    exit;
}

// ======================
// UPDATE HOTEL
// ======================
if (isset($_POST['update'])) {

    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("UPDATE hotels SET name=?, location=?, description=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $location, $description, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: hotels.php?updated=1");
    exit;
}

// ======================
// DELETE HOTEL
// ======================
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM hotels WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: hotels.php?deleted=1");
    exit;
}

// ======================
// FETCH HOTEL FOR EDIT
// ======================
$editHotel = null;

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM hotels WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editHotel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ======================
// FETCH HOTELS
// ======================
$hotels = $conn->query("SELECT * FROM hotels ORDER BY id ASC");

include '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="mt-4">
    <h2>Manage Hotels</h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Hotel added successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Hotel updated successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger">Hotel deleted successfully!</div>
    <?php endif; ?>

    <form method="POST" class="card p-3 mb-3">
        <h4><?= $editHotel ? "Edit Hotel" : "Add New Hotel" ?></h4>

        <input type="hidden" name="id" value="<?= htmlspecialchars($editHotel['id'] ?? '') ?>">

        <input type="text"
               name="name"
               class="form-control mb-2"
               placeholder="Hotel Name"
               value="<?= htmlspecialchars($editHotel['name'] ?? '') ?>"
               required>

        <input type="text"
               name="location"
               class="form-control mb-2"
               placeholder="Location"
               value="<?= htmlspecialchars($editHotel['location'] ?? '') ?>"
               required>

        <textarea name="description"
                  class="form-control mb-2"
                  placeholder="Description"><?= htmlspecialchars($editHotel['description'] ?? '') ?></textarea>

        <?php if ($editHotel): ?>
            <button name="update" class="btn btn-success mt-2">Update Hotel</button>
            <a href="hotels.php" class="btn btn-secondary mt-2">Cancel</a>
        <?php else: ?>
            <button name="add" class="btn btn-primary mt-2">Add Hotel</button>
        <?php endif; ?>
    </form>

    <h4>Existing Hotels</h4>

    <table class="table table-bordered bg-white">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Location</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($h = $hotels->fetch_assoc()): ?>
                <tr>
                    <td><?= (int)$h['id'] ?></td>
                    <td><?= htmlspecialchars($h['name']) ?></td>
                    <td><?= htmlspecialchars($h['location']) ?></td>
                    <td>
                        <a href="rooms.php?hotel_id=<?= (int)$h['id'] ?>" class="btn btn-success btn-sm">
                            Add Rooms
                        </a>

                        <a href="hotels.php?edit=<?= (int)$h['id'] ?>" class="btn btn-warning btn-sm">
                            Edit
                        </a>

                        <a href="hotels.php?delete=<?= (int)$h['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this hotel?')">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>