<?php
// Forgot password: a customer proves who they are, then sets a new password
session_start();
require 'db.php';

$errors = [];
$done = false;
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');

// Slow down guessing: 5 tries, then wait 15 minutes
if (time() - ($_SESSION['reset_since'] ?? 0) > 900) {
    $_SESSION['reset_since'] = time();
    $_SESSION['reset_tries'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = $_POST['new'] ?? '';
    if ($_SESSION['reset_tries'] >= 5) {
        $errors[] = 'Too many tries. Wait 15 minutes or contact the office.';
    } elseif (strlen($new) < 4) {
        $errors[] = 'New password must be at least 4 characters.';
    } elseif ($new !== ($_POST['confirm'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    } else {
        // Both details must belong to the same customer account
        $stmt = $conn->prepare("SELECT u.user_id FROM users u JOIN customers c ON c.user_id = u.user_id
            WHERE u.email = ? AND c.phone = ? AND u.role = 'Customer'");
        $stmt->execute([$email, $phone]);
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['user_id']]);
            $done = true;
        } else {
            $_SESSION['reset_tries']++;
            $errors[] = 'Those details do not match. Staff and Admin: ask an Admin to reset it.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password | Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth">
    <div class="auth-side">
        <strong>Car Rental System</strong>
        <div>
            <h1>Forgot your password?</h1>
            <p>Confirm your details and choose a new one.</p>
        </div>
        <span></span>
    </div>
    <main class="auth-main">
        <div class="auth-box">
            <h2 class="mb-4">Reset password</h2>
            <?php if ($done): ?>
                <div class="alert alert-success">Your password was changed. <a href="login.php">Sign in</a></div>
            <?php else: ?>
                <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $error ?></div><?php endforeach; ?>
                <form method="post">
                    <?php foreach (['email' => ['Email', 'email', $email], 'phone' => ['Phone', 'text', $phone],
                                    'new' => ['New password', 'password', ''], 'confirm' => ['Confirm new password', 'password', '']] as $field => [$label, $inputType, $value]): ?>
                        <label class="form-label"><?= $label ?></label>
                        <input type="<?= $inputType ?>" name="<?= $field ?>" class="form-control mb-3" value="<?= htmlspecialchars($value) ?>" required>
                    <?php endforeach; ?>
                    <button class="btn btn-primary btn-lg w-100">Reset password</button>
                </form>
                <p class="mt-4 mb-0"><a href="login.php">Back to sign in</a></p>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>