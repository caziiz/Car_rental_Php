<?php
// Customer page: only this customer's bookings
ob_start(); // lets us redirect after header.php has printed
require 'header.php';

$stmt = $conn->prepare('SELECT r.*, v.make, v.model, v.year, v.category, v.image, v.description, d.name AS district,
    (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.rental_id = r.rental_id AND p.status = \'Completed\') AS paid,
    (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.rental_id = r.rental_id AND p.status = \'Pending\') AS waiting
    FROM rentals r
    JOIN customers c ON c.customer_id = r.customer_id
    JOIN vehicles v ON v.vehicle_id = r.vehicle_id
    LEFT JOIN districts d ON d.district_id = r.district_id
    WHERE c.user_id = ? ORDER BY r.rental_id DESC');
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rentalId = (int) ($_POST['rental_id'] ?? 0);
    $amount = trim($_POST['amount'] ?? '');
    $method = $_POST['payment_method'] ?? '';
    $reference = trim($_POST['reference'] ?? '');

    // The booking must be one of this customer's own approved bookings
    $booking = null;
    foreach ($rows as $row) {
        if ($row['rental_id'] == $rentalId && in_array($row['status'], ['Active', 'Returned'])) $booking = $row;
    }
    $left = $booking ? round($booking['total_amount'] - $booking['paid'] - $booking['waiting'], 2) : 0;

    if (!$booking) {
        $error = 'You cannot pay for this booking.';
    } elseif (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $amount) || $amount <= 0 || $amount > $left) {
        $error = 'Enter an amount from 0.01 to ' . number_format($left, 2) . '.';
    } elseif (!in_array($method, ['Cash', 'Credit Card', 'Debit Card', 'Bank Transfer'], true)) {
        $error = 'Choose a payment method.';
    } elseif (!preg_match('/^[A-Za-z0-9 \-]{0,50}$/', $reference)) {
        $error = 'Reference may only use letters, numbers, spaces and -.';
    } else {
        $conn->prepare("INSERT INTO payments (rental_id, amount, payment_method, status, notes) VALUES (?, ?, ?, 'Pending', ?)")
             ->execute([$rentalId, $amount, $method, $reference]);
        header('Location: my_bookings.php');
        exit;
    }
}
?>
<div class="page-header"><h1 class="h3 mb-0">My Bookings</h1></div>
<?php $colors = ['Pending' => 'bg-warning text-dark', 'Active' => 'bg-success',
                 'Returned' => 'bg-secondary', 'Rejected' => 'bg-danger']; ?>

<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<?php foreach ($rows as $r):
    $left = round($r['total_amount'] - $r['paid'] - $r['waiting'], 2); ?>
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
                    <p class="text-secondary mb-1"><?= $r['category'] ?> · <?= $r['year'] ?></p>
                    <p><?= htmlspecialchars($r['description'] ?? '') ?></p>
                    <p class="mb-1"><strong>Dates:</strong> <?= $r['start_date'] ?> to <?= $r['expected_end_date'] ?></p>
                    <p class="mb-1"><strong>Deliver to:</strong> <?= htmlspecialchars($r['district'] . ', ' . $r['delivery_address']) ?></p>
                    <p class="mb-1"><strong>Price per day:</strong> $<?= $r['daily_rate'] ?></p>
                    <p class="mb-2"><strong>Delivery fee:</strong> $<?= $r['delivery_fee'] ?></p>
                    <p class="fs-4 fw-bold text-primary mb-0">Total: $<?= $r['total_amount'] ?></p>
                    <?php if (in_array($r['status'], ['Active', 'Returned'])): ?>
                        <p class="mb-0">Paid: $<?= $r['paid'] ?> · <strong>Balance: $<?= number_format($r['total_amount'] - $r['paid'], 2) ?></strong></p>
                        <?php if ($r['waiting'] > 0): ?>
                            <p class="text-warning-emphasis mb-0">$<?= $r['waiting'] ?> waiting for confirmation</p>
                        <?php endif; ?>
                        <?php if ($left > 0): ?>
                            <form method="post" class="row g-2 mt-2">
                                <input type="hidden" name="rental_id" value="<?= $r['rental_id'] ?>">
                                <div class="col-sm-3"><input type="number" name="amount" step="0.01" min="0.01" max="<?= $left ?>" placeholder="Amount" class="form-control" required></div>
                                <div class="col-sm-3"><select name="payment_method" class="form-select">
                                    <option>Cash</option><option>Credit Card</option><option>Debit Card</option><option>Bank Transfer</option>
                                </select></div>
                                <div class="col-sm-4"><input name="reference" maxlength="50" placeholder="Reference (optional)" class="form-control"></div>
                                <div class="col-sm-2"><button class="btn btn-success w-100">Pay</button></div>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$rows): ?>
    <div class="alert alert-info">No bookings yet. <a href="cars.php">Browse cars</a></div>
<?php endif; ?>
<?php require 'footer.php'; ?>