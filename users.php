<?php
// Users (Admin only): list, search, filter by role and delete
require 'header.php';
if ($_SESSION['role'] !== 'Admin') {
    exit('<div class="alert alert-danger">Only Admin can open this page.</div></main></body></html>');
}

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

// Count the users in each role
$counts = array_column($conn->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role')
    ->fetch_all(MYSQLI_ASSOC), 'total', 'role');
?>
<div class="dash-head">
    <div>
        <h1>Users</h1>
        <p><?= array_sum($counts) ?> accounts in your system</p>
    </div>
    <a href="user_form.php" class="btn btn-primary">Add user</a>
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

<div class="stats">
    <?php foreach (['' => 'Everyone', 'Admin' => 'Admins', 'Staff' => 'Staff', 'Customer' => 'Customers'] as $value => $label): ?>
        <a href="users.php?role=<?= $value ?>" class="panel stat <?= $role === $value ? 'on' : '' ?>">
            <span><?= $label ?></span>
            <strong><?= $value === '' ? array_sum($counts) : ($counts[$value] ?? 0) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <form class="d-flex gap-2 mb-3">
        <input name="search" class="form-control" placeholder="Search name or email" value="<?= htmlspecialchars($search) ?>">
        <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
        <button class="btn btn-primary">Search</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="person">
                            <div class="initial <?= $u['role'] ?>"><?= htmlspecialchars(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></div>
                            <div>
                                <strong><?= htmlspecialchars($u['full_name']) ?></strong><br>
                                <small class="text-secondary"><?= htmlspecialchars($u['email']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= $u['role'] ?></td>
                    <td><span class="badge rounded-pill <?= $u['status'] === 'Active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $u['status'] ?></span></td>
                    <td><?= date('j M Y', strtotime($u['created_at'])) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="user_form.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                            <a href="users.php?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="5">No users found.</td></tr><?php endif; ?>
        </table>
    </div>
</section>
<?php require 'footer.php'; ?>