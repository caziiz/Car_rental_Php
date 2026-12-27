<?php
// Customer page: available cars with photos, search and filter
require 'header.php';

$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$like     = "%$search%";

$stmt = $conn->prepare("SELECT * FROM vehicles
    WHERE status = 'Available' AND (make LIKE ? OR model LIKE ?)
    AND (? = '' OR category = ?) ORDER BY make, model");
$stmt->execute([$like, $like, $category, $category]);
$cars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<div class="page-header"><h1 class="h3 mb-0">Available Cars</h1></div>

<form class="row g-2 mb-3">
    <div class="col-md-7">
        <input name="search" class="form-control" placeholder="Search make or model" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-4">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            <?php foreach (['Economy', 'Standard', 'SUV', 'Luxury', 'Van'] as $c): ?>
                <option <?= $c === $category ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div>
</form>

<div class="row g-3">
    <?php foreach ($cars as $car): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm">
                <?php if ($car['image'] && file_exists($car['image'])): ?>
                    <img src="<?= htmlspecialchars($car['image']) ?>" class="card-img-top car-photo" alt="Car photo">
                <?php endif; ?>
                <div class="card-body">
                    <h2 class="h5"><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h2>
                    <p class="text-secondary"><?= $car['category'] ?> · <?= $car['year'] ?></p>
                    <p class="fw-bold text-primary">$<?= $car['daily_rate'] ?> per day</p>
                    <a href="car_details.php?id=<?= $car['vehicle_id'] ?>" class="btn btn-primary w-100">View details</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$cars): ?><p>No cars available.</p><?php endif; ?>
</div>
<?php require 'footer.php'; ?>