<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/includes/matcher.php";

$studentId = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Admin';
$userRole = getCurrentUserRole($conn, $studentId);

if ($userRole !== 'admin') {
    http_response_code(403);
    renderAppHead('Access Denied');
    echo '<body>';
    renderTaskbar('admin', $studentName, $userRole, true);
    echo '<main class="page-wrapper"><div class="notice error"><div><strong>Access Denied:</strong> Only administrators can access scholarship management.</div></div><a href="dashboard.php" class="btn btn-primary btn-sm">Back to Dashboard</a></main>';
    renderFooter();
    echo '</body></html>';
    exit();
}

$flash = getFlash();
$editing = null;

// Handle Add / Edit / Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Security token expired. Please try again.');
        header("Location: admin_scholarships.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = $conn->prepare("DELETE FROM scholarships WHERE id = ?");
            $del->bind_param("i", $id);
            if ($del->execute() && $del->affected_rows > 0) {
                setFlash('info', 'Scholarship deleted successfully.');
            } else {
                setFlash('error', 'Could not delete scholarship.');
            }
            $del->close();
        }
        header("Location: admin_scholarships.php");
        exit();
    } elseif ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['scholarship_name'] ?? ''));
        $provider = trim((string)($_POST['provider'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));
        $state = trim((string)($_POST['state'] ?? ''));
        $incomeRaw = trim((string)($_POST['max_income'] ?? ''));
        $pctRaw = trim((string)($_POST['min_percentage'] ?? ''));
        $eduLevel = trim((string)($_POST['education_level'] ?? ''));
        $eligibleCourses = trim((string)($_POST['eligible_courses'] ?? ''));
        $appLink = trim((string)($_POST['application_link'] ?? ''));
        $deadlineRaw = trim((string)($_POST['deadline'] ?? ''));

        $income = $incomeRaw === '' ? null : $incomeRaw;
        $pct = $pctRaw === '' ? null : $pctRaw;
        $deadline = $deadlineRaw === '' ? null : $deadlineRaw;

        if ($name === '') {
            setFlash('error', 'Scholarship name is required.');
        } elseif ($income !== null && (!is_numeric($income) || (float)$income < 0)) {
            setFlash('error', 'Max income must be a valid non-negative number.');
        } elseif ($pct !== null && (!is_numeric($pct) || (float)$pct < 0 || (float)$pct > 100)) {
            setFlash('error', 'Minimum percentage must be between 0 and 100.');
        } elseif ($deadline !== null && (!DateTime::createFromFormat('Y-m-d', $deadline))) {
            setFlash('error', 'Deadline must be in YYYY-MM-DD format.');
        } elseif ($appLink !== '' && !filter_var($appLink, FILTER_VALIDATE_URL)) {
            setFlash('error', 'Application link must be a valid URL starting with https:// or http://.');
        } else {
            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE scholarships SET
                     scholarship_name = ?, provider = ?, description = ?, category = ?,
                     state = ?, max_income = ?, min_percentage = ?, education_level = ?,
                     eligible_courses = ?, application_link = ?, deadline = ?
                     WHERE id = ?"
                );
                $stmt->bind_param(
                    "sssssssssssi",
                    $name, $provider, $description, $category, $state,
                    $income, $pct, $eduLevel, $eligibleCourses, $appLink, $deadline, $id
                );
                if ($stmt->execute()) {
                    setFlash('success', 'Updated "' . $name . '".');
                } else {
                    setFlash('error', 'Failed to update scholarship.');
                }
                $stmt->close();
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO scholarships
                    (scholarship_name, provider, description, category, state,
                     max_income, min_percentage, education_level,
                     eligible_courses, application_link, deadline)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    "sssssssssss",
                    $name, $provider, $description, $category, $state,
                    $income, $pct, $eduLevel, $eligibleCourses, $appLink, $deadline
                );
                if ($stmt->execute()) {
                    setFlash('success', 'Added "' . $name . '" successfully.');
                } else {
                    setFlash('error', 'Failed to add scholarship.');
                }
                $stmt->close();
            }
        }
        header("Location: admin_scholarships.php");
        exit();
    }
}

// Edit mode lookup
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM scholarships WHERE id = ?");
    $eStmt->bind_param("i", $editId);
    $eStmt->execute();
    $editing = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
}

// Admin analytics
$stats = [
    'students' => 0,
    'profiles' => 0,
    'scholarships' => 0,
    'saved' => 0,
    'applications' => 0,
];
foreach ([
    'students' => 'SELECT COUNT(*) c FROM students',
    'profiles' => 'SELECT COUNT(*) c FROM student_profiles',
    'scholarships' => 'SELECT COUNT(*) c FROM scholarships',
    'saved' => 'SELECT COUNT(*) c FROM saved_scholarships',
    'applications' => 'SELECT COUNT(*) c FROM applications',
] as $k => $q) {
    $r = $conn->query($q);
    if ($r) {
        $stats[$k] = (int)$r->fetch_assoc()['c'];
    }
}

// All scholarships list
$listRes = $conn->query("SELECT * FROM scholarships ORDER BY id DESC");
$scholarships = $listRes ? $listRes->fetch_all(MYSQLI_ASSOC) : [];

// Most saved scholarships
$topRes = $conn->query(
    "SELECT s.scholarship_name, COUNT(ss.id) AS save_count
     FROM saved_scholarships ss
     INNER JOIN scholarships s ON s.id = ss.scholarship_id
     GROUP BY s.id, s.scholarship_name
     ORDER BY save_count DESC
     LIMIT 5"
);
$topSaved = $topRes ? $topRes->fetch_all(MYSQLI_ASSOC) : [];

renderAppHead('Admin Scholarship Manager');
?>
<body>
<?php renderTaskbar('admin', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Administration</span>
            <h1 class="page-title">Manage Scholarships</h1>
            <p class="page-subtitle">Add, edit, or remove individual scholarships and monitor student activity across ScholarMatch.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="import_scholarships.php" class="btn btn-dark btn-sm">Bulk Import CSV</a>
            <a href="scholarships.php" class="btn btn-secondary btn-sm">View Student Directory</a>
        </div>
    </div>

    <?php renderFlashNotice($flash); ?>

    <!-- Admin Analytics -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
            <div>
                <div class="stat-label">Registered Students</div>
                <div class="stat-value"><?= $stats['students'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="stat-label">Profiles Saved</div>
                <div class="stat-value"><?= $stats['profiles'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon navy" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13"/></svg>
            </div>
            <div>
                <div class="stat-label">Total Scholarships</div>
                <div class="stat-value"><?= $stats['scholarships'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </div>
            <div>
                <div class="stat-label">Saved / Tracked</div>
                <div class="stat-value"><?= $stats['saved'] ?> / <?= $stats['applications'] ?></div>
            </div>
        </div>
    </section>

    <!-- Add / Edit Form -->
    <div class="profile-layout" style="margin-bottom: 28px;">
        <form method="POST" action="admin_scholarships.php" class="card">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

            <div class="journey-header">
                <h2 style="margin: 0; font-size: 18px; color: var(--navy-900);">
                    <?= $editing ? 'Edit Scholarship #' . (int)$editing['id'] : 'Add New Scholarship' ?>
                </h2>
                <?php if ($editing): ?>
                    <a href="admin_scholarships.php" class="btn btn-secondary btn-sm">Cancel Edit</a>
                <?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="scholarship_name">Scholarship Name <span class="req">*</span></label>
                    <input id="scholarship_name" type="text" name="scholarship_name" required maxlength="255"
                           value="<?= htmlspecialchars($editing['scholarship_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="provider">Provider / Department</label>
                    <input id="provider" type="text" name="provider" maxlength="255"
                           value="<?= htmlspecialchars($editing['provider'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="state">State</label>
                    <input id="state" type="text" name="state" placeholder="Maharashtra or All India"
                           value="<?= htmlspecialchars($editing['state'] ?? 'Maharashtra') ?>">
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <input id="category" type="text" name="category" placeholder="SC, OBC, Open/EBC, All categories"
                           value="<?= htmlspecialchars($editing['category'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="education_level">Education Level</label>
                    <input id="education_level" type="text" name="education_level" placeholder="Post-Matric, Higher Education, UG"
                           value="<?= htmlspecialchars($editing['education_level'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="max_income">Max Income (&#8377;)</label>
                    <input id="max_income" type="number" name="max_income" min="0" step="1"
                           value="<?= htmlspecialchars($editing['max_income'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="min_percentage">Min Percentage (%)</label>
                    <input id="min_percentage" type="number" name="min_percentage" min="0" max="100" step="0.01"
                           value="<?= htmlspecialchars($editing['min_percentage'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="deadline">Application Deadline</label>
                    <input id="deadline" type="date" name="deadline"
                           value="<?= htmlspecialchars($editing['deadline'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="application_link">Official Portal URL</label>
                    <input id="application_link" type="text" name="application_link" placeholder="https://mahadbt.maharashtra.gov.in/"
                           value="<?= htmlspecialchars($editing['application_link'] ?? '') ?>">
                </div>

                <div class="form-group full">
                    <label for="eligible_courses">Eligible Courses</label>
                    <input id="eligible_courses" type="text" name="eligible_courses"
                           value="<?= htmlspecialchars($editing['eligible_courses'] ?? '') ?>">
                </div>

                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Scholarship' ?></button>
            </div>
        </form>

        <aside style="display: grid; gap: 20px;">
            <div class="card tips-card">
                <h3>Most Saved Schemes</h3>
                <?php if (empty($topSaved)): ?>
                    <p style="font-size: 13.5px; color: var(--slate-500); margin: 0;">No bookmarks yet.</p>
                <?php else: ?>
                    <ul class="tips-list" style="list-style: none; padding-left: 0;">
                        <?php foreach ($topSaved as $ts): ?>
                            <li style="display: flex; justify-content: space-between; gap: 10px;">
                                <span><?= htmlspecialchars($ts['scholarship_name']) ?></span>
                                <span class="badge badge-blue"><?= (int)$ts['save_count'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="card tips-card">
                <h3>Bulk Management</h3>
                <p style="font-size: 13.5px; margin-bottom: 12px;">Have multiple verified schemes? Use the CSV importer with the downloadable template.</p>
                <a href="import_scholarships.php" class="btn btn-dark btn-sm btn-block">Open CSV Importer</a>
            </div>
        </aside>
    </div>

    <!-- Scholarships Table -->
    <section class="card">
        <h2 style="margin: 0 0 14px; font-size: 18px; color: var(--navy-900);">All Database Scholarships (<?= count($scholarships) ?>)</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Scholarship Name</th>
                        <th>State</th>
                        <th>Category</th>
                        <th>Max Income</th>
                        <th>Deadline</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scholarships as $row): ?>
                        <?php $dbBadge = getDeadlineBadge($row['deadline'] ?? ''); ?>
                        <tr>
                            <td>#<?= (int)$row['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['scholarship_name']) ?></strong>
                                <div style="font-size: 12px; color: var(--slate-500);"><?= htmlspecialchars($row['provider'] ?: '—') ?></div>
                            </td>
                            <td><span class="badge badge-blue"><?= htmlspecialchars($row['state'] ?: '—') ?></span></td>
                            <td><?= htmlspecialchars($row['category'] ?: '—') ?></td>
                            <td><?= $row['max_income'] !== null ? '&#8377;' . number_format((float)$row['max_income']) : 'Verify' ?></td>
                            <td>
                                <?php if ($dbBadge): ?>
                                    <span class="badge <?= $dbBadge['class'] ?>"><?= htmlspecialchars($dbBadge['label']) ?></span>
                                <?php else: ?>
                                    <span style="font-size: 12.5px; color: var(--slate-500);">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: nowrap;">
                                    <a href="admin_scholarships.php?edit=<?= (int)$row['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="admin_scholarships.php" onsubmit="return confirm('Delete this scholarship permanently?');">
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
</body>
</html>
