<?php
// Payments: add, edit, delete, search and filter
ob_start(); // lets us redirect after header.php has printed
require 'header.php';

$methods = ['Cash', 'Credit Card', 'Debit Card', 'Bank Transfer'];
$statuses = ['Completed', 'Pending', 'Refunded'];
$message = isset($_GET['saved']) ? 'Payment saved.' : '';
$errors = [];

// If a rental is fully paid, mark it Returned and free the car
function closeIfPaid($conn) {
    $conn->query("UPDATE rentals r JOIN vehicles v ON v.vehicle_id = r.vehicle_id
        SET r.status = 'Returned', r.actual_end_date = CURDATE(), v.status = 'Available'
        WHERE r.status = 'Active' AND r.total_amount <= (SELECT COALESCE(SUM(amount), 0) FROM payments p
            WHERE p.rental_id = r.rental_id AND p.status = 'Completed')");
}

$editId = (int) ($_GET['edit'] ?? 0);
$form = ['rental_id' => '', 'amount' => '', 'payment_method' => 'Cash', 'status' => 'Completed', 'notes' => ''];
if ($editId) {
    $stmt = $conn->prepare('SELECT * FROM payments WHERE payment_id = ?');
    $stmt->execute([$editId]);
    $form = $stmt->get_result()->fetch_assoc() ?: $form;
}

// Approved rentals with what is still owed (the payment being edited is not counted)
$stmt = $conn->prepare("SELECT r.rental_id, c.full_name, r.total_amount - COALESCE((SELECT SUM(amount) FROM payments p
        WHERE p.rental_id = r.rental_id AND p.status = 'Completed' AND p.payment_id <> ?), 0) AS balance
    FROM rentals r JOIN customers c ON c.customer_id = r.customer_id
    WHERE r.status IN ('Active', 'Returned') ORDER BY r.rental_id DESC");
$stmt->execute([$editId]);
$balances = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'rental_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $conn->prepare('DELETE FROM payments WHERE payment_id = ?')->execute([(int) $_POST['delete_id']]);
        $message = 'Payment deleted.';
    } elseif (isset($_POST['confirm_id'])) {
        $conn->prepare("UPDATE payments SET status = 'Completed' WHERE payment_id = ? AND status = 'Pending'")
             ->execute([(int) $_POST['confirm_id']]);
        closeIfPaid($conn);
        $message = 'Payment confirmed.';
    } elseif ($editId) {
        foreach (['rental_id', 'amount', 'payment_method', 'status', 'notes'] as $field) {
            $form[$field] = trim($_POST[$field] ?? '');
        }
        $rental = $balances[(int) $form['rental_id']] ?? null;

        if (!$rental) $errors[] = 'Choose a rental.';
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $form['amount']) || $form['amount'] <= 0) {
            $errors[] = 'Amount must be more than 0.';
        } elseif ($rental && $form['status'] === 'Completed' && $form['amount'] > $rental['balance'] + 0.001) {
            $errors[] = 'Amount is more than the balance of $' . number_format($rental['balance'], 2) . '.';
        }
        if (!in_array($form['payment_method'], $methods, true)) $errors[] = 'Choose a payment method.';
        if (!in_array($form['status'], $statuses, true)) $errors[] = 'Choose a status.';
        if (strlen($form['notes']) > 500) $errors[] = 'Notes are too long.';

        if (!$errors) {
            $data = [$form['rental_id'], $form['amount'], $form['payment_method'], $form['status'], $form['notes']];
            if ($editId) {
                $sql = 'UPDATE payments SET rental_id=?, amount=?, payment_method=?, status=?, notes=? WHERE payment_id=?';
                $data[] = $editId;
            } else {
                $sql = 'INSERT INTO payments (rental_id, amount, payment_method, status, notes) VALUES (?, ?, ?, ?, ?)';
            }
            $conn->prepare($sql)->execute($data);
            closeIfPaid($conn);
            header('Location: payments.php?saved=1');
            exit;
        }
    }
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? '';
$stmt = $conn->prepare("SELECT p.*, c.full_name, r.total_amount,
    r.total_amount - (SELECT COALESCE(SUM(x.amount), 0) FROM payments x
        WHERE x.rental_id = p.rental_id AND x.status = 'Completed') AS remaining
    FROM payments p
    JOIN rentals r ON r.rental_id = p.rental_id JOIN customers c ON c.customer_id = r.customer_id
    WHERE c.full_name LIKE ? AND (? = '' OR p.status = ?) ORDER BY p.payment_id DESC");
$stmt->execute(["%$search%", $filter, $filter]);
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$deleteId = (int) ($_GET['delete'] ?? 0);

// Print the <option> list for a select box
function options($list, $selected) {
    foreach ($list as $item) {
        echo '<option' . ($item === $selected ? ' selected' : '') . ">$item</option>";
    }
}
?>
<?php
// Totals for the summary cards
$sums = array_column($conn->query('SELECT status, SUM(amount) AS total FROM payments GROUP BY status')
    ->fetch_all(MYSQLI_ASSOC), 'total', 'status');
?>
<div class="dash-head">
    <div>
        <h1>Payments</h1>
        <p>Confirm money from customers and track what is still owed</p>
    </div>
</div>
<?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $error ?></div><?php endforeach; ?>

<div class="stats">
    <?php foreach (['' => 'All payments', 'Completed' => 'Money received',
                    'Pending' => 'Waiting to confirm', 'Refunded' => 'Refunded'] as $value => $label): ?>
        <a href="payments.php?status=<?= $value ?>" class="panel stat <?= $filter === $value ? 'on' : '' ?>">
            <span><?= $label ?></span>
            <strong>$<?= number_format($value === '' ? array_sum($sums) : ($sums[$value] ?? 0), 2) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($deleteId): ?>
    <form method="post" action="payments.php" class="alert alert-warning">
        Delete payment #<?= $deleteId ?>?
        <input type="hidden" name="delete_id" value="<?= $deleteId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="payments.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<?php if ($editId): // staff only correct payments, customers create them ?>
<form method="post" class="card border-0 shadow-sm p-3 mb-3 row g-2 flex-row">
    <h2 class="h5">Edit payment #<?= $editId ?></h2>
    <div class="col-md-4"><select name="rental_id" class="form-select" required>
        <option value="">Choose rental</option>
        <?php foreach ($balances as $b): ?>
            <option value="<?= $b['rental_id'] ?>" <?= $b['rental_id'] == $form['rental_id'] ? 'selected' : '' ?>>#<?= $b['rental_id'] ?> <?= htmlspecialchars($b['full_name']) ?> (owes $<?= number_format($b['balance'], 2) ?>)</option>
        <?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" placeholder="Amount" value="<?= htmlspecialchars($form['amount']) ?>" class="form-control" required></div>
    <div class="col-md-3"><select name="payment_method" class="form-select"><?php options($methods, $form['payment_method']); ?></select></div>
    <div class="col-md-3"><select name="status" class="form-select"><?php options($statuses, $form['status']); ?></select></div>
    <div class="col-md-10"><input name="notes" maxlength="500" placeholder="Notes (optional)" value="<?= htmlspecialchars($form['notes'] ?? '') ?>" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-success w-100">Save</button></div>
</form>
<?php endif; ?>

<section class="panel">
    <form class="d-flex gap-2 mb-3">
        <input name="search" class="form-control" placeholder="Search customer" value="<?= htmlspecialchars($search) ?>">
        <input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>">
        <button class="btn btn-primary">Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <tr><th>Customer</th><th>Paid now</th><th>This payment</th><th>Booking balance</th><th>Reference</th><th class="text-end">Actions</th></tr>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td>
                        <div class="person">
                            <div class="initial"><?= htmlspecialchars(mb_strtoupper(mb_substr($p['full_name'], 0, 1))) ?></div>
                            <div>
                                <strong><?= htmlspecialchars($p['full_name']) ?></strong><br>
                                <small class="text-secondary">Booking #<?= $p['rental_id'] ?>, <?= date('j M Y', strtotime($p['payment_date'])) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><strong>$<?= number_format($p['amount'], 2) ?></strong><br><small class="text-secondary"><?= $p['payment_method'] ?></small></td>
                    <td><span class="badge rounded-pill <?= ['Completed' => 'text-bg-success', 'Pending' => 'text-bg-warning', 'Refunded' => 'text-bg-secondary'][$p['status']] ?>"><?= $p['status'] === 'Completed' ? 'Received' : $p['status'] ?></span></td>
                    <td>
                        <strong class="<?= $p['remaining'] > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= $p['remaining'] > 0 ? '$' . number_format($p['remaining'], 2) . ' left' : 'Fully paid' ?>
                        </strong><br>
                        <small class="text-secondary">of $<?= number_format($p['total_amount'], 2) ?></small>
                    </td>
                    <td><?= htmlspecialchars($p['notes'] ?: 'None') ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($p['status'] === 'Pending'): ?>
                            <form method="post" action="payments.php" class="d-inline">
                                <button name="confirm_id" value="<?= $p['payment_id'] ?>" class="btn btn-sm btn-success">Confirm</button>
                            </form>
                        <?php endif; ?>
                        <a href="payments.php?edit=<?= $p['payment_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <a href="payments.php?delete=<?= $p['payment_id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="6">No payments yet.</td></tr><?php endif; ?>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>