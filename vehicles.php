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
<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="h3 mb-0">Vehicles</h1>
    <a href="vehicle_form.php" class="btn btn-light">Add Vehicle</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-info"><?= $message ?></div>
<?php endif; ?>

<?php if ($confirmId): ?>
    <form method="post" action="vehicles.php" class="alert alert-warning">
        Delete vehicle #<?= $confirmId ?>? This cannot be undone.
        <input type="hidden" name="delete_id" value="<?= $confirmId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="vehicles.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<form class="row g-2 mb-3">
    <div class="col-md-5">
        <input name="search" class="form-control" placeholder="Search make, model or plate" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option <?= $c === $category ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div>
</form>

<div class="card border-0 shadow-sm table-responsive">
    <table class="table table-hover align-middle mb-0">
        <tr><th>ID</th><th>Make</th><th>Model</th><th>Year</th><th>Plate</th><th>Category</th><th>Rate/day</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($vehicles as $v): ?>
            <tr>
                <td><?= $v['vehicle_id'] ?></td>
                <td><?= htmlspecialchars($v['make']) ?></td>
                <td><?= htmlspecialchars($v['model']) ?></td>
                <td><?= $v['year'] ?></td>
                <td><?= htmlspecialchars($v['license_plate']) ?></td>
                <td><?= $v['category'] ?></td>
                <td>$<?= $v['daily_rate'] ?></td>
                <td><?= $v['status'] ?></td>
                <td class="text-nowrap">
                    <a href="vehicle_form.php?id=<?= $v['vehicle_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="vehicles.php?delete=<?= $v['vehicle_id'] ?>" class="btn btn-sm btn-danger">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$vehicles): ?>
            <tr><td colspan="9" class="text-center py-4">No vehicles found.</td></tr>
        <?php endif; ?>
    </table>
</div>
<?php require 'footer.php'; ?>