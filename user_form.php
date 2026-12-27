<?php
// Admin only: one form to add or edit a user
ob_start();
require 'header.php';
if ($_SESSION['role'] !== 'Admin') {
    exit('<div class="alert alert-danger">Only Admin can open this page.</div></main></body></html>');
}

$id = (int) ($_GET['id'] ?? 0);
$u = ['full_name' => '', 'email' => '', 'password' => '', 'role' => 'Staff', 'status' => 'Active'];
if ($id) {
    $stmt = $conn->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$id]);
    $u = $stmt->get_result()->fetch_assoc() ?: exit('User not found.');
}

// Customers need a profile from Register, so Admin can only add Admin or Staff
$roles = $u['role'] === 'Customer' ? ['Customer', 'Staff', 'Admin'] : ['Staff', 'Admin'];
$self = $id === (int) $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u['full_name'] = trim($_POST['full_name'] ?? '');
    $u['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    // You cannot change your own role or status (so you are never locked out)
    if (!$self) {
        $u['role'] = $_POST['role'] ?? '';
        $u['status'] = $_POST['status'] ?? '';
    }

    if (!preg_match('/^[\p{L}][\p{L} \'\-]{1,99}$/u', $u['full_name'])) $errors[] = 'Name must be letters only (at least 2).';
    if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if ((!$id || $password !== '') && strlen($password) < 4) $errors[] = 'Password must be at least 4 characters.';
    if (!in_array($u['role'], $roles, true)) $errors[] = 'Choose a valid role.';
    if (!in_array($u['status'], ['Active', 'Inactive'], true)) $errors[] = 'Choose a valid status.';

    if (!$errors) {
        if ($password !== '') $u['password'] = password_hash($password, PASSWORD_DEFAULT); // blank keeps the old one
        $data = [$u['full_name'], $u['email'], $u['password'], $u['role'], $u['status']];
        if ($id) {
            $sql = 'UPDATE users SET full_name=?, email=?, password=?, role=?, status=? WHERE user_id=?';
            $data[] = $id;
        } else {
            $sql = 'INSERT INTO users (full_name, email, password, role, status) VALUES (?, ?, ?, ?, ?)';
        }
        try {
            $conn->prepare($sql)->execute($data);
            if ($self) $_SESSION['full_name'] = $u['full_name'];
            header('Location: users.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'Could not save. This email may already be used.';
        }
    }
}
?>
<div class="page-header"><h1 class="h3 mb-0"><?= $id ? 'Edit' : 'Add' ?> User</h1></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $error ?></div><?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm p-4 row g-3 flex-row">
    <div class="col-md-6"><label class="form-label">Full name</label>
        <input name="full_name" class="form-control" value="<?= htmlspecialchars($u['full_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Password <?= $id ? '(blank = no change)' : '' ?></label>
        <input type="password" name="password" class="form-control" <?= $id ? '' : 'required' ?>></div>
    <?php foreach (['role' => $roles, 'status' => ['Active', 'Inactive']] as $name => $options): ?>
        <div class="col-md-4"><label class="form-label"><?= ucfirst($name) ?></label>
            <select name="<?= $name ?>" class="form-select" <?= $self ? 'disabled' : '' ?>>
                <?php foreach ($options as $o): ?>
                    <option <?= $u[$name] === $o ? 'selected' : '' ?>><?= $o ?></option>
                <?php endforeach; ?>
            </select></div>
    <?php endforeach; ?>
    <div class="col-12">
        <button class="btn btn-success">Save</button>
        <a href="users.php" class="btn btn-secondary">Back</a>
    </div>
</form>
<?php require 'footer.php'; ?>