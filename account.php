<?php
// My Account: every user edits their own details and password
ob_start();
require 'header.php';

$userId = $_SESSION['user_id'];
$isCustomer = $_SESSION['role'] === 'Customer';

$stmt = $conn->prepare('SELECT u.full_name, u.email, u.password, c.phone, c.address
    FROM users u LEFT JOIN customers c ON c.user_id = u.user_id WHERE u.user_id = ?');
$stmt->execute([$userId]);
$me = $stmt->get_result()->fetch_assoc();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['full_name', 'email', 'phone', 'address'] as $field) {
        $me[$field] = trim($_POST[$field] ?? '');
    }
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';

    if (!password_verify($current, $me['password'])) $errors[] = 'Your current password is wrong.';
    if (!preg_match('/^[\p{L}][\p{L} \'\-]{1,99}$/u', $me['full_name'])) $errors[] = 'Name must be letters only (at least 2).';
    if (!filter_var($me['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if ($isCustomer && !preg_match('/^\+?\d{7,15}$/', $me['phone'])) $errors[] = 'Phone must be 7-15 digits.';
    if ($isCustomer && !preg_match('/^[\p{L}0-9 ,.\-]{0,255}$/u', $me['address'])) $errors[] = 'Address has symbols that are not allowed.';
    if ($new !== '' && strlen($new) < 4) $errors[] = 'New password must be at least 4 characters.';
    if ($new !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords do not match.';

    if (!$errors) {
        try {
            $password = $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $me['password'];
            $conn->begin_transaction();
            $conn->prepare('UPDATE users SET full_name = ?, email = ?, password = ? WHERE user_id = ?')
                 ->execute([$me['full_name'], $me['email'], $password, $userId]);
            if ($isCustomer) {
                $conn->prepare('UPDATE customers SET full_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?')
                     ->execute([$me['full_name'], $me['email'], $me['phone'], $me['address'], $userId]);
            }
            $conn->commit();
            $_SESSION['full_name'] = $me['full_name'];
            header('Location: account.php?saved=1'); // reload to show the new name
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $errors[] = 'Could not save. This email may already be used.';
        }
    }
}

// field => [label, input type]
$fields = ['full_name' => ['Full name', 'text'], 'email' => ['Email', 'email']];
if ($isCustomer) {
    $fields += ['phone' => ['Phone', 'text'], 'address' => ['Address', 'text']];
}
?>
<div class="page-header"><h1 class="h3 mb-0">My Account</h1></div>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Your account was updated.</div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $error ?></div><?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm p-4 row g-3 flex-row" style="max-width: 800px;">
    <?php foreach ($fields as $name => [$label, $inputType]): ?>
        <div class="col-md-6"><label class="form-label"><?= $label ?></label>
            <input type="<?= $inputType ?>" name="<?= $name ?>" class="form-control" value="<?= htmlspecialchars($me[$name] ?? '') ?>" <?= $name === 'address' ? '' : 'required' ?>></div>
    <?php endforeach; ?>

    <div class="col-md-6"><label class="form-label">New password (blank = no change)</label>
        <input type="password" name="new" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Confirm new password</label>
        <input type="password" name="confirm" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Current password (needed to save)</label>
        <input type="password" name="current" class="form-control" required></div>
    <div class="col-12"><button class="btn btn-success">Save changes</button></div>
</form>
<?php require 'footer.php'; ?>