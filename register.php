<?php
// Registration page: creates a new Customer account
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
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = $conn->insert_id;
            $stmt = $conn->prepare('INSERT INTO customers (full_name, email, phone, license_number, user_id) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, $phone, $license, $userId]);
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
            <h2>Create your account</h2>
            <p class="text-secondary mb-4">It takes a minute to start booking</p>
            <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endforeach; ?>
            <form method="post" class="row g-3">
                <?php foreach (['full_name' => ['Full name', 'text', $name], 'email' => ['Email', 'email', $email],
                                'phone' => ['Phone', 'text', $phone], 'license_number' => ['Driving license', 'text', $license],
                                'password' => ['Password', 'password', ''], 'confirm' => ['Confirm password', 'password', '']] as $field => [$label, $inputType, $value]): ?>
                    <div class="col-sm-6"><label class="form-label"><?= $label ?></label>
                        <input type="<?= $inputType ?>" name="<?= $field ?>" class="form-control" value="<?= htmlspecialchars($value) ?>" required></div>
                <?php endforeach; ?>
                <div class="col-12"><button class="btn btn-primary btn-lg w-100">Register</button></div>
            </form>
            <p class="mt-4 mb-0">Have an account? <a href="login.php">Sign in</a></p>
        </div>
    </main>
</div>
</body>
</html>