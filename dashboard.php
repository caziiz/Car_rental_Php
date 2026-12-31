<?php
// Dashboard: live numbers from the database
require 'header.php';

// Run a query and return all rows
function getRows($conn, $sql) {
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}
// Run a query and return one value
function getValue($conn, $sql) {
    return $conn->query($sql)->fetch_row()[0];
}

$total   = getValue($conn, 'SELECT COUNT(*) FROM vehicles');
$rented  = getValue($conn, "SELECT COUNT(*) FROM vehicles WHERE status = 'Rented'");
$service = getValue($conn, "SELECT COUNT(*) FROM vehicles WHERE status = 'Maintenance'");
$revenue = getValue($conn, "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Completed'");

// Each card links to its page
$cards = [
    ['Revenue', '$' . number_format($revenue, 2), 'payments.php'],
    ['Pending bookings', getValue($conn, "SELECT COUNT(*) FROM rentals WHERE status = 'Pending'"), 'rentals.php?status=Pending'],
    ['Payments to confirm', getValue($conn, "SELECT COUNT(*) FROM payments WHERE status = 'Pending'"), 'payments.php?status=Pending'],
    ['Active rentals', getValue($conn, "SELECT COUNT(*) FROM rentals WHERE status = 'Active'"), 'rentals.php?status=Active'],
];

// Revenue for the last 6 months
$sums = array_column(getRows($conn, "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS m, SUM(amount) AS s
    FROM payments WHERE status = 'Completed' GROUP BY m"), 's', 'm');
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $time = strtotime(date('Y-m-01') . " -$i months");
    $months[date('M', $time)] = $sums[date('Y-m', $time)] ?? 0;
}
$highest = max(1, max($months));

// Sizes of the fleet ring
$rentedPct  = $total ? $rented / $total * 100 : 0;
$servicePct = $total ? $service / $total * 100 : 0;
$split = $rentedPct + $servicePct;

$recent = getRows($conn, 'SELECT c.full_name, v.make, v.model, r.start_date, r.total_amount, r.status
    FROM rentals r JOIN customers c ON c.customer_id = r.customer_id
    JOIN vehicles v ON v.vehicle_id = r.vehicle_id ORDER BY r.rental_id DESC LIMIT 5');
$colors = ['Pending' => 'bg-warning text-dark', 'Active' => 'bg-success', 'Returned' => 'bg-secondary', 'Rejected' => 'bg-danger'];
?>
<div class="dash-head">
    <div>
        <h1>Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
        <p><?= date('l, j F Y') ?></p>
    </div>
    <a href="vehicle_form.php" class="btn btn-primary">Add vehicle</a>
</div>

<div class="stats">
    <?php foreach ($cards as [$label, $value, $link]): ?>
        <a href="<?= $link ?>" class="panel stat">
            <span><?= $label ?></span>
            <strong><?= $value ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<div class="dash-row">
    <section class="panel">
        <h2>Revenue, last 6 months</h2>
        <div class="bars">
            <?php foreach ($months as $month => $sum): ?>
                <div class="bar">
                    <small>$<?= number_format($sum) ?></small>
                    <i style="height: <?= round($sum / $highest * 150) ?>px"></i>
                    <span><?= $month ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2>Fleet</h2>
        <div class="ring" style="background: conic-gradient(#2563eb 0 <?= $rentedPct ?>%, #f59e0b 0 <?= $split ?>%, #10b981 0)">
            <div><strong><?= $total ?></strong><span>cars</span></div>
        </div>
        <ul class="legend">
            <li><b style="background:#10b981"></b>Available <em><?= $total - $rented - $service ?></em></li>
            <li><b style="background:#2563eb"></b>Rented <em><?= $rented ?></em></li>
            <li><b style="background:#f59e0b"></b>Maintenance <em><?= $service ?></em></li>
        </ul>
    </section>
</div>

<section class="panel">
    <h2>Recent bookings</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <tr><th>Customer</th><th>Car</th><th>Start</th><th>Total</th><th>Status</th></tr>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['full_name']) ?></td>
                    <td><?= htmlspecialchars($r['make'] . ' ' . $r['model']) ?></td>
                    <td><?= $r['start_date'] ?></td>
                    <td>$<?= number_format($r['total_amount'], 2) ?></td>
                    <td><span class="badge <?= $colors[$r['status']] ?>"><?= $r['status'] ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="5">No bookings yet.</td></tr><?php endif; ?>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>