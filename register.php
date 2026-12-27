<?php
// Registration page: creates a new Staff account
session_start();
require 'db.php';

$errors = [];
$name = $email = $phone = $license = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $license  = trim($_POST['license_number'] ?? '');

    if (!preg_match('/^\+?\d{7,15}$/', $phone)) {
        $errors[] = 'Phone must be 7-15 digits.';
    }
    if (!preg_match('/^[A-Za-z0-9\-]{4,20}$/', $license)) {
        $errors[] = 'License must be 4-20 letters, numbers or -.';
    }

    // Validate every field
    if (!preg_match('/^[\p{L}][\p{L} \'\-]{1,99}$/u', $name)) {
        $errors[] = 'Name must be at least 2 letters, with no numbers or symbols.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if (strlen($password) < 4) {
        $errors[] = 'Password must be at least 4 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Email must not be used already
    if (!$errors) {
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'This email is already registered.';
        }
    }

    // Save the login and the customer profile together (both or neither)
    if (!$errors) {
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'Customer')");
            $stmt->execute([$name, $email, $password]);
            $userId = $conn->insert_id;
            $stmt = $conn->prepare('INSERT INTO customers (full_name, email, phone, license_number, user_id) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $conn->commit();
            header('Location: login.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $errors[] = 'Could not register. This license number may already exist. Please contact the office.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 420px;">
    <div class="card shadow border-0 rounded-4 p-4">
        <h1 class="h3 text-center text-primary mb-4">Create Account</h1>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <label class="form-label">Full name</label>
            <input type="text" name="full_name" class="form-control mb-3" value="<?= htmlspecialchars($name) ?>" required>

            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-3" value="<?= htmlspecialchars($email) ?>" required>

            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control mb-3" value="<?= htmlspecialchars($phone) ?>" required>

            <label class="form-label">Driving license number</label>
            <input type="text" name="license_number" class="form-control mb-3" value="<?= htmlspecialchars($license) ?>" required>

            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-3" required>

            <label class="form-label">Confirm password</label>
            <input type="password" name="confirm" class="form-control mb-4" required>

            <button type="submit" class="btn btn-primary w-100">Register</button>
            <p class="text-center mt-3 mb-0">Have an account? <a href="login.php">Sign in</a></p>
        </form>
    </div>
</div>
</body>
</html>