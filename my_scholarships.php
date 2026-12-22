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
$statuses = getApplicationStatuses();

// Fetch saved scholarships
$savedStmt = $conn->prepare(
    "SELECT s.*, ss.saved_at
     FROM saved_scholarships ss
     INNER JOIN scholarships s ON s.id = ss.scholarship_id
     WHERE ss.student_id = ?
     ORDER BY ss.saved_at DESC"
);
$savedStmt->bind_param("i", $studentId);
$savedStmt->execute();
$savedRows = $savedStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$savedStmt->close();

// Fetch tracked applications (deduplicate to latest row per scholarship just in case)
$appStmt = $conn->prepare(
    "SELECT a.id AS app_id, a.status, a.applied_at, s.*
     FROM applications a
     INNER JOIN scholarships s ON s.id = a.scholarship_id
     WHERE a.student_id = ?
     ORDER BY a.applied_at DESC, a.id DESC"
);
$appStmt->bind_param("i", $studentId);
$appStmt->execute();
$rawApps = $appStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$appStmt->close();

$applications = [];
$appStatusByScheme = [];
$counts = [
    'saved' => count($savedRows),
    'Interested' => 0,
    'Applied' => 0,
    'Under Scrutiny' => 0,
    'Approved' => 0,
    'Rejected' => 0,
];

foreach ($rawApps as $row) {
    $sid = (int)$row['id'];
    if (isset($appStatusByScheme[$sid])) {
        continue;
    }
    $applications[] = $row;
    $appStatusByScheme[$sid] = $row['status'];
    if (isset($counts[$row['status']])) {
        $counts[$row['status']]++;
    }
}

$statusBadgeClass = [
    'Interested' => 'badge-blue',
    'Applied' => 'badge-amber',
    'Under Scrutiny' => 'badge-slate',
    'Approved' => 'badge-green',
    'Rejected' => 'badge-red',
];

renderAppHead('Saved & Tracker');
?>
<body>
<?php renderTaskbar('saved', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Personal Tracker</span>
            <h1 class="page-title">Saved Scholarships &amp; Application Tracker</h1>
            <p class="page-subtitle">Bookmark promising schemes and monitor every application from interest to approval.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="check_scholarships.php" class="btn btn-success btn-sm">Check Eligibility</a>
            <a href="scholarships.php" class="btn btn-primary btn-sm">Browse All Schemes</a>
        </div>
    </div>

    <?php renderFlashNotice($flash); ?>

    <!-- Summary Counts -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </div>
            <div>
                <div class="stat-label">Saved Bookmarks</div>
                <div class="stat-value"><?= $counts['saved'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon navy" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
            </div>
            <div>
                <div class="stat-label">Interested</div>
                <div class="stat-value"><?= $counts['Interested'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <div>
                <div class="stat-label">Applied / Scrutiny</div>
                <div class="stat-value"><?= $counts['Applied'] + $counts['Under Scrutiny'] ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= $counts['Approved'] ?></div>
            </div>
        </div>
    </section>

    <!-- Application Tracker Table -->
    <section class="card" style="margin-bottom: 28px;">
        <div class="journey-header">
            <div>
                <h2 style="margin: 0; font-size: 19px; color: var(--navy-900);">My Application Tracker</h2>
                <p style="margin: 3px 0 0; font-size: 13px; color: var(--slate-500);">Update each scholarship's status as you apply and receive verification on MahaDBT or NSP.</p>
            </div>
        </div>

        <?php if (empty($applications)): ?>
            <div class="empty-state" style="padding: 28px 18px;">
                <h3>No applications tracked yet</h3>
                <p>Click <strong>Track</strong> on any scholarship in the directory or eligibility checker to start tracking it here.</p>
                <a href="check_scholarships.php" class="btn btn-primary btn-sm">Find Eligible Scholarships</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Scholarship</th>
                            <th>State / Portal</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <?php $deadlineBadge = getDeadlineBadge($app['deadline'] ?? ''); ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($app['scholarship_name']) ?></strong>
                                    <div style="font-size: 12px; color: var(--slate-500);"><?= htmlspecialchars($app['provider'] ?: 'Official provider') ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-slate"><?= htmlspecialchars($app['state'] ?: 'Check portal') ?></span>
                                    <?php if (!empty($app['application_link'])): ?>
                                        <div style="margin-top: 4px;">
                                            <a href="<?= htmlspecialchars($app['application_link']) ?>" target="_blank" rel="noopener noreferrer" style="font-size: 12px; font-weight: 600;">Open Portal &#8599;</a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($deadlineBadge): ?>
                                        <span class="badge <?= $deadlineBadge['class'] ?>"><?= htmlspecialchars($deadlineBadge['label']) ?></span>
                                    <?php else: ?>
                                        <span style="font-size: 12.5px; color: var(--slate-500);">Verify portal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $statusBadgeClass[$app['status']] ?? 'badge-slate' ?>">
                                        <?= htmlspecialchars($app['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="scholarship_action.php" class="inline-action-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="set_status">
                                        <input type="hidden" name="scholarship_id" value="<?= (int)$app['id'] ?>">
                                        <input type="hidden" name="redirect" value="my_scholarships.php">
                                        <select name="status" class="compact-select" aria-label="Application status">
                                            <?php foreach ($statuses as $val => $label): ?>
                                                <option value="<?= htmlspecialchars($val) ?>" <?= $app['status'] === $val ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                            <option value="REMOVE">Remove from Tracker</option>
                                        </select>
                                        <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Saved Bookmarks -->
    <h2 class="section-heading">Saved Bookmarks (<?= count($savedRows) ?>)</h2>
    <?php if (empty($savedRows)): ?>
        <div class="empty-state">
            <h3>No bookmarked scholarships yet</h3>
            <p>Browse the directory and click <strong>Save</strong> on scholarships you want to review later.</p>
            <a href="scholarships.php" class="btn btn-primary btn-sm">Browse Scholarships</a>
        </div>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($savedRows as $item): ?>
                <?php
                $deadlineBadge = getDeadlineBadge($item['deadline'] ?? '');
                $trackedStatus = $appStatusByScheme[(int)$item['id']] ?? null;
                ?>
                <article class="card hoverable">
                    <div class="badge-row">
                        <span class="badge badge-blue"><?= htmlspecialchars($item['state'] ?: 'Check Portal') ?></span>
                        <span class="badge badge-slate"><?= htmlspecialchars($item['category'] ?: 'Verify Rules') ?></span>
                        <?php if ($deadlineBadge): ?>
                            <span class="badge <?= $deadlineBadge['class'] ?>"><?= htmlspecialchars($deadlineBadge['label']) ?></span>
                        <?php endif; ?>
                        <?php if ($trackedStatus): ?>
                            <span class="badge <?= $statusBadgeClass[$trackedStatus] ?? 'badge-blue' ?>"><?= htmlspecialchars($trackedStatus) ?></span>
                        <?php endif; ?>
                    </div>

                    <h3><?= htmlspecialchars($item['scholarship_name']) ?></h3>
                    <p style="font-size: 13px; color: var(--slate-500); margin-bottom: 8px;">
                        <strong>Provider:</strong> <?= htmlspecialchars($item['provider'] ?: 'Not specified') ?>
                    </p>
                    <p style="font-size: 13.5px;">
                        <?= htmlspecialchars($item['description'] ?: '') ?>
                    </p>

                    <div class="card-footer-action">
                        <?php if (!empty($item['application_link'])): ?>
                            <a href="<?= htmlspecialchars($item['application_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                Portal &#8599;
                            </a>
                        <?php endif; ?>

                        <?php if (!$trackedStatus): ?>
                            <form method="POST" action="scholarship_action.php" style="display: inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="set_status">
                                <input type="hidden" name="status" value="Interested">
                                <input type="hidden" name="scholarship_id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="redirect" value="my_scholarships.php">
                                <button type="submit" class="btn btn-success btn-sm">+ Track</button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="scholarship_action.php" style="display: inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_save">
                            <input type="hidden" name="scholarship_id" value="<?= (int)$item['id'] ?>">
                            <input type="hidden" name="redirect" value="my_scholarships.php">
                            <button type="submit" class="btn btn-secondary btn-sm">Remove</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php renderFooter(); ?>
</body>
</html>
