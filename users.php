<?php
// Users (Admin only): list, search, filter by role and delete
require 'header.php';
if ($_SESSION['role'] !== 'Admin') {
    exit('<div class="alert alert-danger">Only Admin can open this page.</div></main></body></html>');
}

$roles = ['Admin', 'Staff', 'Customer'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['delete_id'];
    if ($id === (int) $_SESSION['user_id']) {
        $message = 'You cannot delete your own account.';
    } else {
        $conn->prepare('DELETE FROM users WHERE user_id = ?')->execute([$id]);
        $message = 'User deleted.';
    }
}

$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? '';
$like = "%$search%";
$stmt = $conn->prepare("SELECT * FROM users WHERE (full_name LIKE ? OR email LIKE ?)
    AND (? = '' OR role = ?) ORDER BY user_id DESC");
$stmt->execute([$like, $like, $role, $role]);
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$confirmId = (int) ($_GET['delete'] ?? 0);
?>
<div class="page-header d-flex justify-content-between align-items-center">
    <h1 class="h3 mb-0">Users</h1>
    <a href="user_form.php" class="btn btn-light">Add User</a>
</div>
<?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>

<?php if ($confirmId): ?>
    <form method="post" action="users.php" class="alert alert-warning">
        Delete user #<?= $confirmId ?>? This cannot be undone.
        <input type="hidden" name="delete_id" value="<?= $confirmId ?>">
        <button class="btn btn-danger btn-sm">Yes, delete</button>
        <a href="users.php" class="btn btn-secondary btn-sm">Cancel</a>
    </form>
<?php endif; ?>

<form class="row g-2 mb-3">
    <div class="col-md-8"><input name="search" class="form-control" placeholder="Search name or email" value="<?= htmlspecialchars($search) ?>"></div>
    <div class="col-md-3"><select name="role" class="form-select">
        <option value="">All roles</option>
        <?php foreach ($roles as $r): ?>
            <option <?= $r === $role ? 'selected' : '' ?>><?= $r ?></option>
        <?php endforeach; ?>
    </select></div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div>
</form>

<div class="card border-0 shadow-sm table-responsive">
    <table class="table table-hover align-middle mb-0">
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['user_id'] ?></td>
                <td><?= htmlspecialchars($u['full_name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= $u['role'] ?></td>
                <td><span class="badge <?= $u['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= $u['status'] ?></span></td>
                <td><?= $u['created_at'] ?></td>
                <td class="text-nowrap">
                    <a href="user_form.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                        <a href="users.php?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="7">No users found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require 'footer.php'; ?>