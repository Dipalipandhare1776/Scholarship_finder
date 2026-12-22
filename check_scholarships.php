<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/districts.php";
require_once __DIR__ . "/includes/matcher.php";
require_once __DIR__ . "/includes/security.php";

$studentId = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$userRole = getCurrentUserRole($conn, $studentId);
$flash = getFlash();

$profile = null;
$matchedSchemes = [];
$unmatchedSchemes = [];
$search = trim($_GET['search'] ?? '');
$showUnmatched = isset($_GET['show_all']) && $_GET['show_all'] === '1';
$message = "";

$stmt = $conn->prepare("SELECT * FROM student_profiles WHERE student_id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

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

if (!$profile) {
    $message = "Please complete your student profile first so ScholarMatch can calculate your eligibility scores.";
} else {
    $result = $conn->query("SELECT * FROM scholarships ORDER BY scholarship_name ASC");
    while ($result && ($scholarship = $result->fetch_assoc())) {
        if ($search !== '' &&
            stripos($scholarship['scholarship_name'] . ' ' . ($scholarship['provider'] ?? ''), $search) === false) {
            continue;
        }
        $eval = evaluateScholarshipMatch($profile, $scholarship);
        $scholarship['eval'] = $eval;
        if ($eval['matched']) {
            $matchedSchemes[] = $scholarship;
        } else {
            $unmatchedSchemes[] = $scholarship;
        }
    }

    // Sort matches by highest score first
    usort($matchedSchemes, fn($a, $b) => $b['eval']['score'] <=> $a['eval']['score']);
    usort($unmatchedSchemes, fn($a, $b) => $b['eval']['score'] <=> $a['eval']['score']);
}

$savedDistrict = $profile ? normalizeMaharashtraDistrict($profile['district'] ?? '') : '';
$returnUrl = 'check_scholarships.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

renderAppHead('Check Eligibility');
?>
<body>
<?php renderTaskbar('check', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <!-- Print-only Report Heading -->
    <div class="print-header">
        <h1>ScholarMatch — Eligibility Report</h1>
        <p>Student: <?= htmlspecialchars($studentName) ?> | Generated: <?= date('d M Y, h:i A') ?></p>
        <?php if ($profile): ?>
            <p>Profile: <?= htmlspecialchars($profile['category'] ?: 'N/A') ?> | <?= htmlspecialchars($savedDistrict ?: 'N/A') ?>, <?= htmlspecialchars($profile['state'] ?: 'N/A') ?> | Income: &#8377;<?= number_format((float)($profile['annual_income'] ?? 0)) ?>/yr | <?= htmlspecialchars($profile['education_level'] ?: 'N/A') ?> | <?= htmlspecialchars($profile['percentage'] ?? '—') ?>%</p>
        <?php endif; ?>
        <hr>
    </div>

    <div class="page-header no-print">
        <div>
            <span class="eyebrow">Smart Eligibility Engine</span>
            <h1 class="page-title">Scholarship Eligibility Results</h1>
            <p class="page-subtitle">
                <?php if ($profile): ?>
                    Profile: <strong><?= htmlspecialchars($profile['category'] ?: 'No Category') ?></strong>
                    &middot; <strong><?= htmlspecialchars($savedDistrict ?: 'No District') ?></strong>,
                    <?= htmlspecialchars($profile['state'] ?: 'Maharashtra') ?>
                    &middot; <strong>&#8377;<?= number_format((float)($profile['annual_income'] ?? 0)) ?></strong>/yr
                    &middot; <strong><?= htmlspecialchars($profile['education_level'] ?: 'Any level') ?></strong>
                    &middot; <strong><?= htmlspecialchars($profile['percentage'] ?? '—') ?>%</strong>
                <?php else: ?>
                    Complete your student profile to screen available scholarships automatically.
                <?php endif; ?>
            </p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <?php if ($profile && !empty($matchedSchemes)): ?>
                <button type="button" class="btn btn-dark btn-sm" onclick="window.print()">&#128424; Print Report</button>
            <?php endif; ?>
            <a href="profile.php" class="btn btn-secondary btn-sm">Edit Profile</a>
            <a href="my_scholarships.php" class="btn btn-primary btn-sm">Saved &amp; Tracker</a>
        </div>
    </div>

    <?php renderFlashNotice($flash); ?>

    <?php if ($profile): ?>
        <form method="GET" action="check_scholarships.php" class="filter-bar no-print">
            <input type="text" name="search" class="search-input"
                   placeholder="Filter results by scholarship name or provider..."
                   value="<?= htmlspecialchars($search) ?>">
            <input type="hidden" name="show_all" value="<?= $showUnmatched ? '1' : '0' ?>">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($showUnmatched): ?>
                <a href="check_scholarships.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>" class="btn btn-secondary">Hide Non-Matches</a>
            <?php else: ?>
                <a href="check_scholarships.php?show_all=1<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="btn btn-secondary">
                    Why Didn't I Match? (<?= count($unmatchedSchemes) ?>)
                </a>
            <?php endif; ?>
            <?php if ($search !== ''): ?>
                <a href="check_scholarships.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    <?php endif; ?>

    <?php if ($message !== ""): ?>
        <div class="notice warning">
            <div>
                <?= htmlspecialchars($message) ?>
                <a href="profile.php" style="font-weight: 700; margin-left: 6px;">Complete Profile &rarr;</a>
            </div>
        </div>
    <?php elseif (empty($matchedSchemes)): ?>
        <div class="empty-state">
            <h3>No potential matches found</h3>
            <p>Double-check your state, category, income, education level, and percentage, or click <strong>Why Didn't I Match?</strong> above.</p>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="profile.php" class="btn btn-primary btn-sm">Update Profile</a>
                <a href="check_scholarships.php?show_all=1" class="btn btn-secondary btn-sm">Show Non-Matching Schemes</a>
            </div>
        </div>
    <?php else: ?>
        <div class="notice success no-print">
            <div>
                Found <strong><?= count($matchedSchemes) ?> potential match<?= count($matchedSchemes) === 1 ? '' : 'es' ?></strong>
                (sorted by match score). <?= count($unmatchedSchemes) ?> scheme(s) filtered out.
                Always verify final rules on official portals.
            </div>
        </div>

        <div class="card-grid two-col">
            <?php foreach ($matchedSchemes as $item): ?>
                <?php
                $sid = (int)$item['id'];
                $eval = $item['eval'];
                $isSaved = isset($savedIds[$sid]);
                $status = $trackedMap[$sid] ?? null;
                $deadlineBadge = getDeadlineBadge($item['deadline'] ?? '');
                ?>
                <article class="card hoverable match-card">
                    <div class="match-top">
                        <div class="badge-row" style="margin-bottom: 0;">
                            <span class="badge <?= $eval['tier'] === 'strong' ? 'badge-green' : 'badge-blue' ?>">
                                <?= $eval['tier'] === 'strong' ? 'Strong Match' : 'Potential Match' ?>
                            </span>
                            <span class="badge badge-slate"><?= htmlspecialchars($item['state'] ?: 'Check Portal') ?></span>
                            <?php if ($deadlineBadge): ?>
                                <span class="badge <?= $deadlineBadge['class'] ?>"><?= htmlspecialchars($deadlineBadge['label']) ?></span>
                            <?php endif; ?>
                            <?php if ($status): ?>
                                <span class="badge badge-green"><?= htmlspecialchars($status) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="score-pill"><?= (int)$eval['score'] ?>% Match</div>
                    </div>

                    <div class="progress-track light" style="margin: 10px 0 14px; height: 7px;">
                        <div class="progress-fill" style="width: <?= (int)$eval['score'] ?>%;"></div>
                    </div>

                    <h3><?= htmlspecialchars($item['scholarship_name']) ?></h3>
                    <p style="font-size: 13px; color: var(--slate-500); margin-bottom: 8px;">
                        <strong>Provider:</strong> <?= htmlspecialchars($item['provider'] ?? 'Not specified') ?>
                    </p>
                    <p style="font-size: 13.5px; margin-bottom: 10px;">
                        <?= htmlspecialchars($item['description'] ?? '') ?>
                    </p>

                    <?php if (!empty($eval['passed'])): ?>
                        <ul class="criteria-list passed">
                            <?php foreach ($eval['passed'] as $p): ?>
                                <li>&#10003; <?= htmlspecialchars($p) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!empty($eval['warnings'])): ?>
                        <ul class="warning-list">
                            <?php foreach ($eval['warnings'] as $warning): ?>
                                <li><?= htmlspecialchars($warning) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="card-footer-action no-print">
                        <?php if (!empty($item['application_link'])): ?>
                            <a href="<?= htmlspecialchars($item['application_link']) ?>"
                               target="_blank" rel="noopener noreferrer"
                               class="btn btn-primary btn-sm">
                                Official Portal &#8599;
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
                            <a href="my_scholarships.php" class="btn btn-secondary btn-sm">Tracker</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Optional Non-Matching Breakdown -->
    <?php if ($profile && $showUnmatched && !empty($unmatchedSchemes)): ?>
        <section style="margin-top: 38px;" class="no-print">
            <h2 class="section-heading">Why Other Schemes Didn't Match (<?= count($unmatchedSchemes) ?>)</h2>
            <div class="card-grid two-col">
                <?php foreach ($unmatchedSchemes as $item): ?>
                    <?php $eval = $item['eval']; ?>
                    <article class="card" style="opacity: 0.92;">
                        <div class="match-top">
                            <div class="badge-row" style="margin-bottom: 0;">
                                <span class="badge badge-red">Not Matched</span>
                                <span class="badge badge-slate"><?= htmlspecialchars($item['state'] ?: 'N/A') ?></span>
                            </div>
                            <span style="font-size: 12.5px; font-weight: 700; color: var(--slate-500);"><?= (int)$eval['score'] ?>% Fit</span>
                        </div>

                        <h3 style="margin-top: 12px; font-size: 16.5px;"><?= htmlspecialchars($item['scholarship_name']) ?></h3>

                        <?php if (!empty($eval['failed'])): ?>
                            <ul class="criteria-list failed">
                                <?php foreach ($eval['failed'] as $f): ?>
                                    <li>&#10007; <?= htmlspecialchars($f) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($eval['passed'])): ?>
                            <ul class="criteria-list passed" style="margin-bottom: 0;">
                                <?php foreach ($eval['passed'] as $p): ?>
                                    <li>&#10003; <?= htmlspecialchars($p) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php renderFooter(); ?>
</body>
</html>
