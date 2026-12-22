<?php
session_start();

if (isset($_SESSION["student_id"])) {
    header("Location: dashboard.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";

$scholarshipCount = 0;
$res = $conn->query("SELECT COUNT(*) AS c FROM scholarships");
if ($res) {
    $scholarshipCount = (int)$res->fetch_assoc()['c'];
}

$studentCount = 0;
$sRes = $conn->query("SELECT COUNT(*) AS c FROM students");
if ($sRes) {
    $studentCount = (int)$sRes->fetch_assoc()['c'];
}

renderAppHead('Find Genuine Scholarships');
?>
<body>
<?php renderTaskbar('home', '', 'student', false); ?>

<main class="page-wrapper">
    <!-- Landing Hero -->
    <section class="hero-banner landing-hero">
        <div class="hero-content" style="max-width: 680px;">
            <span class="hero-kicker">Maharashtra &amp; National Scholarship Finder</span>
            <h1>Discover Scholarships You Actually Qualify For.</h1>
            <p>ScholarMatch screens genuine MahaDBT, NSP, AICTE, and foundation scholarships against your profile — including all 36 Maharashtra districts, category, income, education level, and marks — with clear verification guidelines.</p>
            <div class="hero-actions">
                <a href="register.php" class="btn btn-hero-light">Get Started Free &rarr;</a>
                <a href="login.php" class="btn btn-hero-outline">Student Login</a>
                <a href="guidelines.php" class="btn btn-hero-outline">Read Guidelines</a>
            </div>
        </div>

        <div class="hero-progress-card landing-stats-box">
            <div class="landing-stat-row">
                <strong><?= $scholarshipCount ?>+</strong>
                <span>Verified Scholarships</span>
            </div>
            <div class="landing-stat-row">
                <strong>36</strong>
                <span>Maharashtra Districts</span>
            </div>
            <div class="landing-stat-row">
                <strong><?= max(1, $studentCount) ?>+</strong>
                <span>Registered Students</span>
            </div>
            <p class="hero-progress-note" style="margin-top: 8px;">100% free student tool with direct links to official portals.</p>
        </div>
    </section>

    <!-- How it works -->
    <h2 class="section-heading">How ScholarMatch Works</h2>
    <div class="step-card-grid">
        <div class="guide-step-card">
            <div class="guide-step-badge">1</div>
            <h3>Create Free Account</h3>
            <p>Register securely with encrypted password storage and zero hidden charges.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">2</div>
            <h3>Complete Your Profile</h3>
            <p>Choose your Maharashtra district, reservation category, income, education level, and percentage.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">3</div>
            <h3>Smart Eligibility Score</h3>
            <p>See exact match percentages, green checks, amber verify reminders, and why non-matching schemes failed.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">4</div>
            <h3>Bookmark &amp; Track</h3>
            <p>Save schemes, track status from Interested to Approved, and prepare documents before applying officially.</p>
        </div>
    </div>

    <!-- Feature Showcase -->
    <h2 class="section-heading">Built for Real Student Workflows</h2>
    <div class="card-grid">
        <article class="card hoverable">
            <div class="card-icon blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3>Smart Multi-Criteria Matching</h3>
            <p>Automatically evaluates state, category, income ceiling, percentage, education level, gender-specific rules, and course fit.</p>
        </article>
        <article class="card hoverable">
            <div class="card-icon green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
            </div>
            <h3>Bookmarks &amp; Application Tracker</h3>
            <p>Keep every scholarship organized in one dashboard — mark schemes as Interested, Applied, Under Scrutiny, or Approved.</p>
        </article>
        <article class="card hoverable">
            <div class="card-icon amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            </div>
            <h3>Document Checklist &amp; Guidelines</h3>
            <p>Interactive checklist for Aadhaar-DBT seeding, domicile, income, caste validity, NCL, and marksheets — plus printable reports.</p>
        </article>
    </div>

    <!-- Bottom CTA -->
    <section class="card" style="margin-top: 32px; text-align: center; padding: 36px 24px;">
        <h2 style="margin: 0 0 8px; font-size: 24px; color: var(--navy-900);">Ready to check your scholarship eligibility?</h2>
        <p style="margin: 0 auto 20px; max-width: 560px; color: var(--slate-600);">Create your student profile in under two minutes and get instant matches across Maharashtra (MahaDBT) and National (NSP) portals.</p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="register.php" class="btn btn-primary">Create Student Account</a>
            <a href="guidelines.php#documents" class="btn btn-secondary">Preview Document Checklist</a>
        </div>
    </section>
</main>

<?php renderFooter(); ?>
</body>
</html>
