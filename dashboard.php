<?php
// Dashboard: key numbers read from the database
require 'header.php';

// Run a query that returns a single number
function getValue($conn, $sql) {
    return $conn->query($sql)->fetch_row()[0];
}

$cards = [
    'Total Vehicles' => getValue($conn, 'SELECT COUNT(*) FROM vehicles'),
    'Customers'      => getValue($conn, 'SELECT COUNT(*) FROM customers'),
    'Active Rentals' => getValue($conn, "SELECT COUNT(*) FROM rentals WHERE status = 'Active'"),
    'Revenue'        => '$' . getValue($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Completed'"),
];
$total = $cards['Total Vehicles'];
?>
<div class="page-header">
    <h1 class="h3 mb-0">Dashboard</h1>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as $label => $value): ?>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <small class="text-secondary"><?= $label ?></small>
                <span class="fs-2 fw-bold text-primary"><?= $value ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm p-4">
    <h2 class="h5">Vehicle Status</h2>
    <?php foreach (['Available' => 'bg-success', 'Rented' => 'bg-primary', 'Maintenance' => 'bg-warning'] as $status => $color):
        $count   = getValue($conn, "SELECT COUNT(*) FROM vehicles WHERE status = '$status'");
        $percent = $total > 0 ? round($count / $total * 100) : 0;
    ?>
        <div class="mt-3"><?= $status ?>: <?= $count ?></div>
        <div class="progress"><div class="progress-bar <?= $color ?>" style="width: <?= $percent ?>%"></div></div>
    <?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>