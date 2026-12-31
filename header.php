<?php
// Top part of every private page: login check + sidebar
session_start();
require 'db.php';

// Log out after 15 minutes without activity
if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 900) {
    session_unset();
    session_destroy();
    header('Location: login.php?expired=1');
    exit;
}
$_SESSION['last_active'] = time();

// Only the newest login of an account stays signed in
$stmt = $conn->prepare('SELECT session_id FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
if (($stmt->get_result()->fetch_assoc()['session_id'] ?? '') !== session_id()) {
    session_unset();
    session_destroy();
    header('Location: login.php?other=1');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current = basename($_SERVER['PHP_SELF'], '.php');

// Menu and allowed pages depend on the role
if ($_SESSION['role'] === 'Customer') {
    $menu = ['cars' => 'Available Cars', 'my_bookings' => 'My Bookings', 'account' => 'My Account'];
    if (!in_array($current, ['cars', 'car_details', 'my_bookings', 'account', 'password'])) {
        header('Location: cars.php');
        exit;
    }
} else {
    $menu = ['dashboard' => 'Dashboard'];
    if ($_SESSION['role'] === 'Admin') {
        $menu['users'] = 'Users';
    }
    $menu += ['vehicles' => 'Vehicles', 'customers' => 'Customers',
              'rentals' => 'Rentals', 'payments' => 'Payments', 'reports' => 'Reports', 'account' => 'My Account'];
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= ($_COOKIE['theme'] ?? '') === 'dark' ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= ucfirst($current) ?> | Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<aside class="sidebar">
    <h2>Car Rental System</h2>
    <nav>
        <?php foreach ($menu as $file => $label): ?>
            <a href="<?= $file ?>.php" class="<?= $current === $file ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <p class="mt-3 mb-2"><?= htmlspecialchars($_SESSION['full_name']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)</p>
    <a href="theme.php?back=<?= urlencode($current . '.php?' . ($_SERVER['QUERY_STRING'] ?? '')) ?>" class="btn btn-outline-light btn-sm w-100 mb-2">
        <?= ($_COOKIE['theme'] ?? '') === 'dark' ? '☀️ Light mode' : '🌙 Dark mode' ?>
    </a>
    <a href="logout.php" class="btn btn-danger btn-sm w-100">Logout</a>
</aside>
<main class="content">