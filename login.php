<?php
// Login page: checks the email and password, then starts a session
session_start();
require 'db.php';

$error = isset($_GET['expired']) ? 'Your session expired. Please sign in again.' : '';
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

        if(!$user || !password_verify($password, $user['password']))  {
            $error = 'Wrong email or password.';
        } elseif ($user['status'] !== 'Active') {
            $error = 'Your account is inactive.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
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
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 420px;">
    <div class="card shadow border-0 rounded-4 p-4">
        <h1 class="h3 text-center text-primary mb-4">Car Rental System</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-3" value="<?= htmlspecialchars($email) ?>" required>

            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-4" required>

            <button type="submit" class="btn btn-primary w-100">Sign In</button>
            <p class="text-center mt-3 mb-0">No account? <a href="register.php">Create one</a></p>
        </form>
    </div>
</div>
</body>
</html>