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
<?php
// Numbers for the summary cards
[$all, $blocked] = $conn->query('SELECT COUNT(*), COALESCE(SUM(is_blacklisted), 0) FROM customers')->fetch_row();
?>
<div class="dash-head">
    <div>
        <h1>Customers</h1>
        <p><?= $all ?> people registered to rent</p>
    </div>
    <a href="customer_form.php" class="btn btn-primary">Add customer</a>
</div>

<?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>
<?php if ($confirmId): ?>
    <form method="post" action="customers.php" class="alert alert-warning">
        Delete customer #<?= $confirmId ?>? This cannot be undone.
        <input type="hidden" name="delete_id" value="<?= $confirmId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="customers.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<div class="stats">
    <?php foreach ([['', 'Everyone', $all], ['0', 'Allowed to rent', $all - $blocked], ['1', 'Blacklisted', $blocked]] as [$value, $label, $count]): ?>
        <a href="customers.php?blacklisted=<?= $value ?>" class="panel stat <?= $filter === $value ? 'on' : '' ?>">
            <span><?= $label ?></span>
            <strong><?= $count ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <form class="d-flex gap-2 mb-3">
        <input name="search" class="form-control" placeholder="Search name, phone or license" value="<?= htmlspecialchars($search) ?>">
        <input type="hidden" name="blacklisted" value="<?= htmlspecialchars($filter) ?>">
        <button class="btn btn-primary">Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <tr><th>Customer</th><th>Phone</th><th>License</th><th>National ID</th><th>Address</th><th>Status</th><th class="text-end">Actions</th></tr>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td>
                        <div class="person">
                            <div class="initial"><?= htmlspecialchars(mb_strtoupper(mb_substr($c['full_name'], 0, 1))) ?></div>
                            <div>
                                <strong><?= htmlspecialchars($c['full_name']) ?></strong><br>
                                <small class="text-secondary"><?= htmlspecialchars($c['email'] ?? '') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><a href="tel:<?= htmlspecialchars($c['phone']) ?>"><?= htmlspecialchars($c['phone']) ?></a></td>
                    <td><?= htmlspecialchars($c['license_number']) ?></td>
                    <td><?= htmlspecialchars($c['national_id'] ?: 'Not given') ?></td>
                    <td><?= htmlspecialchars($c['address'] ?: 'Not given') ?></td>
                    <td><span class="badge rounded-pill <?= $c['is_blacklisted'] ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $c['is_blacklisted'] ? 'Blacklisted' : 'Allowed' ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="customer_form.php?id=<?= $c['customer_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <a href="customers.php?delete=<?= $c['customer_id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$customers): ?><tr><td colspan="7">No customers found.</td></tr><?php endif; ?>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>