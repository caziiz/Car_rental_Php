<?php
// Staff page: approve, reject and return bookings, with search and filter
require 'header.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $action = $_POST['action'];
    $stmt = $conn->prepare('SELECT vehicle_id, status FROM rentals WHERE rental_id = ?');
    $stmt->execute([$id]);
    $rental = $stmt->get_result()->fetch_assoc();
    $newStatus = '';

    if ($rental && $action === 'approve' && $rental['status'] === 'Pending') {
        // Only succeeds if the car is still free
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'Rented' WHERE vehicle_id = ? AND status = 'Available'");
        $stmt->execute([$rental['vehicle_id']]);
        if ($stmt->affected_rows) $newStatus = 'Active';
        else $message = 'This car is no longer available.';
    } elseif ($rental && $action === 'reject' && $rental['status'] === 'Pending') {
        $newStatus = 'Rejected';
    } elseif ($rental && $action === 'return' && $rental['status'] === 'Active') {
        $conn->prepare("UPDATE vehicles SET status = 'Available' WHERE vehicle_id = ?")->execute([$rental['vehicle_id']]);
        $conn->prepare('UPDATE rentals SET actual_end_date = CURDATE() WHERE rental_id = ?')->execute([$id]);
        $newStatus = 'Returned';
    }
    if ($newStatus) {
        $stmt = $conn->prepare('UPDATE rentals SET status = ?, user_id = ? WHERE rental_id = ?');
        $stmt->execute([$newStatus, $_SESSION['user_id'], $id]);
        $message = "Booking #$id is now $newStatus.";
    }
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$like = "%$search%";
$stmt = $conn->prepare("SELECT r.*, c.full_name, c.phone, v.make, v.model, v.year, v.category, v.image, d.name AS district FROM rentals r
    JOIN customers c ON c.customer_id = r.customer_id
    JOIN vehicles v ON v.vehicle_id = r.vehicle_id
    LEFT JOIN districts d ON d.district_id = r.district_id
    WHERE (c.full_name LIKE ? OR v.model LIKE ?) AND (? = '' OR r.status = ?)
    ORDER BY r.rental_id DESC");
$stmt->execute([$like, $like, $status, $status]);
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$buttons = ['Pending' => ['approve' => 'success', 'reject' => 'danger'], 'Active' => ['return' => 'primary']];
?>
<?php
// Count the bookings in each status
$counts = array_column($conn->query('SELECT status, COUNT(*) AS total FROM rentals GROUP BY status')
    ->fetch_all(MYSQLI_ASSOC), 'total', 'status');
?>
<div class="dash-head">
    <div>
        <h1>Rentals</h1>
        <p><?= array_sum($counts) ?> bookings in total</p>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>

<div class="stats">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Active' => 'Active',
                    'Returned' => 'Returned', 'Rejected' => 'Rejected'] as $value => $label): ?>
        <a href="rentals.php?status=<?= $value ?>" class="panel stat <?= $status === $value ? 'on' : '' ?>">
            <span><?= $label ?></span>
            <strong><?= $value === '' ? array_sum($counts) : ($counts[$value] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<form class="d-flex gap-2 mb-3">
    <input name="search" class="form-control" placeholder="Search customer or model" value="<?= htmlspecialchars($search) ?>">
    <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
    <button class="btn btn-primary">Search</button>
</form>

<?php $colors = ['Pending' => 'bg-warning text-dark', 'Active' => 'bg-success',
                 'Returned' => 'bg-secondary', 'Rejected' => 'bg-danger']; ?>

<?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3 overflow-hidden">
        <div class="row g-0">
            <?php if ($r['image'] && file_exists($r['image'])): ?>
                <div class="col-md-4">
                    <img src="<?= htmlspecialchars($r['image']) ?>" class="w-100 h-100 booking-photo" alt="Car photo">
                </div>
            <?php endif; ?>
            <div class="col-md">
                <div class="card-body">
                    <span class="badge float-end fs-6 <?= $colors[$r['status']] ?>"><?= $r['status'] ?></span>
                    <h2 class="h4"><?= htmlspecialchars($r['make'] . ' ' . $r['model']) ?></h2>
                    <p class="text-secondary"><?= $r['category'] ?> · <?= $r['year'] ?> · Booking #<?= $r['rental_id'] ?></p>
                    <p class="mb-1"><strong>Customer:</strong> <?= htmlspecialchars($r['full_name']) ?> (<?= htmlspecialchars($r['phone']) ?>)</p>
                    <p class="mb-1"><strong>Dates:</strong> <?= $r['start_date'] ?> to <?= $r['expected_end_date'] ?></p>
                    <p class="mb-1"><strong>Deliver to:</strong> <?= htmlspecialchars($r['district'] . ', ' . $r['delivery_address']) ?></p>
                    <p class="mb-2"><strong>Delivery fee:</strong> $<?= $r['delivery_fee'] ?></p>
                    <p class="fs-4 fw-bold text-primary">Total: $<?= $r['total_amount'] ?></p>
                    <?php foreach ($buttons[$r['status']] ?? [] as $action => $color): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="id" value="<?= $r['rental_id'] ?>">
                            <button name="action" value="<?= $action ?>" class="btn btn-<?= $color ?>"><?= ucfirst($action) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$rows): ?>
    <div class="alert alert-info">No rentals found.</div>
<?php endif; ?>
<?php require 'footer.php'; ?>