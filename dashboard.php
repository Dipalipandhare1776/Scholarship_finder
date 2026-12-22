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

// Get student profile
$stmt = $conn->prepare("SELECT * FROM student_profiles WHERE student_id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$completion = calculateProfileCompletion($profile);
$savedDistrict = $profile ? normalizeMaharashtraDistrict($profile['district'] ?? '') : '';

// Scholarship count & smart match count
$scholarshipCount = 0;
$matchCount = 0;
$allSchemesRes = $conn->query("SELECT * FROM scholarships");
if ($allSchemesRes) {
    while ($scheme = $allSchemesRes->fetch_assoc()) {
        $scholarshipCount++;
        if ($profile) {
            $eval = evaluateScholarshipMatch($profile, $scheme);
            if ($eval['matched']) {
                $matchCount++;
            }
        }
    }
}

// Saved & Tracked counts
$savedCount = 0;
$rSaved = $conn->prepare("SELECT COUNT(*) AS c FROM saved_scholarships WHERE student_id = ?");
$rSaved->bind_param("i", $studentId);
$rSaved->execute();
$savedCount = (int)$rSaved->get_result()->fetch_assoc()['c'];
$rSaved->close();

$trackedCount = 0;
$rApp = $conn->prepare("SELECT COUNT(DISTINCT scholarship_id) AS c FROM applications WHERE student_id = ?");
$rApp->bind_param("i", $studentId);
$rApp->execute();
$trackedCount = (int)$rApp->get_result()->fetch_assoc()['c'];
$rApp->close();

renderAppHead('Dashboard');
?>
<body>
<?php renderTaskbar('dashboard', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <?php renderFlashNotice($flash); ?>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="hero-content">
            <span class="hero-kicker">
                <?= $userRole === 'admin' ? 'Administrator Workspace' : 'Student Portal' ?>
            </span>
            <h1>Welcome back, <?= htmlspecialchars($studentName) ?>!</h1>
            <p>Manage your academic profile, check Maharashtra and National scholarship eligibility with match scores, and track every application in one place.</p>
            <div class="hero-actions">
                <a href="check_scholarships.php" class="btn btn-hero-light">Check Eligibility</a>
                <a href="profile.php" class="btn btn-hero-outline">
                    <?= $profile ? 'Update Profile' : 'Complete Profile' ?>
                </a>
                <a href="my_scholarships.php" class="btn btn-hero-outline">Saved &amp; Tracker</a>
            </div>
        </div>

        <div class="hero-progress-card">
            <div class="hero-progress-label">
                <span>Profile Completion</span>
                <strong><?= $completion['percent'] ?>%</strong>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width: <?= $completion['percent'] ?>%;"></div>
            </div>
            <p class="hero-progress-note">
                <?php if ($completion['percent'] === 100): ?>
                    Your profile is complete! Check your matched scholarships now.
                <?php else: ?>
                    <?= $completion['completed'] ?> of <?= $completion['total'] ?> fields saved. Complete all fields for accurate matches.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <!-- Stats Row -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <div class="stat-label">Available Scholarships</div>
                <div class="stat-value"><?= $scholarshipCount ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <div class="stat-label">Potential Matches</div>
                <div class="stat-value"><?= $profile ? $matchCount : '—' ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </div>
            <div>
                <div class="stat-label">Saved / Tracked</div>
                <div class="stat-value"><?= $savedCount ?> / <?= $trackedCount ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon navy" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
                </svg>
            </div>
            <div>
                <div class="stat-label">District</div>
                <div class="stat-value" style="font-size: 16px;">
                    <?= $savedDistrict !== '' ? htmlspecialchars($savedDistrict) : 'Not set' ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Start Guidelines Strip -->
    <section class="journey-strip">
        <div class="journey-header">
            <h2>Quick Start Guide</h2>
            <a href="guidelines.php" class="btn btn-secondary btn-sm">Open Full Guidelines &amp; Checklist &rarr;</a>
        </div>
        <div class="journey-steps">
            <div class="journey-step done">
                <span class="step-num">&#10003;</span>
                <div>
                    <div class="step-title">Account Created</div>
                    <div class="step-desc">Signed in to ScholarMatch</div>
                </div>
            </div>
            <div class="journey-step <?= $completion['percent'] === 100 ? 'done' : 'active' ?>">
                <span class="step-num"><?= $completion['percent'] === 100 ? '&#10003;' : '2' ?></span>
                <div>
                    <div class="step-title">Complete Profile</div>
                    <div class="step-desc">Set district, category &amp; income</div>
                </div>
            </div>
            <div class="journey-step <?= $matchCount > 0 ? 'done' : ($completion['percent'] === 100 ? 'active' : '') ?>">
                <span class="step-num"><?= $matchCount > 0 ? '&#10003;' : '3' ?></span>
                <div>
                    <div class="step-title">Match Schemes</div>
                    <div class="step-desc">View score &amp; criteria breakdown</div>
                </div>
            </div>
            <div class="journey-step <?= $trackedCount > 0 ? 'active' : '' ?>">
                <span class="step-num">4</span>
                <div>
                    <div class="step-title">Track &amp; Apply</div>
                    <div class="step-desc">Submit on MahaDBT / NSP</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Action Cards -->
    <h2 class="section-heading">Explore Your Tools</h2>
    <div class="card-grid">
        <div class="card hoverable">
            <div class="card-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <h3>My Profile</h3>
            <p><?= $profile ? 'Review or update your searchable Maharashtra district, category, family income, course, and academic marks.' : 'Complete your personal, location, and academic details to unlock accurate scholarship matches.' ?></p>
            <div class="card-footer-action">
                <a href="profile.php" class="btn btn-primary btn-sm"><?= $profile ? 'Edit Profile' : 'Complete Profile' ?></a>
            </div>
        </div>

        <div class="card hoverable">
            <div class="card-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3>Check Eligibility</h3>
            <p>View match percentages, green checks, verification tips, reasons for non-matches, and print your eligibility report.</p>
            <div class="card-footer-action">
                <a href="check_scholarships.php" class="btn btn-success btn-sm">Check Now</a>
            </div>
        </div>

        <div class="card hoverable">
            <div class="card-icon navy" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <h3>All Scholarships</h3>
            <p>Browse, filter, and bookmark from all <?= $scholarshipCount ?> verified Maharashtra, Central, AICTE, and foundation schemes.</p>
            <div class="card-footer-action">
                <a href="scholarships.php" class="btn btn-primary btn-sm">Browse Scholarships</a>
            </div>
        </div>

        <div class="card hoverable">
            <div class="card-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </div>
            <h3>Saved &amp; Application Tracker</h3>
            <p>Manage your <?= $savedCount ?> bookmarked scheme(s) and track <?= $trackedCount ?> application(s) from Interested to Approved.</p>
            <div class="card-footer-action">
                <a href="my_scholarships.php" class="btn btn-primary btn-sm">Open Tracker</a>
            </div>
        </div>

        <div class="card hoverable">
            <div class="card-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            </div>
            <h3>Guidelines &amp; Checklist</h3>
            <p>Step-by-step instructions, interactive document checklist, official MahaDBT/NSP links, and common FAQs.</p>
            <div class="card-footer-action">
                <a href="guidelines.php" class="btn btn-secondary btn-sm">Open Guidelines</a>
            </div>
        </div>

        <?php if ($userRole === 'admin'): ?>
            <div class="card hoverable">
                <div class="card-icon navy" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                </div>
                <h3>Admin Panel</h3>
                <p>Add, edit, delete, or bulk-import scholarships via CSV and view student analytics.</p>
                <div class="card-footer-action">
                    <a href="admin_scholarships.php" class="btn btn-dark btn-sm">Manage Schemes</a>
                    <a href="import_scholarships.php" class="btn btn-secondary btn-sm">Import CSV</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php renderFooter(); ?>
</body>
</html>
