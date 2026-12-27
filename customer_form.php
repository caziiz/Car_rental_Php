<?php
// One form for both adding (no id) and editing (with id)
ob_start(); // lets us redirect after header.php has printed
require 'header.php';

$id = (int) ($_GET['id'] ?? 0);
$errors = [];

// field => [label, required, pattern, error message]
$fields = [
    'full_name'      => ['Full name', true, '/^[\p{L}][\p{L} \'\-]{1,99}$/u', 'Name must be letters only (at least 2).'],
    'phone'          => ['Phone', true, '/^\+?\d{7,15}$/', 'Phone must be 7-15 digits, + allowed at the start.'],
    'email'          => ['Email', false, '/^[^@\s]+@[^@\s]+\.[A-Za-z]{2,}$/', 'Please enter a valid email.'],
    'license_number' => ['License number', true, '/^[A-Za-z0-9\-]{4,20}$/', 'License must be 4-20 letters, numbers or -.'],
    'national_id'    => ['National ID', false, '/^[A-Za-z0-9\-]{4,20}$/', 'National ID must be 4-20 letters, numbers or -.'],
    'address'        => ['Address', false, '/^[\p{L}0-9 ,.\-]{3,255}$/u', 'Address may use letters, numbers, spaces, commas, dots and -.'],
];
$c = array_fill_keys(array_keys($fields), '');
$c['is_blacklisted'] = 0;

// Editing: load the current values
if ($id) {
    $stmt = $conn->prepare('SELECT * FROM customers WHERE customer_id = ?');
    $stmt->execute([$id]);
    $c = $stmt->get_result()->fetch_assoc() ?: exit('Customer not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $name => [$label, $required, $pattern, $message]) {
        $c[$name] = trim($_POST[$name] ?? '');
        if ($c[$name] === '') {
            if ($required) $errors[] = "$label is required.";
        } elseif (!preg_match($pattern, $c[$name])) {
            $errors[] = $message;
        }
    }
    $c['is_blacklisted'] = isset($_POST['is_blacklisted']) ? 1 : 0;

    if (!$errors) {
        $data = [];
        foreach (array_keys($fields) as $name) {
            $data[] = $c[$name];
        }
        $data[] = $c['is_blacklisted'];

        if ($id) {
            $sql = 'UPDATE customers SET full_name=?, phone=?, email=?, license_number=?, national_id=?,
                    address=?, is_blacklisted=? WHERE customer_id=?';
            $data[] = $id;
        } else {
            $sql = 'INSERT INTO customers (full_name, phone, email, license_number, national_id, address, is_blacklisted)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
        }
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($data);
            header('Location: customers.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'Could not save. Check that the license number is not already used.';
        }
    }
}
?>
<div class="page-header"><h1 class="h3 mb-0"><?= $id ? 'Edit' : 'Add' ?> Customer</h1></div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm p-4 row g-3 flex-row">
    <?php foreach ($fields as $name => [$label, $required]): ?>
        <div class="col-md-6">
            <label class="form-label"><?= $label ?></label>
            <input name="<?= $name ?>" class="form-control" value="<?= htmlspecialchars($c[$name] ?? '') ?>" <?= $required ? 'required' : '' ?>>
        </div>
    <?php endforeach; ?>
    <div class="col-12 form-check ms-2">
        <input type="checkbox" name="is_blacklisted" id="black" class="form-check-input" <?= $c['is_blacklisted'] ? 'checked' : '' ?>>
        <label for="black" class="form-check-label">Blacklisted (cannot rent)</label>
    </div>
    <div class="col-12">
        <button class="btn btn-success">Save</button>
        <a href="customers.php" class="btn btn-secondary">Back</a>
    </div>
</form>
<?php require 'footer.php'; ?>