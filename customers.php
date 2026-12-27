<?php
// Customers: list, search, filter and delete
require 'header.php';
$message = '';

// Delete (runs only after the user confirms)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['delete_id'];
    try {
        $stmt = $conn->prepare('DELETE FROM customers WHERE customer_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $message = 'Customer deleted.';
    } catch (mysqli_sql_exception $e) {
        $message = 'This customer has rentals, so it cannot be deleted.';
    }
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['blacklisted'] ?? '';   // '' = all, '0' = allowed, '1' = blacklisted
$like   = "%$search%";

$stmt = $conn->prepare("SELECT * FROM customers
    WHERE (full_name LIKE ? OR phone LIKE ? OR license_number LIKE ?)
    AND (? = '' OR is_blacklisted = ?)
    ORDER BY customer_id DESC");
$stmt->execute([$like, $like, $like, $filter, $filter]);
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$confirmId = (int) ($_GET['delete'] ?? 0);
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="h3 mb-0">Customers</h1>
    <a href="customer_form.php" class="btn btn-light">Add Customer</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-info"><?= $message ?></div>
<?php endif; ?>

<?php if ($confirmId): ?>
    <form method="post" action="customers.php" class="alert alert-warning">
        Delete customer #<?= $confirmId ?>? This cannot be undone.
        <input type="hidden" name="delete_id" value="<?= $confirmId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="customers.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<form class="row g-2 mb-3">
    <div class="col-md-8">
        <input name="search" class="form-control" placeholder="Search name, phone or license" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="blacklisted" class="form-select">
            <option value="">All customers</option>
            <option value="0" <?= $filter === '0' ? 'selected' : '' ?>>Allowed</option>
            <option value="1" <?= $filter === '1' ? 'selected' : '' ?>>Blacklisted</option>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div>
</form>

<div class="card border-0 shadow-sm table-responsive">
    <table class="table table-hover align-middle mb-0">
        <tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>License</th><th>National ID</th><th>Address</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= $c['customer_id'] ?></td>
                <?php foreach (['full_name', 'phone', 'email', 'license_number', 'national_id', 'address'] as $field): ?>
                    <td><?= htmlspecialchars($c[$field] ?? '') ?></td>
                <?php endforeach; ?>
                <td>
                    <span class="badge <?= $c['is_blacklisted'] ? 'bg-danger' : 'bg-success' ?>">
                        <?= $c['is_blacklisted'] ? 'Blacklisted' : 'Allowed' ?>
                    </span>
                </td>
                <td class="text-nowrap">
                    <a href="customer_form.php?id=<?= $c['customer_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="customers.php?delete=<?= $c['customer_id'] ?>" class="btn btn-sm btn-danger">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$customers): ?>
            <tr><td colspan="9" class="text-center py-4">No customers found.</td></tr>
        <?php endif; ?>
    </table>
</div>
<?php require 'footer.php'; ?>