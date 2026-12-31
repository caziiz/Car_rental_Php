<?php
// Vehicles: list, search, filter and delete
require 'header.php';

$statuses   = ['Available', 'Rented', 'Maintenance'];
$categories = ['Economy', 'Standard', 'SUV', 'Luxury', 'Van'];
$message = '';

// Delete (runs only after the user confirms)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['delete_id'];
    try {
        $stmt = $conn->prepare('DELETE FROM vehicles WHERE vehicle_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $message = 'Vehicle deleted.';
    } catch (mysqli_sql_exception $e) {
        $message = 'This vehicle has rentals, so it cannot be deleted.';
    }
}

// Search and filter values from the address bar
$search   = trim($_GET['search'] ?? '');
$status   = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$like     = "%$search%";

// An empty filter means "show all"
$stmt = $conn->prepare("SELECT * FROM vehicles
    WHERE (make LIKE ? OR model LIKE ? OR license_plate LIKE ?)
    AND (? = '' OR status = ?)
    AND (? = '' OR category = ?)
    ORDER BY vehicle_id DESC");
$stmt->bind_param('sssssss', $like, $like, $like, $status, $status, $category, $category);
$stmt->execute();
$vehicles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$confirmId = (int) ($_GET['delete'] ?? 0);
?>
<?php
// Count the cars in each status
$counts = array_column($conn->query('SELECT status, COUNT(*) AS total FROM vehicles GROUP BY status')
    ->fetch_all(MYSQLI_ASSOC), 'total', 'status');
$colors = ['Available' => 'text-bg-success', 'Rented' => 'text-bg-primary', 'Maintenance' => 'text-bg-warning'];
?>
<div class="dash-head">
    <div>
        <h1>Vehicles</h1>
        <p><?= array_sum($counts) ?> cars in your fleet</p>
    </div>
    <a href="vehicle_form.php" class="btn btn-primary">Add vehicle</a>
</div>

<?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>
<?php if ($confirmId): ?>
    <form method="post" action="vehicles.php" class="alert alert-warning">
        Delete vehicle #<?= $confirmId ?>? This cannot be undone.
        <input type="hidden" name="delete_id" value="<?= $confirmId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="vehicles.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<div class="stats">
    <?php foreach (['' => 'All cars', 'Available' => 'Available', 'Rented' => 'Rented', 'Maintenance' => 'Maintenance'] as $value => $label): ?>
        <a href="vehicles.php?status=<?= $value ?>" class="panel stat <?= $status === $value ? 'on' : '' ?>">
            <span><?= $label ?></span>
            <strong><?= $value === '' ? array_sum($counts) : ($counts[$value] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <form class="d-flex flex-wrap gap-2 mb-3">
        <input name="search" class="form-control w-auto flex-grow-1" placeholder="Search make, model or plate" value="<?= htmlspecialchars($search) ?>">
        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
        <select name="category" class="form-select w-auto">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option <?= $c === $category ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <tr><th>Car</th><th>Plate</th><th>Category</th><th>Per day</th><th>Status</th><th class="text-end">Actions</th></tr>
            <?php foreach ($vehicles as $v): ?>
                <tr>
                    <td>
                        <div class="person">
                            <?php if ($v['image'] && file_exists($v['image'])): ?>
                                <img src="<?= htmlspecialchars($v['image']) ?>" class="thumb" alt="">
                            <?php else: ?>
                                <div class="thumb"></div>
                            <?php endif; ?>
                            <div>
                                <strong><?= htmlspecialchars($v['make'] . ' ' . $v['model']) ?></strong><br>
                                <small class="text-secondary"><?= $v['year'] ?>, <?= number_format($v['mileage']) ?> km</small>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($v['license_plate']) ?></td>
                    <td><?= $v['category'] ?></td>
                    <td class="fw-bold">$<?= number_format($v['daily_rate'], 2) ?></td>
                    <td><span class="badge rounded-pill <?= $colors[$v['status']] ?>"><?= $v['status'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="vehicle_form.php?id=<?= $v['vehicle_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <a href="vehicles.php?delete=<?= $v['vehicle_id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$vehicles): ?><tr><td colspan="6">No vehicles found.</td></tr><?php endif; ?>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>