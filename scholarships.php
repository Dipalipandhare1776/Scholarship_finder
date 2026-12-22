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
$studentName = $_SESSION['student_name'] ?? 'Student';
$userRole = getCurrentUserRole($conn, $studentId);
$flash = getFlash();

$search = trim($_GET['search'] ?? '');
$stateFilter = trim($_GET['state'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$conditions = [];
$params = [];
$types = "";

if ($search !== '') {
    $conditions[] = "(scholarship_name LIKE ? OR provider LIKE ? OR description LIKE ? OR category LIKE ? OR state LIKE ?)";
    $kw = "%" . $search . "%";
    array_push($params, $kw, $kw, $kw, $kw, $kw);
    $types .= "sssss";
}
if ($stateFilter !== '') {
    $conditions[] = "state = ?";
    $params[] = $stateFilter;
    $types .= "s";
}
if ($categoryFilter !== '') {
    $catKey = strtolower($categoryFilter);
    if ($catKey === 'general' || $catKey === 'open') {
        $conditions[] = "(category = ? OR category LIKE '%Open%' OR category LIKE '%General%' OR category LIKE '%All categories%')";
        $params[] = $categoryFilter;
        $types .= "s";
    } else {
        $conditions[] = "(category = ? OR category LIKE ?)";
        $params[] = $categoryFilter;
        $params[] = "%" . $categoryFilter . "%";
        $types .= "ss";
    }
}

$sql = "SELECT * FROM scholarships";
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY scholarship_name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;

// Saved & tracked lookup maps
$savedIds = [];
$sStmt = $conn->prepare("SELECT scholarship_id FROM saved_scholarships WHERE student_id = ?");
$sStmt->bind_param("i", $studentId);
$sStmt->execute();
$sr = $sStmt->get_result();
while ($row = $sr->fetch_assoc()) {
    $savedIds[(int)$row['scholarship_id']] = true;
}
$sStmt->close();

$trackedMap = [];
$aStmt = $conn->prepare("SELECT scholarship_id, status FROM applications WHERE student_id = ? ORDER BY id ASC");
$aStmt->bind_param("i", $studentId);
$aStmt->execute();
$ar = $aStmt->get_result();
while ($row = $ar->fetch_assoc()) {
    $trackedMap[(int)$row['scholarship_id']] = $row['status'];
}
$aStmt->close();

// Populate filter dropdowns (always include standard Maharashtra categories including SEBC)
$stateOptions = [];
$sRes = $conn->query("SELECT DISTINCT state FROM scholarships WHERE state IS NOT NULL AND state <> '' ORDER BY state ASC");
while ($sRes && ($row = $sRes->fetch_assoc())) {
    $stateOptions[] = $row['state'];
}

$standardCategories = ['General', 'OBC', 'SC', 'ST', 'VJNT', 'SBC', 'SEBC', 'EWS', 'EBC', 'Minority', 'PwD (Disability)'];
$categoryOptions = $standardCategories;
$cRes = $conn->query("SELECT DISTINCT category FROM scholarships WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");
while ($cRes && ($row = $cRes->fetch_assoc())) {
    $val = trim($row['category']);
    $exists = false;
    foreach ($categoryOptions as $existing) {
        if (strcasecmp($existing, $val) === 0) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        $categoryOptions[] = $val;
    }
}
natcasesort($categoryOptions);
$categoryOptions = array_values($categoryOptions);

$returnUrl = 'scholarships.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

renderAppHead('All Scholarships');
?>
<body>
<?php renderTaskbar('scholarships', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Scholarship Directory</span>
            <h1 class="page-title">All Scholarships</h1>
            <p class="page-subtitle">Browse, bookmark, and track genuine Maharashtra, Central, AICTE, and foundation scholarships.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="my_scholarships.php" class="btn btn-secondary btn-sm">Saved &amp; Tracker (<?= count($savedIds) ?>)</a>
            <a href="check_scholarships.php" class="btn btn-success btn-sm">Match My Profile &rarr;</a>
        </div>
    </div>

    <?php renderFlashNotice($flash); ?>

    <form method="GET" action="scholarships.php" class="filter-bar">
        <input type="text" name="search" class="search-input"
               placeholder="Search by scholarship name, provider, category, or state..."
               value="<?= htmlspecialchars($search) ?>">

        <select name="state" aria-label="Filter by state">
            <option value="">All States</option>
            <?php foreach ($stateOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= $stateFilter === $opt ? 'selected' : '' ?>>
                    <?= htmlspecialchars($opt) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="category" aria-label="Filter by category">
            <option value="">All Categories</option>
            <?php foreach ($categoryOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= $categoryFilter === $opt ? 'selected' : '' ?>>
                    <?= htmlspecialchars($opt) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn-primary" type="submit">Apply Filters</button>
        <?php if ($search !== '' || $stateFilter !== '' || $categoryFilter !== ''): ?>
            <a href="scholarships.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <p style="margin: 0 0 18px; font-weight: 600; color: var(--slate-700);">
        Showing <?= (int)$total ?> scholarship<?= $total === 1 ? '' : 's' ?>
    </p>

    <?php if ($total > 0): ?>
        <div class="card-grid">
            <?php while ($item = $result->fetch_assoc()): ?>
                <?php
                $sid = (int)$item['id'];
                $isSaved = isset($savedIds[$sid]);
                $status = $trackedMap[$sid] ?? null;
                $deadlineBadge = getDeadlineBadge($item['deadline'] ?? '');
                ?>
                <article class="card hoverable">
                    <div class="badge-row">
                        <span class="badge badge-blue"><?= htmlspecialchars($item['state'] ?: 'Check Portal') ?></span>
                        <span class="badge badge-slate"><?= htmlspecialchars($item['category'] ?: 'Verify Rules') ?></span>
                        <?php if ($deadlineBadge): ?>
                            <span class="badge <?= $deadlineBadge['class'] ?>"><?= htmlspecialchars($deadlineBadge['label']) ?></span>
                        <?php endif; ?>
                        <?php if ($status): ?>
                            <span class="badge badge-green"><?= htmlspecialchars($status) ?></span>
                        <?php endif; ?>
                    </div>

                    <h3><?= htmlspecialchars($item['scholarship_name']) ?></h3>
                    <p style="font-size: 13px; color: var(--slate-500); margin-bottom: 10px;">
                        <strong>Provider:</strong> <?= htmlspecialchars($item['provider'] ?: 'Not specified') ?>
                    </p>
                    <p style="font-size: 13.5px; margin-bottom: 6px;">
                        <?= htmlspecialchars($item['description'] ?: 'No description available.') ?>
                    </p>

                    <div class="scholarship-meta">
                        <div>
                            <span class="meta-label">Education</span>
                            <span class="meta-value"><?= htmlspecialchars($item['education_level'] ?: 'Verify online') ?></span>
                        </div>
                        <div>
                            <span class="meta-label">Deadline</span>
                            <span class="meta-value">
                                <?= !empty($item['deadline']) ? htmlspecialchars(date('d M Y', strtotime($item['deadline']))) : 'Check portal' ?>
                            </span>
                        </div>
                        <div>
                            <span class="meta-label">Max Income</span>
                            <span class="meta-value">
                                <?= $item['max_income'] !== null ? '&#8377;' . number_format((float)$item['max_income']) : 'Verify portal' ?>
                            </span>
                        </div>
                        <div>
                            <span class="meta-label">Min Percentage</span>
                            <span class="meta-value">
                                <?= $item['min_percentage'] !== null ? htmlspecialchars($item['min_percentage']) . '%' : 'Verify portal' ?>
                            </span>
                        </div>
                    </div>

                    <div class="card-footer-action">
                        <?php if (!empty($item['application_link'])): ?>
                            <a href="<?= htmlspecialchars($item['application_link']) ?>"
                               target="_blank" rel="noopener noreferrer"
                               class="btn btn-primary btn-sm">
                                Official Site &#8599;
                            </a>
                        <?php endif; ?>

                        <form method="POST" action="scholarship_action.php" style="display: inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_save">
                            <input type="hidden" name="scholarship_id" value="<?= $sid ?>">
                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($returnUrl) ?>">
                            <button type="submit" class="btn <?= $isSaved ? 'btn-dark' : 'btn-secondary' ?> btn-sm">
                                <?= $isSaved ? '&#9733; Saved' : '&#9734; Save' ?>
                            </button>
                        </form>

                        <?php if (!$status): ?>
                            <form method="POST" action="scholarship_action.php" style="display: inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="set_status">
                                <input type="hidden" name="status" value="Interested">
                                <input type="hidden" name="scholarship_id" value="<?= $sid ?>">
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($returnUrl) ?>">
                                <button type="submit" class="btn btn-success btn-sm">+ Track</button>
                            </form>
                        <?php else: ?>
                            <a href="my_scholarships.php" class="btn btn-secondary btn-sm">Manage</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>No scholarships matched your filters</h3>
            <p>Try clearing your search term or switching the state/category filter.</p>
            <a href="scholarships.php" class="btn btn-primary btn-sm">Show All Scholarships</a>
        </div>
    <?php endif; ?>
</main>

<?php renderFooter(); ?>
</body>
</html>
<?php
$stmt->close();
?>
