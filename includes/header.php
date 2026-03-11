<?php
if (session_status() === PHP_SESSION_NONE) session_start();

/* Set your project base folder */
$base_url = '/hotel_management'; // change to your project folder

/* Allow pages to override these */
$title = $title ?? "Hotel Management";
$cssPath = $cssPath ?? ($base_url . "/assets/css/style.css");

/* pageClass will control background image per page */
$pageClass = $pageClass ?? "";

require_once __DIR__ . '/db.php';

/* Do not wrap home page */
$isHome = ($pageClass === 'bg-home');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>

    <link rel="stylesheet" href="<?= htmlspecialchars($cssPath) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="<?= htmlspecialchars($pageClass) ?>">

<nav class="navbar navbar-expand-lg navbar-dark luxury-navbar">
    <div class="container">
        <a class="navbar-brand text-white" href="<?= $base_url ?>/index.php">Find Book Relax</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                        $dashboard_link = '/user/index.php';
                        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                            $dashboard_link = '/admin/index.php';
                        }
                    ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url . $dashboard_link ?>">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>/auth/logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>/auth/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>/auth/register.php">Register</a>
                    </li>
                <?php endif; ?>
                
 <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
    <li class="nav-item">
        <a class="nav-link" href="<?= $base_url ?>/about.php">About</a>
    </li>
<?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if (!$isHome): ?>
    <div class="main-content">
        <div class="container">
<?php endif; ?>