<?php
// Login page: checks the email and password, then starts a session
session_start();
require 'db.php';

$error = isset($_GET['expired']) ? 'Your session expired. Please sign in again.' : '';
if (isset($_GET['other'])) {
    $error = 'You were signed out because this account signed in somewhere else.';
}
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } else {
        // Prepared statement protects against SQL injection
        $stmt = $conn->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        $wait = $user ? $user['locked_until'] - time() : 0;

        if ($wait > 0) {
            $error = "Too many wrong tries. Try again in $wait seconds.";
        } elseif (!$user || !password_verify($password, $user['password'])) {
            $error = 'Wrong email or password.';
            if ($user) {
                // Count the failure in the database; the 5th one locks for 60 seconds
                $tries = $user['failed_tries'] + 1;
                $until = 0;
                if ($tries >= 5) {
                    $tries = 0;
                    $until = time() + 60;
                    $error = 'Too many wrong tries. Try again in 60 seconds.';
                }
                $stmt = $conn->prepare('UPDATE users SET failed_tries = ?, locked_until = ? WHERE user_id = ?');
                $stmt->execute([$tries, $until, $user['user_id']]);
            }
        } elseif ($user['status'] !== 'Active') {
            $error = 'Your account is inactive.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Remember this login; it replaces any older one
            $sessionId = session_id();
            $stmt = $conn->prepare('UPDATE users SET session_id = ?, failed_tries = 0, locked_until = 0 WHERE user_id = ?');
            $stmt->execute([$sessionId, $user['user_id']]);
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="auth">
    <div class="auth-side">
        <strong>Car Rental System</strong>
        <div>
            <h1>Your car, delivered in Mogadishu</h1>
            <p>Pick a car, choose your dates and we bring it to your district.</p>
        </div>
        <?php if (file_exists('uploads/porche-911.jpg')): ?>
            <img src="uploads/porche-911.jpg" alt="Porsche 911">
        <?php endif; ?>
    </div>
    <main class="auth-main">
        <div class="auth-box">
            <h2>Welcome back</h2>
            <p class="text-secondary mb-4">Sign in to your account</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control form-control-lg mb-3" value="<?= htmlspecialchars($email) ?>" required>
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control form-control-lg mb-4" required>
                <button class="btn btn-primary btn-lg w-100">Sign in</button>
            </form>
            <p class="mt-3 mb-0"><a href="forgot.php">Forgot password?</a></p>
            <p class="mt-4 mb-0">No account? <a href="register.php">Create one</a></p>
        </div>
    </main>
</div>
</body>
</html>