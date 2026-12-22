<?php
session_start();
require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";

$isLoggedIn = isset($_SESSION['student_id']);
$studentName = $_SESSION['student_name'] ?? '';
$userRole = $isLoggedIn ? getCurrentUserRole($conn, (int)$_SESSION['student_id']) : 'student';

$documents = [
    ['id' => 'aadhaar', 'title' => 'Aadhaar Card', 'desc' => 'Must match your full name and date of birth; linked to your active mobile number.'],
    ['id' => 'bank', 'title' => 'Aadhaar-Seeded Bank Account Passbook', 'desc' => 'Savings account in the student\'s own name with NPCI/DBT mapping enabled.'],
    ['id' => 'domicile', 'title' => 'Maharashtra Domicile Certificate', 'desc' => 'Required for most Maharashtra state scholarships on MahaDBT.'],
    ['id' => 'income', 'title' => 'Family Annual Income Certificate', 'desc' => 'Issued by Tahsildar / competent authority for the current financial year.'],
    ['id' => 'caste', 'title' => 'Caste Certificate (if applicable)', 'desc' => 'Required for SC, ST, OBC, VJNT, SBC, and SEBC category schemes.'],
    ['id' => 'validity', 'title' => 'Caste Validity Certificate', 'desc' => 'Needed for professional degree courses under reserved categories.'],
    ['id' => 'ncl', 'title' => 'Non-Creamy Layer Certificate', 'desc' => 'Required for OBC, VJNT, SBC, and SEBC students (valid for current year).'],
    ['id' => 'marksheet', 'title' => 'Previous Year & Board Marksheets', 'desc' => 'SSC, HSC, and latest semester/year marksheet matching your profile percentage.'],
    ['id' => 'admission', 'title' => 'Bonafide / Admission Fee Receipt', 'desc' => 'Current academic year admission proof and fee receipt from your college/institute.'],
    ['id' => 'hostel', 'title' => 'Hostel / Leaving Certificate (if applicable)', 'desc' => 'Required for hostel allowance schemes (e.g., Dr. Panjabrao Deshmukh Yojna) and gap/TC checks.'],
];

renderAppHead('Guidelines & Help');
?>
<body>
<?php renderTaskbar('guidelines', $studentName, $userRole, $isLoggedIn); ?>

<main class="page-wrapper">
    <div class="hero-banner">
        <div class="hero-content">
            <span class="hero-kicker">Student Help Center</span>
            <h1>Scholarship Guidelines &amp; Checklist</h1>
            <p>Follow these step-by-step instructions to find genuine scholarships, prepare your documents, and submit error-free applications on official government portals.</p>
            <div class="hero-actions">
                <?php if ($isLoggedIn): ?>
                    <a href="profile.php" class="btn btn-hero-light">Complete My Profile</a>
                    <a href="check_scholarships.php" class="btn btn-hero-outline">Check Eligibility</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-hero-light">Create Free Account</a>
                    <a href="login.php" class="btn btn-hero-outline">Log in</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-progress-card">
            <div class="hero-progress-label">
                <span>Documents Ready</span>
                <strong id="docProgressText">0 / <?= count($documents) ?></strong>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="docProgressBar" style="width: 0%;"></div>
            </div>
            <p class="hero-progress-note">Tick items in the checklist below. Your progress is saved in this browser.</p>
        </div>
    </div>

    <!-- Step-by-step guide -->
    <h2 class="section-heading">How to Use ScholarMatch</h2>
    <div class="step-card-grid">
        <div class="guide-step-card">
            <div class="guide-step-badge">1</div>
            <h3>Create Your Account</h3>
            <p>Register with your real email address and a strong password (at least 8 characters) to securely store your profile.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">2</div>
            <h3>Fill Student Profile</h3>
            <p>Select your State, Maharashtra District, Category, Income, Course, and latest Percentage matching your certificates.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">3</div>
            <h3>Check Eligibility</h3>
            <p>Run the Eligibility Checker to shortlist potential Maharashtra and Central Government scholarship schemes.</p>
        </div>
        <div class="guide-step-card">
            <div class="guide-step-badge">4</div>
            <h3>Verify &amp; Apply Officially</h3>
            <p>Review final eligibility rules, income caps, and deadlines on MahaDBT or NSP before submitting your application.</p>
        </div>
    </div>

    <!-- Important Rules -->
    <div class="notice warning" style="margin-bottom: 28px;">
        <div>
            <strong>Important Notice:</strong> ScholarMatch helps you discover potential scholarships based on your profile. It is <strong>not</strong> an official application portal. Final approval, benefit amounts, income ceilings, and deadlines are strictly governed by the official scheme authorities (MahaDBT, NSP, or the respective provider). Never share OTPs or pay unauthorized agents to apply for free government scholarships.
        </div>
    </div>

    <!-- Document Checklist -->
    <section id="documents" class="card" style="margin-bottom: 28px;">
        <div class="journey-header">
            <div>
                <h2 style="margin: 0; font-size: 20px; color: var(--navy-900);">Essential Document Checklist</h2>
                <p style="margin: 4px 0 0; font-size: 13.5px; color: var(--slate-500);">Keep clear PDF/JPEG scans (typically under 256 KB on MahaDBT) ready before applying.</p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="resetDocChecklist()">Reset Checklist</button>
        </div>

        <div class="checklist-grid" id="docChecklist">
            <?php foreach ($documents as $doc): ?>
                <label class="checklist-item" data-doc="<?= htmlspecialchars($doc['id']) ?>">
                    <input type="checkbox" value="<?= htmlspecialchars($doc['id']) ?>">
                    <span>
                        <strong><?= htmlspecialchars($doc['title']) ?></strong>
                        <small><?= htmlspecialchars($doc['desc']) ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Official Portals -->
    <h2 class="section-heading">Official Government Portals</h2>
    <div class="card-grid two-col" style="margin-bottom: 28px;">
        <div class="card hoverable">
            <div class="badge-row">
                <span class="badge badge-blue">Maharashtra State</span>
                <span class="badge badge-green">Official Portal</span>
            </div>
            <h3>MahaDBT (Aaple Sarkar DBT)</h3>
            <p>Unified portal for Maharashtra Post-Matric scholarships (SC, ST, OBC, VJNT, SBC, SEBC, EBC/Shahu Maharaj, Dr. Panjabrao Deshmukh Hostel Allowance, and more).</p>
            <div class="card-footer-action">
                <a href="https://mahadbt.maharashtra.gov.in/" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Open MahaDBT Portal &#8599;</a>
            </div>
        </div>
        <div class="card hoverable">
            <div class="badge-row">
                <span class="badge badge-blue">All India</span>
                <span class="badge badge-green">Official Portal</span>
            </div>
            <h3>National Scholarship Portal (NSP)</h3>
            <p>Central Government portal for Central Sector Schemes, minority scholarships, and AICTE/UGC scholarships applicable to students across India.</p>
            <div class="card-footer-action">
                <a href="https://scholarships.gov.in/" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Open NSP Portal &#8599;</a>
            </div>
        </div>
    </div>

    <!-- Application Tips & FAQs -->
    <h2 class="section-heading">Frequently Asked Questions</h2>
    <div class="faq-list">
        <details open>
            <summary>Why should I select my exact Maharashtra district in my profile?</summary>
            <p>Official portals such as MahaDBT use your district and domicile details to route applications to the correct district social welfare / scrutiny office and verify regional scheme criteria. We provide all 36 official Maharashtra districts in the profile dropdown so names stay consistent.</p>
        </details>
        <details>
            <summary>Can I apply for more than one scholarship in the same year?</summary>
            <p>Most government scholarships do not allow students to claim two separate government tuition/maintenance scholarships simultaneously. Always check the "concurrent scholarship" clause in the official guidelines before submitting multiple applications.</p>
        </details>
        <details>
            <summary>Why does ScholarMatch show "Verify Conditions" next to matched scholarships?</summary>
            <p>Income limits, course lists, board percentile cutoffs, and deadlines are revised by government departments every academic year. ScholarMatch filters out clear mismatches and flags scheme conditions you should confirm on the official portal.</p>
        </details>
        <details>
            <summary>My bank account is linked to Aadhaar — is that enough for DBT?</summary>
            <p>Not always. Simply linking Aadhaar for KYC is different from <strong>NPCI/DBT seeding</strong>. Visit your bank branch (or mobile banking app) and confirm your account is actively mapped for Direct Benefit Transfer (DBT) to receive scholarship payouts smoothly.</p>
        </details>
        <details>
            <summary>How do I fix a typo or update my annual income/percentage?</summary>
            <p>Go to <strong>My Profile</strong> from the top taskbar, update the relevant field, and click <strong>Save Profile</strong>. Your eligibility results will immediately reflect the updated details.</p>
        </details>
    </div>
</main>

<?php renderFooter(); ?>

<script>
(function () {
    var STORAGE_KEY = 'scholarmatch_doc_checklist_v1';
    var items = document.querySelectorAll('#docChecklist .checklist-item');
    var total = items.length;
    var progressText = document.getElementById('docProgressText');
    var progressBar = document.getElementById('docProgressBar');

    function loadSaved() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        } catch (e) {
            return {};
        }
    }

    function saveState(state) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) {}
    }

    function refreshUI(state) {
        var count = 0;
        items.forEach(function (label) {
            var id = label.getAttribute('data-doc');
            var cb = label.querySelector('input[type="checkbox"]');
            var checked = Boolean(state[id]);
            cb.checked = checked;
            label.classList.toggle('checked', checked);
            if (checked) count++;
        });
        if (progressText) progressText.textContent = count + ' / ' + total;
        if (progressBar) progressBar.style.width = (total ? Math.round((count / total) * 100) : 0) + '%';
    }

    var state = loadSaved();
    refreshUI(state);

    items.forEach(function (label) {
        var id = label.getAttribute('data-doc');
        var cb = label.querySelector('input[type="checkbox"]');
        cb.addEventListener('change', function () {
            state[id] = cb.checked;
            saveState(state);
            refreshUI(state);
        });
    });

    window.resetDocChecklist = function () {
        state = {};
        saveState(state);
        refreshUI(state);
    };
})();
</script>
</body>
</html>
