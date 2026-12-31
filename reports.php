<?php
// Reports: choose a type and criteria, then view or export to CSV / PDF
ob_start(); // lets us replace the page with a file download
require 'header.php';

$type = $_GET['type'] ?? 'rentals';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$role = $_GET['role'] ?? '';

// Column titles and query for each report
$reports = [
    'rentals' => [['ID', 'Customer', 'Car', 'Start', 'Return', 'Total $', 'Status'],
        "SELECT r.rental_id, c.full_name, CONCAT(v.make, ' ', v.model), r.start_date, r.expected_end_date, r.total_amount, r.status
         FROM rentals r JOIN customers c ON c.customer_id = r.customer_id JOIN vehicles v ON v.vehicle_id = r.vehicle_id
         WHERE r.start_date BETWEEN ? AND ? ORDER BY r.start_date"],
    'payments' => [['ID', 'Customer', 'Amount $', 'Method', 'Status', 'Date'],
        "SELECT p.payment_id, c.full_name, p.amount, p.payment_method, p.status, DATE(p.payment_date)
         FROM payments p JOIN rentals r ON r.rental_id = p.rental_id JOIN customers c ON c.customer_id = r.customer_id
         WHERE DATE(p.payment_date) BETWEEN ? AND ? ORDER BY p.payment_date"],
    'users' => [['ID', 'Name', 'Email', 'User type', 'Status', 'Created'],
        "SELECT user_id, full_name, email, role, status, DATE(created_at) FROM users
         WHERE DATE(created_at) BETWEEN ? AND ? AND (? = '' OR role = ?) ORDER BY user_id"],
];
// The users report is for Admin only
if ($_SESSION['role'] !== 'Admin') unset($reports['users']);
if (!isset($reports[$type])) $type = 'rentals';
[$columns, $sql] = $reports[$type];

$error = '';
$rows = [];
$isDate = fn($d) => ($x = DateTime::createFromFormat('!Y-m-d', $d)) && $x->format('Y-m-d') === $d;
if (!$isDate($from) || !$isDate($to) || $from > $to) {
    $error = 'Choose a valid date range: "From" must not be after "To".';
} else {
    $stmt = $conn->prepare($sql);
    $stmt->execute($type === 'users' ? [$from, $to, $role, $role] : [$from, $to]);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_NUM);
}
$title = ucfirst($type) . " report $from to $to";
$export = $error ? '' : ($_GET['export'] ?? '');

if ($export === 'csv') {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$type-report.csv\"");
    $out = fopen('php://output', 'w');
    fputcsv($out, $columns, ',', '"', '');
    foreach ($rows as $row) {
        // Stop spreadsheet programs from running text as a formula
        $row = array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'$v" : $v, $row);
        fputcsv($out, $row, ',', '"', '');
    }
    exit;
}

if ($export === 'pdf') {
    ob_end_clean();
    require 'fpdf/fpdf.php';
    $pdf = new FPDF('L'); // landscape
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, $title, 0, 1);
    $width = 277 / count($columns);
    foreach (array_merge([$columns], $rows) as $i => $row) {
        $pdf->SetFont('Arial', $i === 0 ? 'B' : '', 9);
        foreach ($row as $value) {
            $text = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $value);
            while ($pdf->GetStringWidth($text) > $width - 2) $text = substr($text, 0, -1);
            $pdf->Cell($width, 8, $text, 1);
        }
        $pdf->Ln();
    }
    $pdf->Output('D', "$type-report.pdf");
    exit;
}

$query = http_build_query(compact('type', 'from', 'to', 'role'));
?>
<div class="dash-head">
    <div>
        <h1>Reports</h1>
        <p>Choose a report and dates, then export it</p>
    </div>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="stats">
    <?php $about = ['rentals' => 'Bookings by start date', 'payments' => 'Money by payment date', 'users' => 'Accounts by join date'];
    foreach (array_keys($reports) as $t): ?>
        <a href="reports.php?<?= htmlspecialchars(http_build_query(['type' => $t, 'from' => $from, 'to' => $to])) ?>"
           class="panel stat <?= $t === $type ? 'on' : '' ?>">
            <strong class="fs-4"><?= ucfirst($t) ?></strong>
            <span><?= $about[$t] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <form class="row g-3 align-items-end">
        <input type="hidden" name="type" value="<?= $type ?>">
        <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control"></div>
        <?php if ($type === 'users'): ?>
            <div class="col-md-3"><label class="form-label">User type</label><select name="role" class="form-select">
                <option value="">All</option>
                <?php foreach (['Admin', 'Staff', 'Customer'] as $r): ?>
                    <option <?= $r === $role ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="col-md-3"><button class="btn btn-primary w-100">Show report</button></div>
    </form>
</section>

<?php if (!$error): ?>
    <section class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="mb-0"><?= ucfirst($type) ?>: <?= count($rows) ?> record(s)</h2>
            <div>
                <a href="reports.php?<?= htmlspecialchars($query) ?>&amp;export=csv" class="btn btn-outline-success">Export CSV</a>
                <a href="reports.php?<?= htmlspecialchars($query) ?>&amp;export=pdf" class="btn btn-outline-danger">Export PDF</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <tr><?php foreach ($columns as $c): ?><th><?= $c ?></th><?php endforeach; ?></tr>
                <?php foreach ($rows as $row): ?>
                    <tr><?php foreach ($row as $value): ?><td><?= htmlspecialchars((string) $value) ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="<?= count($columns) ?>">Nothing in this date range.</td></tr><?php endif; ?>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require 'footer.php'; ?>