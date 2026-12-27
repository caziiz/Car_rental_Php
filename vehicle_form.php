<?php
// One form for both adding (no id) and editing (with id)
ob_start(); // lets us redirect after header.php has printed
require 'header.php';

$id = (int) ($_GET['id'] ?? 0);
$errors = [];
$v = ['make' => '', 'model' => '', 'year' => date('Y'), 'license_plate' => '',
      'category' => 'Economy', 'daily_rate' => '', 'status' => 'Available', 'mileage' => 0, 'image' => null, 'description' => ''];

// Editing: load the current values
if ($id) {
    $stmt = $conn->prepare('SELECT * FROM vehicles WHERE vehicle_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $v = $stmt->get_result()->fetch_assoc() ?: exit('Vehicle not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['make', 'model', 'year', 'license_plate', 'category', 'daily_rate', 'status', 'mileage'] as $field) {
        $v[$field] = trim($_POST[$field] ?? '');
    }

    // Validation: every field has its own rule
    if (!preg_match('/^[A-Za-z][A-Za-z \-]{1,29}$/', $v['make'])) {
        $errors[] = 'Make must be 2-30 letters (spaces and - allowed).';
    }
    if (!preg_match('/^(?=.*[A-Za-z])[A-Za-z0-9 \-]{1,30}$/', $v['model'])) {
        $errors[] = 'Model must include a letter. Only letters, numbers, spaces and - are allowed.';
    }
    if (filter_var($v['year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1990, 'max_range' => date('Y') + 1]]) === false) {
        $errors[] = 'Year must be between 1990 and ' . (date('Y') + 1) . '.';
    }
    if (!preg_match('/^[A-Za-z0-9 \-]{3,15}$/', $v['license_plate'])) {
        $errors[] = 'Plate must be 3-15 letters, numbers, spaces or -.';
    }
    if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $v['daily_rate']) || $v['daily_rate'] < 1 || $v['daily_rate'] > 10000) {
        $errors[] = 'Daily rate must be between 1 and 10000.';
    }
    if (filter_var($v['mileage'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2000000]]) === false) {
        $errors[] = 'Mileage must be a whole number from 0 to 2000000.';
    }
    if (!in_array($v['category'], ['Economy', 'Standard', 'SUV', 'Luxury', 'Van'], true)) {
        $errors[] = 'Please choose a valid category.';
    }
    if (!in_array($v['status'], ['Available', 'Rented', 'Maintenance'], true)) {
        $errors[] = 'Please choose a valid status.';
    }

    $v['description'] = trim($_POST['description'] ?? '');
    if (strlen($v['description']) > 500) {
        $errors[] = 'Description must be 500 characters or less.';
    }

    // Photo (optional): only real JPG, PNG or WEBP files up to 2 MB
    $photo = $_FILES['image'] ?? null;
    $ext = '';
    if ($photo && $photo['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($photo['error'] === UPLOAD_ERR_OK && $photo['size'] <= 2 * 1024 * 1024) {
            $ext = $types[mime_content_type($photo['tmp_name'])] ?? '';
        }
        if ($ext === '') {
            $errors[] = 'Photo must be JPG, PNG or WEBP, up to 2 MB.';
        }
    }

    if (!$errors && $ext !== '') {
        if (!is_dir('uploads')) mkdir('uploads');
        $path = 'uploads/' . uniqid('car_') . '.' . $ext;
        if (move_uploaded_file($photo['tmp_name'], $path)) {
            $v['image'] = $path;
        } else {
            $errors[] = 'The photo could not be saved.';
        }
    }

    if (!$errors) {
        $data = [$v['make'], $v['model'], $v['year'], $v['license_plate'],
                 $v['category'], $v['daily_rate'], $v['status'], $v['mileage'], $v['image'], $v['description']];
        if ($id) {
            $sql = 'UPDATE vehicles SET make=?, model=?, year=?, license_plate=?, category=?,
                    daily_rate=?, status=?, mileage=?, image=?, description=? WHERE vehicle_id=?';
            $data[] = $id;
        } else {
            $sql = 'INSERT INTO vehicles (make, model, year, license_plate, category, daily_rate, status, mileage, image, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        }
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($data);
            header('Location: vehicles.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'Could not save. Check that the plate is not already used.';
        }
    }
}
?>
<div class="page-header"><h1 class="h3 mb-0"><?= $id ? 'Edit' : 'Add' ?> Vehicle</h1></div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm p-4 row g-3 flex-row">
    <?php foreach (['make' => ['Make', 'text'], 'model' => ['Model', 'text'], 'year' => ['Year', 'number'],
                    'license_plate' => ['License plate', 'text'], 'daily_rate' => ['Daily rate ($)', 'number'],
                    'mileage' => ['Mileage (km)', 'number']] as $name => [$label, $type]): ?>
        <div class="col-md-6">
            <label class="form-label"><?= $label ?></label>
            <input type="<?= $type ?>" step="any" name="<?= $name ?>" class="form-control" value="<?= htmlspecialchars($v[$name]) ?>" required>
        </div>
    <?php endforeach; ?>

    <?php foreach (['category' => ['Economy', 'Standard', 'SUV', 'Luxury', 'Van'],
                    'status' => ['Available', 'Rented', 'Maintenance']] as $name => $options): ?>
        <div class="col-md-6">
            <label class="form-label"><?= ucfirst($name) ?></label>
            <select name="<?= $name ?>" class="form-select">
                <?php foreach ($options as $o): ?>
                    <option <?= $v[$name] === $o ? 'selected' : '' ?>><?= $o ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>

    <div class="col-12">
        <label class="form-label">Photo (JPG, PNG or WEBP, max 2 MB)</label>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="col-12">
        <label class="form-label">Details</label>
        <textarea name="description" class="form-control" maxlength="500"><?= htmlspecialchars($v['description'] ?? '') ?></textarea>
    </div>

    <div class="col-12">
        <button class="btn btn-success">Save</button>
        <a href="vehicles.php" class="btn btn-secondary">Back</a>
    </div>
</form>
<?php require 'footer.php'; ?>