<?php
require 'db.php';
$error = "";
$editStudent = null;
// Official Sectors & Trades Mapping for CSAMZ TSS
$sectorTrades = [
'ICT and Multimedia' => [
'Software Development',
'Computer System and Architecture'
],
'Construction and Building Services' => [
'Building Construction',
'Plumbing Technology'
],
'Agriculture and Food Processing' => [
'Wood Technology'
]
];
// Helper to resolve sector from trade
function getSectorForTrade($trade, $sectorTrades) {
foreach ($sectorTrades as $sector => $trades) {
if (in_array($trade, $trades, true)) {
return $sector;
}
}
return '';
}
// 1. DELETE STUDENT
if (isset($_GET['delete'])) {
$stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
$stmt->execute([$_GET['delete']]);
header("Location: index.php?msg=Student record deleted successfully!");
exit;
}
// 2. LOAD STUDENT FOR EDITING
if (isset($_GET['edit'])) {
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$_GET['edit']]);
$editStudent = $stmt->fetch(PDO::FETCH_ASSOC);
}
// 3. CREATE OR UPDATE STUDENT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$id = $_POST['id'] ?? '';
$reg_number = trim($_POST['reg_number'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$trade = trim($_POST['trade'] ?? '');
$sector = getSectorForTrade($trade, $sectorTrades);
if (empty($reg_number) || empty($full_name) || empty($email) || empty($trade) || empty($sector)) {
$error = "Please fill in all required fields and choose a valid trade.";
} else {
try {
if ($id) {
$stmt = $pdo->prepare("UPDATE students SET reg_number = ?, full_name = ?, email = ?, sector= ?, trade = ? WHERE id = ?");
$stmt->execute([$reg_number, $full_name, $email, $sector, $trade, $id]);
header("Location: index.php?msg=Student details updated successfully!");
} else {
$stmt = $pdo->prepare("INSERT INTO students (reg_number, full_name, email, sector, trade)VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$reg_number, $full_name, $email, $sector, $trade]);
header("Location: index.php?msg=New student registered successfully!");
}
exit;
} catch (PDOException $e) {
$error = "Duplicate Entry: Registration Number or Email already exists!";
}
}
}
// 4. SEARCH & READ STUDENTS
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
$stmt = $pdo->prepare("SELECT * FROM students WHERE reg_number LIKE ? OR full_name LIKE ? OR sectorLIKE?OR trade LIKE ? ORDER BY id DESC");
$stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
} else {
$stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC");
}
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CSAMZ TSS - Student Management Portal</title>
<!-- Bootstrap 5.3.3 CSS & Bootstrap Icons 1.11.3 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
rel="stylesheet">
<!-- Google Font: Plus Jakarta Sans -->
<link
href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"rel="stylesheet">
<style>
:root {
--brand-navy: #0a2540;
--brand-blue: #1d4ed8;
--brand-blue-dark: #1e3a8a;
--brand-gold: #f59e0b;
--surface-bg: #f1f5f9;
--card-bg: #ffffff;
--text-main: #0f172a;
--text-muted: #64748b;
--border-color: #e2e8f0;
}
body {
background-color: var(--surface-bg);
background-image: radial-gradient(#cbd5e1 0.6px, transparent 0.6px);
background-size: 20px 20px;
font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
color: var(--text-main);
min-height: 100vh;
display: flex;
flex-direction: column;
}
.navbar-custom {
background: linear-gradient(135deg, var(--brand-navy) 0%, var(--brand-blue) 100%);
padding: 1.1rem 0;
border-bottom: 4px solid var(--brand-gold);
box-shadow: 0 10px 25px -5px rgba(10, 37, 64, 0.2);
}
.brand-icon-box {
width: 48px;
height: 48px;
background: rgba(255, 255, 255, 0.14);
backdrop-filter: blur(8px);
border-radius: 14px;
display: flex;
align-items: center;
justify-content: center;
border: 1px solid rgba(255, 255, 255, 0.25);
}
.stat-pill {
background: #ffffff;
color: var(--brand-navy);
font-weight: 700;
font-size: 0.85rem;
padding: 0.55rem 1.15rem;
border-radius: 50px;
box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
display: inline-flex;
align-items: center;
gap: 6px;
}
.card {
background: var(--card-bg);
border: 1px solid rgba(226, 232, 240, 0.9);
border-radius: 18px;
box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.06);
overflow: hidden;
}
.card-header-custom {
padding: 1.2rem 1.5rem;
border-bottom: 1px solid var(--border-color);
}
.card-header-register {
background: linear-gradient(135deg, var(--brand-navy), var(--brand-blue));
color: #ffffff;
}
.card-header-edit {
background: linear-gradient(135deg, #b45309, #f59e0b);
color: #ffffff;
}
.form-label {
font-size: 0.76rem;
font-weight: 700;
text-transform: uppercase;
letter-spacing: 0.5px;
color: var(--text-muted);
margin-bottom: 0.45rem;
}
.input-group-text {
background-color: #f8fafc;
border: 1.5px solid #cbd5e1;
border-right: none;
color: var(--brand-blue);
border-radius: 11px 0 0 11px;
padding: 0.65rem 0.95rem;
}
.form-control, .form-select {
border: 1.5px solid #cbd5e1;
border-radius: 0 11px 11px 0;
padding: 0.65rem 0.95rem;
font-size: 0.92rem;
font-weight: 500;
color: var(--text-main);
transition: all 0.2s ease;
}
.form-control:focus, .form-select:focus {
border-color: var(--brand-blue);
box-shadow: 0 0 0 4px rgba(29, 78, 216, 0.12);
}
.search-box .form-control {
border-radius: 11px 0 0 11px;
border-right: none;
}
.search-box .btn {
border-radius: 0 11px 11px 0;
}
.btn {
border-radius: 11px;
font-weight: 600;
padding: 0.65rem 1.2rem;
font-size: 0.9rem;
transition: all 0.2s ease;
}
.btn-primary {
background: linear-gradient(135deg, var(--brand-blue), var(--brand-blue-dark));
border: none;
}
.btn-primary:hover {
transform: translateY(-1px);
box-shadow: 0 6px 16px rgba(29, 78, 216, 0.3);
}
.btn-warning {
background: linear-gradient(135deg, #f59e0b, #d97706);
border: none;
color: #ffffff;
}
.btn-warning:hover {
color: #ffffff;
transform: translateY(-1px);
box-shadow: 0 6px 16px rgba(217, 119, 6, 0.3);
}
.table {
margin-bottom: 0;
vertical-align: middle;
}
.table thead th {
background-color: #f8fafc;
color: var(--text-muted);
font-weight: 700;
text-transform: uppercase;
font-size: 0.72rem;
letter-spacing: 0.7px;
padding: 1rem 1.25rem;
border-bottom: 1.5px solid var(--border-color);
white-space: nowrap;
}
.table tbody td {
padding: 1rem 1.25rem;
font-size: 0.9rem;
border-bottom: 1px solid #f1f5f9;
}
.table-hover tbody tr:hover {
background-color: #f8fafc;
}
.avatar-circle {
width: 38px;
height: 38px;
border-radius: 10px;
background: linear-gradient(135deg, #dbeafe, #eff6ff);
color: var(--brand-blue);
font-weight: 700;
font-size: 0.85rem;
display: flex;
align-items: center;
justify-content: center;
flex-shrink: 0;
border: 1px solid #bfdbfe;
}
.reg-badge {
font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
font-size: 0.82rem;
font-weight: 700;
background-color: #f1f5f9;
color: var(--brand-navy);
padding: 0.35rem 0.65rem;
border-radius: 8px;
border: 1px solid #cbd5e1;
display: inline-block;
}
/* Sector & Trade Badges */
.trade-pill {
display: inline-flex;
align-items: center;
gap: 5px;
font-size: 0.76rem;
font-weight: 700;
padding: 0.35rem 0.8rem;
border-radius: 50px;
}
.sector-ict { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.sector-const { background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.sector-agri { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.sector-label {
font-size: 0.74rem;
color: var(--text-muted);
font-weight: 600;
margin-top: 3px;
}
.btn-action {
width: 35px;
height: 35px;
padding: 0;
display: inline-flex;
align-items: center;
justify-content: center;
border-radius: 9px;
transition: all 0.15s ease;
}
.btn-action:hover {
transform: translateY(-2px);
}
.alert {
border: none;
border-radius: 12px;
font-weight: 500;
}
footer {
margin-top: auto;
background-color: #ffffff;
border-top: 1px solid var(--border-color);
font-size: 0.85rem;
color: var(--text-muted);
}
</style>
</head>
<body>
<nav class="navbar navbar-dark navbar-custom mb-4">
<div class="container">
<a class="navbar-brand d-flex align-items-center gap-3" href="index.php">
<div class="brand-icon-box">
<i class="bi bi-mortarboard-fill fs-4 text-white"></i>
</div>
<div>
<span class="fw-bold d-block lh-sm fs-5">Collegio Santo Antonio Maria Zaccaria TSS</span><small class="text-white-50" style="font-size: 0.8rem;">Student Administration &amp; RecordsPortal</small>
</div>
</a>
<div class="stat-pill mt-2 mt-md-0">
<i class="bi bi-people-fill text-primary"></i>
<span>Total Students: <?= count($students) ?></span>
</div>
</div>
</nav>
<div class="container pb-5">
<!-- NOTIFICATION ALERTS -->
<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-centermb-4"role="alert">
<i class="bi bi-check-circle-fill me-2 fs-5"></i>
<div><?= htmlspecialchars($_GET['msg']) ?></div>
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show shadow-sm d-flex align-items-center mb-4"role="alert">
<i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
<div><?= htmlspecialchars($error) ?></div>
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
<?php endif; ?>
<div class="row g-4">
<!-- LEFT PANEL: REGISTRATION / EDIT FORM -->
<div class="col-lg-4">
<div class="card">
<div class="card-header-custom <?= $editStudent ? 'card-header-edit' : 'card-headerregister' ?>">
<h6 class="mb-0 fw-bold d-flex align-items-center">
<i class="bi <?= $editStudent ? 'bi-pencil-square' : 'bi-person-plus-fill' ?> me-2fs5"></i>
<?= $editStudent ? 'Edit Student Record' : 'Register New Student' ?>
</h6>
</div>
<div class="card-body p-4">
<form method="POST" action="index.php">
<input type="hidden" name="id" value="<?= htmlspecialchars($editStudent['id'] ??'') ?>">
<div class="mb-3">
<label class="form-label">Registration Number</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-hash"></i></span>
<input type="text" name="reg_number" class="form-control" placeholder="CSAMZ-
2026-06" value="<?= htmlspecialchars($editStudent['reg_number'] ?? '') ?>" required>
</div>
</div>
<div class="mb-3">
<label class="form-label">Full Name</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-person"></i></span>
<input type="text" name="full_name" class="form-control" placeholder="Enterstudent full name" value="<?= htmlspecialchars($editStudent['full_name'] ?? '') ?>" required>
</div>
</div>
<div class="mb-3">
<label class="form-label">Email Address</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-envelope"></i></span>
<input type="email" name="email" class="form-control"
placeholder="student@csamz.edu.rw" value="<?= htmlspecialchars($editStudent['email'] ?? '') ?>" required></div>
</div>
<div class="mb-4">
<label class="form-label">Assigned Sector &amp; Trade</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-book"></i></span>
<select name="trade" class="form-select" required>
<option value="">-- Choose Sector &amp; Trade --</option>
<?php
$selectedTrade = $editStudent['trade'] ?? '';
foreach ($sectorTrades as $sectorName => $trades):
?>
<optgroup label="Sector: <?= htmlspecialchars($sectorName) ?>"><?php foreach ($trades as $t): ?>
<option value="<?= htmlspecialchars($t) ?>" <?=
($selectedTrade === $t) ? 'selected' : '' ?>>
<?= htmlspecialchars($t) ?>
</option>
<?php endforeach; ?>
</optgroup>
<?php endforeach; ?>
</select>
</div>
</div>
<div class="d-grid gap-2">
<button type="submit" class="btn <?= $editStudent ? 'btn-warning' : 'btnprimary' ?>">
<i class="bi <?= $editStudent ? 'bi-check2-circle' : 'bi-save' ?> me-1"></i><?= $editStudent ? 'Update Student' : 'Save Student' ?>
</button>
<?php if ($editStudent): ?>
<a href="index.php" class="btn btn-outline-secondary">
<i class="bi bi-x-circle me-1"></i> Cancel Edit
</a>
<?php endif; ?>
</div>
</form>
</div>
</div>
</div>
<!-- RIGHT PANEL: SEARCH BAR & DIRECTORY TABLE -->
<div class="col-lg-8">
<div class="card">
<div class="card-header-custom bg-white d-flex flex-column flex-md-row justify-content-betweenalign-items-md-center gap-3">
<h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
<i class="bi bi-journal-text text-primary me-2 fs-5"></i>
Enrolled Students Directory
</h6>
<form method="GET" action="index.php" class="d-flex gap-2">
<div class="input-group search-box">
<input type="text" name="search" class="form-control" placeholder="Search name,reg no, sector, trade..." value="<?= htmlspecialchars($search) ?>">
<button type="submit" class="btn btn-primary">
<i class="bi bi-search"></i>
</button>
</div>
<?php if ($search !== ''): ?>
<a href="index.php" class="btn btn-outline-secondary" title="Reset Search"><i class="bi bi-arrow-counterclockwise"></i>
</a>
<?php endif; ?>
</form>
</div>
<div class="table-responsive">
<table class="table table-hover">
<thead>
<tr>
<th>Reg Number</th>
<th>Student Details</th>
<th>Sector &amp; Trade</th>
<th class="text-end">Actions</th>
</tr>
</thead>
<tbody>
<?php if (count($students) > 0): ?>
<?php foreach ($students as $student): ?>
<?php
$sector = $student['sector'] ?? getSectorForTrade($student['trade'],$sectorTrades);
$badgeClass = 'sector-ict';
if ($sector === 'Construction and Building Services') $badgeClass ='sector-const';
elseif ($sector === 'Agriculture and Food Processing') $badgeClass ='sector-agri';
$words = preg_split('/\s+/', trim($student['full_name']));
$firstInitial = strtoupper(substr($words[0] ?? '', 0, 1));
$secondInitial = strtoupper(substr($words[1] ?? '', 0, 1));
$initials = $firstInitial . $secondInitial;
?>
<tr>
<td>
<span class="reg-badge"><?=
htmlspecialchars($student['reg_number']) ?></span>
</td>
<td>
<div class="d-flex align-items-center gap-3">
<div class="avatar-circle"><?=
htmlspecialchars($initials) ?></div>
<div>
<div class="fw-bold text-dark"><?=
htmlspecialchars($student['full_name']) ?></div>
<small class="text-muted"><?=
htmlspecialchars($student['email']) ?></small>
</div>
</div>
</td>
<td>
<span class="trade-pill <?= $badgeClass ?>">
<?= htmlspecialchars($student['trade']) ?>
</span>
<div class="sector-label">
<i class="bi bi-diagram-3 me-1"></i><?=
htmlspecialchars($sector) ?>
</div>
</td>
<td class="text-end">
<a href="index.php?edit=<?= (int)$student['id'] ?>" class="btnbtn-sm btn-outline-primary btn-action me-1" title="Edit Student">
<i class="bi bi-pencil-fill"></i>
</a>
<a href="index.php?delete=<?= (int)$student['id'] ?>" class="btnbtn-sm btn-outline-danger btn-action" title="Delete Student" onclick="return confirm('Are you sure you wanttodelete this student record?');">
<i class="bi bi-trash-fill"></i>
</a>
</td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr>
<td colspan="4" class="text-center py-5 text-muted">
<i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
<p class="mb-0 fw-semibold">No student records found.</p>
<?php if ($search !== ''): ?>
<small>Try clearing your search filter.</small>
<?php endif; ?>
</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
<footer class="py-3 text-center">
<div class="container">
&copy; <?= date('Y') ?> <strong>Collegio Santo Antonio Maria Zaccaria TSS</strong> &mdash; StudentRecords Portal
</div>
</footer>
<!-- Bootstrap 5.3.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>