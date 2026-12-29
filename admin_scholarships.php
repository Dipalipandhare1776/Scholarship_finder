<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/security.php";

$studentId = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Admin';
$userRole = getCurrentUserRole($conn, $studentId);

// 1. Admin-only access check
if ($userRole !== 'admin') {
    http_response_code(403);
    renderAppHead('Access Denied');
    echo '<body>';
    renderTaskbar('admin', $studentName, $userRole, true);
    echo '<main class="page-wrapper"><div class="notice error">Admins only.</div><a href="dashboard.php" class="btn btn-primary btn-sm">Dashboard</a></main>';
    renderFooter();
    exit('</body></html>');
}

$csvHeaders = [
    'scholarship_name', 'provider', 'description', 'category', 'state',
    'max_income', 'min_percentage', 'education_level', 'eligible_courses',
    'application_link', 'deadline'
];

// 2. Sample CSV template download
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="scholarmatch_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $csvHeaders);
    fputcsv($out, ['Sample Scholarship', 'Govt of Maharashtra', 'Description here', 'OBC', 'Maharashtra', '150000', '50', 'Post-Matric', 'All courses', 'https://mahadbt.maharashtra.gov.in/', '2027-03-31']);
    fclose($out);
    exit();
}

$flash = getFlash();
$activeTab = ($_GET['tab'] ?? 'manual') === 'csv' ? 'csv' : 'manual';
$editing = null;

// 3. Handle Delete, Manual Add/Edit, and CSV Import
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header("Location: admin_scholarships.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM scholarships WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        setFlash('info', 'Scholarship deleted.');
        header("Location: admin_scholarships.php");
        exit();
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $vals = array_map(fn($k) => trim((string)($_POST[$k] ?? '')), $csvHeaders);
        foreach ([5, 6, 10] as $i) { // optional: max_income, min_percentage, deadline
            if ($vals[$i] === '') $vals[$i] = null;
        }

        if ($vals[0] === '') {
            setFlash('error', 'Scholarship name is required.');
        } elseif ($vals[5] !== null && (!is_numeric($vals[5]) || $vals[5] < 0)) {
            setFlash('error', 'Enter a valid max income.');
        } elseif ($vals[6] !== null && (!is_numeric($vals[6]) || $vals[6] < 0 || $vals[6] > 100)) {
            setFlash('error', 'Percentage must be between 0 and 100.');
        } elseif ($id > 0) {
            $stmt = $conn->prepare("UPDATE scholarships SET scholarship_name=?, provider=?, description=?, category=?, state=?, max_income=?, min_percentage=?, education_level=?, eligible_courses=?, application_link=?, deadline=? WHERE id=?");
            $vals[] = $id;
            $stmt->bind_param("sssssssssssi", ...$vals);
            $stmt->execute();
            $stmt->close();
            setFlash('success', 'Scholarship updated.');
        } else {
            $stmt = $conn->prepare("INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssssssss", ...$vals);
            $stmt->execute();
            $stmt->close();
            setFlash('success', 'Scholarship added.');
        }
        header("Location: admin_scholarships.php?tab=manual");
        exit();
    }

    if ($action === 'import_csv' && isset($_FILES['csv_file'])) {
        $activeTab = 'csv';
        $file = $_FILES['csv_file']['error'] === UPLOAD_ERR_OK ? fopen($_FILES['csv_file']['tmp_name'], 'r') : false;
        $header = $file ? fgetcsv($file) : false;
        if (!empty($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        if (!$file || $header !== $csvHeaders) {
            setFlash('error', 'Upload a valid CSV matching the 11 required column headers.');
        } else {
            $stmt = $conn->prepare("INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline) SELECT ?,?,?,?,?,?,?,?,?,?,? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = ?)");
            $added = 0; $skipped = 0;
            while (($row = fgetcsv($file)) !== false) {
                if (count($row) !== 11 || trim((string)$row[0]) === '') { $skipped++; continue; }
                $row = array_map(fn($v) => trim((string)$v), $row);
                foreach ([5, 6, 10] as $i) if ($row[$i] === '') $row[$i] = null;
                $row[] = $row[0];
                $stmt->bind_param("ssssssssssss", ...$row);
                if ($stmt->execute() && $stmt->affected_rows > 0) $added++; else $skipped++;
            }
            $stmt->close();
            setFlash($added > 0 ? 'success' : 'info', "$added imported, $skipped skipped (duplicates or invalid rows).");
        }
        if ($file) fclose($file);
        header("Location: admin_scholarships.php?tab=csv");
        exit();
    }
}

// 4. Load edit record, stats, and all scholarships
if (isset($_GET['edit'])) {
    $activeTab = 'manual';
    $eStmt = $conn->prepare("SELECT * FROM scholarships WHERE id = ?");
    $editId = (int)$_GET['edit'];
    $eStmt->bind_param("i", $editId);
    $eStmt->execute();
    $editing = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
}

$totalStudents = (int)$conn->query("SELECT COUNT(*) c FROM students")->fetch_assoc()['c'];
$totalProfiles = (int)$conn->query("SELECT COUNT(*) c FROM student_profiles")->fetch_assoc()['c'];
$totalSaved = (int)$conn->query("SELECT COUNT(*) c FROM saved_scholarships")->fetch_assoc()['c'];
$scholarships = $conn->query("SELECT * FROM scholarships ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

renderAppHead('Admin Panel');
?>
<body>
<?php renderTaskbar('admin', $studentName, $userRole, true); ?>

<main class="page-wrapper admin-page">
    <div class="page-header">
        <div>
            <span class="eyebrow">Admin</span>
            <h1 class="page-title">Manage Scholarships</h1>
            <p class="page-subtitle">Add schemes manually, import a CSV file, or edit existing records.</p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_scholarships.php?download_template=1" class="btn btn-success btn-sm">&#8595; Sample CSV</a>
            <a href="scholarships.php" class="btn btn-secondary btn-sm">Student View</a>
        </div>
    </div>

    <?php renderFlashNotice($flash); ?>

    <section class="stats-grid">
        <div class="stat-card"><div><div class="stat-label">Students</div><div class="stat-value"><?= $totalStudents ?></div></div></div>
        <div class="stat-card"><div><div class="stat-label">Profiles</div><div class="stat-value"><?= $totalProfiles ?></div></div></div>
        <div class="stat-card"><div><div class="stat-label">Scholarships</div><div class="stat-value"><?= count($scholarships) ?></div></div></div>
        <div class="stat-card"><div><div class="stat-label">Saved</div><div class="stat-value"><?= $totalSaved ?></div></div></div>
    </section>

    <div class="admin-tabs">
        <button type="button" class="admin-tab <?= $activeTab === 'manual' ? 'active' : '' ?>" onclick="showTab('manual', this)">+ Add / Edit Manually</button>
        <button type="button" class="admin-tab <?= $activeTab === 'csv' ? 'active' : '' ?>" onclick="showTab('csv', this)">&#8593; Import CSV</button>
    </div>

    <!-- Manual Add / Edit Form -->
    <form method="POST" action="admin_scholarships.php" class="card admin-panel <?= $activeTab === 'manual' ? 'active' : '' ?>" id="tab-manual" style="margin-bottom:24px;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

        <div class="journey-header">
            <h2><?= $editing ? 'Edit Scholarship #' . (int)$editing['id'] : 'Add Scholarship Manually' ?></h2>
            <?php if ($editing): ?><a href="admin_scholarships.php" class="btn btn-secondary btn-sm">Cancel</a><?php endif; ?>
        </div>

        <div class="form-grid">
            <div class="form-group full"><label>Scholarship Name *</label><input type="text" name="scholarship_name" required value="<?= htmlspecialchars($editing['scholarship_name'] ?? '') ?>"></div>
            <div class="form-group"><label>Provider</label><input type="text" name="provider" value="<?= htmlspecialchars($editing['provider'] ?? '') ?>"></div>
            <div class="form-group"><label>State</label><input type="text" name="state" value="<?= htmlspecialchars($editing['state'] ?? 'Maharashtra') ?>"></div>
            <div class="form-group"><label>Category</label><input type="text" name="category" placeholder="SC, OBC, SEBC, Open/EBC" value="<?= htmlspecialchars($editing['category'] ?? '') ?>"></div>
            <div class="form-group"><label>Education Level</label><input type="text" name="education_level" placeholder="Post-Matric, UG, PG" value="<?= htmlspecialchars($editing['education_level'] ?? '') ?>"></div>
            <div class="form-group"><label>Max Income (&#8377;)</label><input type="number" name="max_income" min="0" value="<?= htmlspecialchars($editing['max_income'] ?? '') ?>"></div>
            <div class="form-group"><label>Min Percentage (%)</label><input type="number" name="min_percentage" min="0" max="100" step="0.01" value="<?= htmlspecialchars($editing['min_percentage'] ?? '') ?>"></div>
            <div class="form-group"><label>Deadline</label><input type="date" name="deadline" value="<?= htmlspecialchars($editing['deadline'] ?? '') ?>"></div>
            <div class="form-group"><label>Official Link</label><input type="text" name="application_link" placeholder="https://..." value="<?= htmlspecialchars($editing['application_link'] ?? '') ?>"></div>
            <div class="form-group full"><label>Eligible Courses</label><input type="text" name="eligible_courses" value="<?= htmlspecialchars($editing['eligible_courses'] ?? '') ?>"></div>
            <div class="form-group full"><label>Description</label><textarea name="description" rows="2"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea></div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Scholarship' ?></button>
        </div>
    </form>

    <!-- CSV Import Form -->
    <form method="POST" action="admin_scholarships.php?tab=csv" enctype="multipart/form-data" class="card admin-panel <?= $activeTab === 'csv' ? 'active' : '' ?>" id="tab-csv" style="margin-bottom:24px;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="import_csv">
        <label for="csv_file" class="admin-upload-box">
            <strong>Choose a UTF-8 CSV file</strong>
            <span>Required columns: <?= implode(', ', $csvHeaders) ?></span>
            <input id="csv_file" type="file" name="csv_file" accept=".csv" required>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Import CSV</button>
            <a href="admin_scholarships.php?download_template=1" class="btn btn-secondary">Download Sample CSV</a>
        </div>
    </form>

    <!-- All Scholarships Table -->
    <section class="card">
        <h3 style="margin-bottom:12px;">All Scholarships (<?= count($scholarships) ?>)</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Name</th><th>State</th><th>Category</th><th>Income</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($scholarships as $row): ?>
                        <tr>
                            <td>#<?= (int)$row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['scholarship_name']) ?></strong></td>
                            <td><span class="badge badge-blue"><?= htmlspecialchars($row['state'] ?: '—') ?></span></td>
                            <td><?= htmlspecialchars($row['category'] ?: '—') ?></td>
                            <td><?= $row['max_income'] !== null ? '&#8377;' . number_format((float)$row['max_income']) : 'Verify' ?></td>
                            <td>
                                <div class="admin-row-actions">
                                    <a href="admin_scholarships.php?edit=<?= (int)$row['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="admin_scholarships.php" onsubmit="return confirm('Delete this scholarship?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php renderFooter(); ?>
<script>
function showTab(name, btn) {
    document.querySelectorAll('.admin-tab, .admin-panel').forEach(el => el.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + name).classList.add('active');
}
</script>
</body>
</html>
