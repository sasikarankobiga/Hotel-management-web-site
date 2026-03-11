<link rel="stylesheet" href="../assets/css/style.css">
<?php
include '../includes/db.php';
include '../includes/admin_check.php';
include '../includes/header.php';

$pageClass = "bg-admin";

// Delete user
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM users WHERE id=$id AND role='user'");
}

// Search users by name/email
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM users WHERE role='user'";
if($search) {
    $search_safe = $conn->real_escape_string($search);
    $sql .= " AND (name LIKE '%$search_safe%' OR email LIKE '%$search_safe%')";
}
$sql .= " ORDER BY id DESC";

$users = $conn->query($sql);
?>

<div class="container mt-4">
    <h2>Manage Users</h2>

    <form method="GET" class="mb-3">
        <input type="text" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-primary btn-sm">Search</button>
    </form>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= $u['created_at'] ?></td>
                <td>
                    <a href="?delete=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure to delete this user?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>