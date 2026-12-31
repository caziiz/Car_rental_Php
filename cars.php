<?php
// Customer page: available cars with photos, search and category buttons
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
<div class="showroom-top">
  <div class="hero">
    <h1>Your car, delivered in Mogadishu</h1>
    <p>Choose a car, pick your dates and we bring it to your district.</p>
    <form class="search-bar">
        <input name="search" class="form-control form-control-lg" placeholder="Search make or model" value="<?= htmlspecialchars($search) ?>">
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        <button class="btn btn-primary btn-lg">Search</button>
    </form>
    <div class="chips">
        <?php foreach (['' => 'All', 'Economy' => 'Economy', 'Standard' => 'Standard',
                        'SUV' => 'SUV', 'Luxury' => 'Luxury', 'Van' => 'Van'] as $value => $label): ?>
            <a href="cars.php?<?= htmlspecialchars(http_build_query(['search' => $search, 'category' => $value])) ?>"
               class="<?= $category === $value ? 'on' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="car-grid">
    <?php foreach ($cars as $car): ?>
        <div class="car shadow-sm">
            <div class="photo">
                <?php if ($car['image'] && file_exists($car['image'])): ?>
                    <img src="<?= htmlspecialchars($car['image']) ?>" alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>">
                <?php endif; ?>
            </div>
            <div class="info">
                <h2><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h2>
<div class="specs">
    <span><?= $car['category'] ?></span>
    <span><?= $car['year'] ?></span>
    <span><?= number_format($car['mileage']) ?> km</span>
    <span>Delivery available</span>
</div>                <div class="d-flex justify-content-between align-items-center">
                    <div><span class="price">$<?= number_format($car['daily_rate']) ?></span> <span class="text-secondary">per day</span></div>
                    <a href="car_details.php?id=<?= $car['vehicle_id'] ?>" class="btn btn-primary">View and book</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (!$cars): ?>
    <p>No cars match your search. <a href="cars.php">Show all cars</a></p>
<?php endif; ?>
<?php require 'footer.php'; ?>