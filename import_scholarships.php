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

if ($userRole !== 'admin') {
    http_response_code(403);
    renderAppHead('Access Denied');
    echo '<body>';
    renderTaskbar('admin', $studentName, $userRole, true);
    echo '<main class="page-wrapper"><div class="notice error"><div><strong>Access Denied:</strong> Only administrators can import scholarship CSV files.</div></div><a href="dashboard.php" class="btn btn-primary btn-sm">Back to Dashboard</a></main>';
    renderFooter();
    echo '</body></html>';
    exit();
}

$requiredHeaders = [
    "scholarship_name",
    "provider",
    "description",
    "category",
    "state",
    "max_income",
    "min_percentage",
    "education_level",
    "eligible_courses",
    "application_link",
    "deadline"
];

// Serve downloadable sample CSV template
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="scholarmatch_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $requiredHeaders);
    fputcsv($out, [
        'Sample Post-Matric Scholarship',
        'Government of Maharashtra (MahaDBT)',
        'Replace this row with verified scheme details.',
        'OBC',
        'Maharashtra',
        '150000',
        '50',
        'Post-Matric',
        'Eligible courses as listed on MahaDBT',
        'https://mahadbt.maharashtra.gov.in/',
        '2027-03-31'
    ]);
    fclose($out);
    exit();
}

$message = "";
$messageType = "info";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["csv_file"])) {
    if (!verifyCsrf()) {
        $message = "Security token expired. Please refresh and try again.";
        $messageType = "error";
    } elseif ($_FILES["csv_file"]["error"] !== UPLOAD_ERR_OK) {
        $message = "File upload failed. Please select the CSV again.";
        $messageType = "error";
    } else {
        $file = fopen($_FILES["csv_file"]["tmp_name"], "r");

        if ($file === false) {
            $message = "Unable to open CSV file.";
            $messageType = "error";
        } else {
            $headers = fgetcsv($file);

            if (!empty($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }

            if ($headers !== $requiredHeaders) {
                $message = "CSV headings do not match the required format listed below.";
                $messageType = "error";
                fclose($file);
            } else {
                $sql = "INSERT INTO scholarships
                (scholarship_name, provider, description, category, state,
                 max_income, min_percentage, education_level,
                 eligible_courses, application_link, deadline)
                SELECT ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                WHERE NOT EXISTS (
                    SELECT 1 FROM scholarships
                    WHERE scholarship_name = ?
                )";

                $stmt = $conn->prepare($sql);

                if (!$stmt) {
                    error_log('Import prepare failed: ' . $conn->error);
                    $message = "Database error preparing import statement.";
                    $messageType = "error";
                    fclose($file);
                } else {
                    $count = 0;
                    $skipped = 0;

                    while (($row = fgetcsv($file)) !== false) {
                        if ($row === [null] || (count($row) === 1 && trim((string)$row[0]) === "")) {
                            continue;
                        }

                        if (count($row) !== 11) {
                            $skipped++;
                            $errors[] = "A row has an incorrect number of columns.";
                            continue;
                        }

                        [
                            $name,
                            $provider,
                            $description,
                            $category,
                            $state,
                            $income,
                            $percentage,
                            $education_level,
                            $eligible_courses,
                            $application_link,
                            $deadline
                        ] = array_map(fn($value) => trim((string)$value), $row);

                        if ($name === "") {
                            $skipped++;
                            $errors[] = "Skipped a row because scholarship name is empty.";
                            continue;
                        }

                        $income = $income === "" ? null : $income;
                        $percentage = $percentage === "" ? null : $percentage;
                        $deadline = $deadline === "" ? null : $deadline;

                        if ($income !== null && (!is_numeric($income) || (float)$income < 0)) {
                            $skipped++;
                            $errors[] = "Invalid income value for: " . $name;
                            continue;
                        }

                        if ($percentage !== null && (!is_numeric($percentage) || (float)$percentage < 0 || (float)$percentage > 100)) {
                            $skipped++;
                            $errors[] = "Invalid percentage for: " . $name;
                            continue;
                        }

                        if ($deadline !== null) {
                            $date = DateTime::createFromFormat('Y-m-d', $deadline);
                            if (!$date || $date->format('Y-m-d') !== $deadline) {
                                $skipped++;
                                $errors[] = "Invalid deadline for: " . $name;
                                continue;
                            }
                        }

                        $stmt->bind_param(
                            "ssssssssssss",
                            $name, $provider, $description, $category, $state,
                            $income, $percentage, $education_level, $eligible_courses,
                            $application_link, $deadline, $name
                        );

                        if (!$stmt->execute()) {
                            $skipped++;
                            $errors[] = "Database error for: " . $name;
                            continue;
                        }

                        if ($stmt->affected_rows > 0) {
                            $count++;
                        } else {
                            $skipped++;
                            $errors[] = "Already exists: " . $name;
                        }
                    }

                    fclose($file);
                    $stmt->close();

                    $message = "$count scholarship(s) imported successfully. $skipped row(s) skipped.";
                    $messageType = $count > 0 ? "success" : "info";
                }
            }
        }
    }
}

renderAppHead('Import Scholarships');
?>
<body>
<?php renderTaskbar('admin', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Administration</span>
            <h1 class="page-title">Import Scholarships (CSV)</h1>
            <p class="page-subtitle">Upload a verified CSV file to bulk-add scholarship records without duplicating existing entries.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="import_scholarships.php?download_template=1" class="btn btn-success btn-sm">&#8595; Download Sample CSV</a>
            <a href="admin_scholarships.php" class="btn btn-secondary btn-sm">Manage Individual Schemes</a>
        </div>
    </div>

    <div class="profile-layout">
        <div class="card">
            <?php if ($message !== ""): ?>
                <div class="notice <?= $messageType ?>">
                    <div><?= htmlspecialchars($message) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="notice warning" style="display: block;">
                    <strong>Import details:</strong>
                    <ul>
                        <?php foreach (array_slice($errors, 0, 12) as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="csv_file">Select CSV File <span class="req">*</span></label>
                    <input id="csv_file" type="file" name="csv_file" accept=".csv,text/csv" required>
                    <span class="field-hint">UTF-8 encoded CSV file matching the exact 11 required columns.</span>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Import Scholarships</button>
                    <a href="admin_scholarships.php" class="btn btn-secondary">Back to Admin Panel</a>
                </div>
            </form>
        </div>

        <aside class="card tips-card">
            <h3>Required CSV Columns</h3>
            <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 6px;">Keep these exact headers in row 1 in this order:</p>
            <div class="code-chip-list">
                <?php foreach ($requiredHeaders as $col): ?>
                    <span class="code-chip"><?= htmlspecialchars($col) ?></span>
                <?php endforeach; ?>
            </div>
            <p style="font-size: 12.5px; color: var(--slate-500); margin: 14px 0 0;">
                Use <code>YYYY-MM-DD</code> for deadlines. Numeric fields (<code>max_income</code>, <code>min_percentage</code>) and <code>deadline</code> may be left blank.
            </p>
            <div class="card-footer-action" style="margin-top: 14px;">
                <a href="import_scholarships.php?download_template=1" class="btn btn-secondary btn-sm btn-block">&#8595; Download CSV Template</a>
            </div>
        </aside>
    </div>
</main>

<?php renderFooter(); ?>
</body>
</html>
