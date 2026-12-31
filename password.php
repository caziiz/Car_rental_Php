<?php
// Change password page
require 'header.php';
$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = $_POST['new'] ?? '';

    $stmt = $conn->prepare('SELECT password FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->get_result()->fetch_assoc()['password'];

    if (!password_verify($_POST['current'] ?? '', $hash)) $errors[] = 'Your current password is wrong.';
    if (strlen($new) < 4) $errors[] = 'New password must be at least 4 characters.';
    if ($new !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords do not match.';

    if (!$errors) {
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        $saved = true;
    }
}
?>
<div class="account">
    <div class="profile"><h1>Change password</h1></div>
    <?php if ($saved): ?><div class="alert alert-success">Your password was changed.</div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $error ?></div><?php endforeach; ?>

    <form method="post" class="panel">
        <label class="form-label">Current password</label>
        <input type="password" name="current" class="form-control form-control-lg mb-3" required>
        <label class="form-label">New password</label>
        <input type="password" name="new" class="form-control form-control-lg mb-3" required>
        <label class="form-label">Confirm new password</label>
        <input type="password" name="confirm" class="form-control form-control-lg mb-4" required>
        <button class="btn btn-primary btn-lg">Change password</button>
        <a href="account.php" class="btn btn-link">Back to My Account</a>
    </form>
</div>
<?php require 'footer.php'; ?>