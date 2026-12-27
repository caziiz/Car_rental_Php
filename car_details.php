<?php
// Car details and booking with delivery
ob_start();
require 'header.php';
date_default_timezone_set('Africa/Mogadishu');
const PRICE_PER_KM = 2;

$carId = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM vehicles WHERE vehicle_id = ? AND status = 'Available'");
$stmt->execute([$carId]);
$car = $stmt->get_result()->fetch_assoc();

$districts = $conn->query('SELECT * FROM districts ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$errors = [];
$quote = null;
$start = $_POST['start_date'] ?? date('Y-m-d');
$end = $_POST['end_date'] ?? date('Y-m-d', strtotime('+1 day'));
$districtId = (int) ($_POST['district_id'] ?? 0);
$address = trim($_POST['address'] ?? '');

if ($car && $_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'Customer') {
    $stmt = $conn->prepare('SELECT * FROM customers WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $customer = $stmt->get_result()->fetch_assoc();

    $district = null;
    foreach ($districts as $d) {
        if ($d['district_id'] == $districtId) $district = $d;
    }

    // Validation
    $from = DateTime::createFromFormat('!Y-m-d', $start);
    $to = DateTime::createFromFormat('!Y-m-d', $end);
    if (!$customer || $customer['is_blacklisted']) $errors[] = 'You cannot book. Please contact the office.';
    if (!$from || !$to || $start < date('Y-m-d') || $end < $start) {
        $errors[] = 'Choose a start date from today and a return date after it.';
    } elseif ($from->diff($to)->days > 30) {
        $errors[] = 'You can book up to 30 days.';
    }
    if (!$district) $errors[] = 'Choose your district.';
    if (!preg_match('/^[\p{L}0-9 ,.\-]{5,255}$/u', $address)) {
        $errors[] = 'Describe your location (at least 5 characters, no symbols).';
    }

    // Price is always calculated on the server
    if (!$errors) {
        $days = max(1, $from->diff($to)->days);
        $fee = $district['distance_km'] * PRICE_PER_KM;
        $total = $days * $car['daily_rate'] + $fee;
        $quote = compact('days', 'fee', 'total') + ['km' => $district['distance_km']];

        if (isset($_POST['confirm'])) {
            $stmt = $conn->prepare("SELECT rental_id FROM rentals WHERE customer_id = ? AND vehicle_id = ? AND status = 'Pending'");
            $stmt->execute([$customer['customer_id'], $carId]);
            if ($stmt->get_result()->num_rows) {
                $errors[] = 'You already have a pending booking for this car.';
            } else {
                $stmt = $conn->prepare("INSERT INTO rentals (customer_id, vehicle_id, start_date, expected_end_date,
                    daily_rate, total_amount, status, district_id, delivery_address, delivery_fee)
                    VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?)");
                $stmt->execute([$customer['customer_id'], $carId, $start, $end, $car['daily_rate'], $total,
                    $districtId, $address, $fee]);
                header('Location: my_bookings.php');
                exit;
            }
        }
    }
}
?>
<?php if (!$car): ?>
    <div class="alert alert-warning">This car is not available. <a href="cars.php">Back to cars</a></div>
<?php else: ?>
    <div class="page-header"><h1 class="h3 mb-0"><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h1></div>
    <div class="card border-0 shadow-sm p-4" style="max-width: 700px;">
        <?php if ($car['image'] && file_exists($car['image'])): ?>
            <img src="<?= htmlspecialchars($car['image']) ?>" class="img-fluid rounded mb-3" alt="Car photo">
        <?php endif; ?>
        <p><?= $car['category'] ?> · <?= $car['year'] ?> · <?= number_format($car['mileage']) ?> km</p>
        <p class="fs-4 fw-bold text-primary">$<?= $car['daily_rate'] ?> per day</p>
        <p><?= nl2br(htmlspecialchars($car['description'] ?? '')) ?></p>

        <h2 class="h5 mt-3">Book this car (delivery $<?= PRICE_PER_KM ?> per km)</h2>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endforeach; ?>
        <form method="post" class="row g-3">
            <div class="col-md-6"><label class="form-label">Start date</label>
                <input type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($start) ?>" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Return date</label>
                <input type="date" name="end_date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($end) ?>" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">District</label>
                <select name="district_id" class="form-select" required>
                    <option value="">Choose</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= $d['district_id'] ?>" <?= $d['district_id'] == $districtId ? 'selected' : '' ?>><?= $d['name'] ?> (<?= $d['distance_km'] ?> km)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-6"><label class="form-label">Exact location / landmark</label>
                <input name="address" value="<?= htmlspecialchars($address) ?>" class="form-control" required></div>

            <?php if ($quote): ?>
                <div class="col-12"><div class="alert alert-info mb-0">
                    <?= $quote['days'] ?> day(s) x $<?= $car['daily_rate'] ?><br>
                    Delivery: <?= $quote['km'] ?> km x $<?= PRICE_PER_KM ?> = $<?= number_format($quote['fee'], 2) ?><br>
                    <strong>Total: $<?= number_format($quote['total'], 2) ?></strong>
                </div></div>
            <?php endif; ?>
            <div class="col-12">
                <button name="calculate" class="btn btn-primary">Calculate price</button>
                <?php if ($quote): ?><button name="confirm" class="btn btn-success">Confirm booking</button><?php endif; ?>
                <a href="cars.php" class="btn btn-secondary">Back</a>
            </div>
        </form>
    </div>
<?php endif; ?>
<?php require 'footer.php'; ?>