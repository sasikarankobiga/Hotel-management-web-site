<?php
include '../includes/auth_check.php';
include '../includes/db.php';
include '../includes/header.php';

$pageClass = "bg-user";
$hotels = $conn->query("SELECT * FROM hotels ORDER BY id DESC");
?>

<link rel="stylesheet" href="../assets/css/style.css">

<div class="container mt-4">
    <h2 class="mb-4">Available Hotels</h2>

    <div class="row">
        <?php if ($hotels->num_rows == 0): ?>
            <div class="alert alert-warning">No hotels available.</div>
        <?php endif; ?>

        <?php while ($h = $hotels->fetch_assoc()): ?>
        <div class="col-md-4">
            <div class="card mb-4 shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?= htmlspecialchars($h['name']) ?></h5>
                    <p class="card-text"><strong>Location:</strong> <?= htmlspecialchars($h['location']) ?></p>
                    <p class="card-text"><?= htmlspecialchars($h['description']) ?></p>
                    
                    <a href="/hotel_management/user/rooms.php?hotel_id=<?= $h['id'] ?>" class="btn btn-primary mt-auto w-100">
                        View Rooms
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>