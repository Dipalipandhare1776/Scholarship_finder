<?php
session_start();
require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/districts.php";
require_once __DIR__ . "/includes/security.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$userRole = getCurrentUserRole($conn, $student_id);

$maharashtraDistricts = getMaharashtraDistricts();
$indianStates = getIndianStates();
$categories = getProfileCategories();

$message = "";
$messageType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrf()) {
        $message = "Security token expired. Please refresh and try again.";
        $messageType = "error";
    } else {
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $gender = trim($_POST['gender'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $state = normalizeState($_POST['state'] ?? 'Maharashtra');

        if (strcasecmp($state, 'Maharashtra') === 0) {
            $district = normalizeMaharashtraDistrict($_POST['district_mh'] ?? ($_POST['district'] ?? ''));
        } else {
            $district = trim($_POST['district_other'] ?? ($_POST['district'] ?? ''));
        }

        $incomeRaw = $_POST['income'] ?? '';
        $income = is_numeric($incomeRaw) ? (float)$incomeRaw : -1;
        $education = trim($_POST['education'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $year = trim($_POST['year'] ?? '');
        $percentageRaw = $_POST['percentage'] ?? '';
        $percentage = is_numeric($percentageRaw) ? (float)$percentageRaw : -1;

        if ($state === '' || $district === '') {
            $message = "Please select your state and district.";
            $messageType = "error";
        } elseif (strcasecmp($state, 'Maharashtra') === 0 && !array_key_exists($district, $maharashtraDistricts)) {
            $message = "Please choose a valid district from the Maharashtra district list.";
            $messageType = "error";
        } elseif ($income < 0) {
            $message = "Please enter a valid non-negative annual family income.";
            $messageType = "error";
        } elseif ($percentage < 0 || $percentage > 100) {
            $message = "Please enter a valid exam percentage between 0 and 100.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO student_profiles
                (student_id, date_of_birth, gender, category, state,
                 district, annual_income, education_level, course,
                 year_of_study, percentage)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                date_of_birth = VALUES(date_of_birth),
                gender = VALUES(gender),
                category = VALUES(category),
                state = VALUES(state),
                district = VALUES(district),
                annual_income = VALUES(annual_income),
                education_level = VALUES(education_level),
                course = VALUES(course),
                year_of_study = VALUES(year_of_study),
                percentage = VALUES(percentage)"
            );

            $stmt->bind_param(
                "isssssdsssd",
                $student_id, $dob, $gender, $category, $state,
                $district, $income, $education, $course, $year,
                $percentage
            );

            if ($stmt->execute()) {
                $message = "Profile saved successfully! Your scholarship eligibility scores are now updated.";
                $messageType = "success";
            } else {
                $message = "Error saving profile. Please try again.";
                $messageType = "error";
            }
            $stmt->close();
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM student_profiles WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc() ?? [];
$stmt->close();

$selectedState = normalizeState($profile['state'] ?? 'Maharashtra');
$isMaharashtra = strcasecmp($selectedState, 'Maharashtra') === 0;
$selectedDistrict = $isMaharashtra
    ? normalizeMaharashtraDistrict($profile['district'] ?? '')
    : trim((string)($profile['district'] ?? ''));

$selectedCategory = trim((string)($profile['category'] ?? ''));
$completion = calculateProfileCompletion($profile);

renderAppHead('My Profile');
?>
<body>
<?php renderTaskbar('profile', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Student Profile</span>
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Enter accurate personal, domicile, and academic details matching your official certificates.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="settings.php" class="btn btn-secondary btn-sm">Account &amp; Password</a>
            <a href="check_scholarships.php" class="btn btn-success btn-sm">Check Matched Scholarships &rarr;</a>
        </div>
    </div>

    <?php if ($message !== ""): ?>
        <div class="notice <?= $messageType ?>">
            <span><?= htmlspecialchars($message) ?></span>
        </div>
    <?php endif; ?>

    <div class="profile-layout">
        <!-- Main Profile Form -->
        <form method="POST" action="profile.php" class="card" id="profileForm">
            <?= csrfField() ?>

            <!-- Section 1: Personal -->
            <div class="form-section">
                <h2 class="form-section-title">Personal Details</h2>
                <p class="form-section-desc">Basic information used for general and gender-specific scholarship criteria.</p>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input id="dob" type="date" name="dob"
                               value="<?= htmlspecialchars($profile['date_of_birth'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select gender</option>
                            <?php foreach (['Male', 'Female', 'Other'] as $v): ?>
                                <option value="<?= $v ?>" <?= ($profile['gender'] ?? '') === $v ? 'selected' : '' ?>>
                                    <?= $v ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-hint">Helps match girl-student schemes such as AICTE Pragati &amp; Savitribai Phule.</span>
                    </div>

                    <div class="form-group full">
                        <label for="category">Reservation / Category <span class="req">*</span></label>
                        <select id="category" name="category" required>
                            <option value="">Select your category</option>
                            <?php foreach ($categories as $val => $label): ?>
                                <option value="<?= htmlspecialchars($val) ?>"
                                    <?= strcasecmp($selectedCategory, $val) === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                            <?php if ($selectedCategory !== '' && !array_key_exists($selectedCategory, $categories)): ?>
                                <option value="<?= htmlspecialchars($selectedCategory) ?>" selected>
                                    <?= htmlspecialchars($selectedCategory) ?>
                                </option>
                            <?php endif; ?>
                        </select>
                        <span class="field-hint">Choose the category printed on your official caste/domicile certificate.</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Location & Income -->
            <div class="form-section">
                <h2 class="form-section-title">Location &amp; Family Income</h2>
                <p class="form-section-desc">Search and choose from all 36 official Maharashtra districts.</p>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="stateSelect">State / UT <span class="req">*</span></label>
                        <select id="stateSelect" name="state" required>
                            <?php foreach ($indianStates as $st): ?>
                                <option value="<?= htmlspecialchars($st) ?>"
                                    <?= strcasecmp($selectedState, $st) === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="districtMhGroup" style="<?= $isMaharashtra ? '' : 'display:none;' ?>">
                        <label for="districtMhSelect">District (Maharashtra) <span class="req">*</span></label>
                        <input type="text" id="districtSearch" class="district-search-input"
                               placeholder="Type to filter 36 districts (e.g. Pune, Nashik, Aurangabad)..."
                               aria-label="Filter Maharashtra districts" autocomplete="off">
                        <select id="districtMhSelect" name="district_mh" <?= $isMaharashtra ? 'required' : '' ?>>
                            <option value="">Select your Maharashtra district</option>
                            <?php foreach ($maharashtraDistricts as $officialName => $displayLabel): ?>
                                <option value="<?= htmlspecialchars($officialName) ?>"
                                    <?= ($isMaharashtra && strcasecmp($selectedDistrict, $officialName) === 0) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($displayLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-hint" id="districtCountHint">Showing all 36 Maharashtra districts.</span>
                    </div>

                    <div class="form-group" id="districtOtherGroup" style="<?= $isMaharashtra ? 'display:none;' : '' ?>">
                        <label for="districtOtherInput">District <span class="req">*</span></label>
                        <input id="districtOtherInput" type="text" name="district_other"
                               placeholder="Enter your district"
                               value="<?= !$isMaharashtra ? htmlspecialchars($selectedDistrict) : '' ?>"
                               <?= !$isMaharashtra ? 'required' : '' ?>>
                        <span class="field-hint">Type the district name for your selected state.</span>
                    </div>

                    <div class="form-group full">
                        <label for="income">Annual Family Income (&#8377;) <span class="req">*</span></label>
                        <input id="income" type="number" name="income" min="0" step="0.01" required
                               placeholder="e.g. 250000"
                               value="<?= htmlspecialchars($profile['annual_income'] ?? '') ?>">
                        <span class="field-hint">Enter total annual family income as stated on your Tahsildar income certificate.</span>
                    </div>
                </div>
            </div>

            <!-- Section 3: Academic -->
            <div class="form-section">
                <h2 class="form-section-title">Academic Details</h2>
                <p class="form-section-desc">Used to match education level, course eligibility, and minimum percentage rules.</p>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="education">Education Level <span class="req">*</span></label>
                        <select id="education" name="education" required>
                            <option value="">Select level</option>
                            <?php foreach (['School', 'Diploma', 'Undergraduate', 'Postgraduate', 'PhD'] as $v): ?>
                                <option value="<?= $v ?>" <?= ($profile['education_level'] ?? '') === $v ? 'selected' : '' ?>>
                                    <?= $v ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="year">Year of Study <span class="req">*</span></label>
                        <select id="year" name="year" required>
                            <option value="">Select year</option>
                            <?php foreach (['1st Year', '2nd Year', '3rd Year', '4th Year'] as $v): ?>
                                <option value="<?= $v ?>" <?= ($profile['year_of_study'] ?? '') === $v ? 'selected' : '' ?>>
                                    <?= $v ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course">Course / Stream <span class="req">*</span></label>
                        <input id="course" type="text" name="course" required
                               placeholder="e.g. B.E. Computer Engineering, B.Sc., BCA"
                               value="<?= htmlspecialchars($profile['course'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="percentage">Last Exam Percentage (%) <span class="req">*</span></label>
                        <input id="percentage" type="number" name="percentage" min="0" max="100" step="0.01" required
                               placeholder="e.g. 78.50"
                               value="<?= htmlspecialchars($profile['percentage'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Profile</button>
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </form>

        <!-- Side Progress & Guidelines Card -->
        <aside style="display: grid; gap: 20px;">
            <div class="card">
                <h3 style="font-size: 16px; margin-bottom: 10px;">Profile Completion</h3>
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; margin-bottom: 8px;">
                    <span style="color: var(--slate-600);"><?= $completion['completed'] ?> of <?= $completion['total'] ?> fields</span>
                    <strong style="color: var(--navy-900);"><?= $completion['percent'] ?>%</strong>
                </div>
                <div class="progress-track light">
                    <div class="progress-fill" style="width: <?= $completion['percent'] ?>%;"></div>
                </div>
                <?php if (!empty($completion['missing'])): ?>
                    <p style="font-size: 12.5px; margin: 10px 0 0; color: var(--slate-500);">
                        <strong>Still needed:</strong> <?= htmlspecialchars(implode(', ', array_slice($completion['missing'], 0, 4))) ?><?= count($completion['missing']) > 4 ? '&hellip;' : '' ?>
                    </p>
                <?php else: ?>
                    <p style="font-size: 12.5px; margin: 10px 0 0; color: var(--emerald-600); font-weight: 600;">
                        All profile fields are complete!
                    </p>
                <?php endif; ?>
            </div>

            <div class="card tips-card">
                <h3>Profile Guidelines</h3>
                <ul class="tips-list">
                    <li><strong>District:</strong> Use the filter box to quickly find any of the 36 Maharashtra districts (former names like Aurangabad, Osmanabad, and Ahmednagar are searchable).</li>
                    <li><strong>Category:</strong> Match your official caste/domicile certificate.</li>
                    <li><strong>Income:</strong> Enter gross annual family income as shown on your latest certificate.</li>
                    <li><strong>Marks:</strong> Keep your percentage accurate to two decimal places (0&ndash;100%).</li>
                </ul>
                <div class="card-footer-action" style="margin-top: 14px;">
                    <a href="guidelines.php#documents" class="btn btn-secondary btn-sm btn-block">View Document Checklist</a>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php renderFooter(); ?>

<script>
(function () {
    var stateSelect = document.getElementById('stateSelect');
    var mhGroup = document.getElementById('districtMhGroup');
    var otherGroup = document.getElementById('districtOtherGroup');
    var mhSelect = document.getElementById('districtMhSelect');
    var otherInput = document.getElementById('districtOtherInput');
    var searchInput = document.getElementById('districtSearch');
    var countHint = document.getElementById('districtCountHint');

    // Snapshot all Maharashtra options for instant client-side filtering
    var allOptions = [];
    if (mhSelect) {
        for (var i = 0; i < mhSelect.options.length; i++) {
            allOptions.push({
                value: mhSelect.options[i].value,
                text: mhSelect.options[i].text,
                selected: mhSelect.options[i].selected
            });
        }
    }

    function filterDistricts() {
        if (!searchInput || !mhSelect) return;
        var q = searchInput.value.trim().toLowerCase();
        var currentVal = mhSelect.value;
        mhSelect.innerHTML = '';

        var matchCount = 0;
        var placeholder = allOptions[0];
        if (placeholder) {
            var pOpt = document.createElement('option');
            pOpt.value = placeholder.value;
            pOpt.text = placeholder.text;
            mhSelect.appendChild(pOpt);
        }

        for (var i = 1; i < allOptions.length; i++) {
            var item = allOptions[i];
            if (q === '' || item.text.toLowerCase().indexOf(q) !== -1 || item.value.toLowerCase().indexOf(q) !== -1) {
                var opt = document.createElement('option');
                opt.value = item.value;
                opt.text = item.text;
                if (item.value === currentVal || (q !== '' && matchCount === 0 && !currentVal)) {
                    opt.selected = (item.value === currentVal);
                }
                mhSelect.appendChild(opt);
                matchCount++;
            }
        }

        if (countHint) {
            countHint.textContent = q === ''
                ? 'Showing all 36 Maharashtra districts.'
                : 'Found ' + matchCount + ' matching district' + (matchCount === 1 ? '' : 's') + '.';
        }
    }

    function syncDistrictField() {
        var isMh = stateSelect.value.toLowerCase() === 'maharashtra';
        if (isMh) {
            mhGroup.style.display = '';
            otherGroup.style.display = 'none';
            mhSelect.required = true;
            otherInput.required = false;
        } else {
            mhGroup.style.display = 'none';
            otherGroup.style.display = '';
            mhSelect.required = false;
            otherInput.required = true;
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterDistricts);
    }
    if (stateSelect) {
        stateSelect.addEventListener('change', syncDistrictField);
        syncDistrictField();
    }
})();
</script>
</body>
</html>
