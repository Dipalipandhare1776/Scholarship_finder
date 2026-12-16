
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once "backend/db.php";

$studentId = $_SESSION['student_id'];

$stmt = $conn->prepare(
    "SELECT role FROM students WHERE id = ?"
);

$stmt->bind_param("i", $studentId);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    die("Access Denied: Only administrators can import scholarships.");
}

$studentId = $_SESSION['student_id'];
$profile = null;
$scholarships = [];
$search = trim($_GET['search'] ?? '');
$message = "";

$stmt = $conn->prepare(
    "SELECT * FROM student_profiles WHERE student_id = ?"
);
$stmt->bind_param("i", $studentId);
$stmt->execute();

$result = $stmt->get_result();
$profile = $result->fetch_assoc();
$stmt->close();

if (!$profile) {
    $message = "Please complete your student profile first.";
} else {

    $result = $conn->query("SELECT * FROM scholarships ORDER BY scholarship_name");

    while ($scholarship = $result->fetch_assoc()) {
    if (
    $search !== '' &&
    stripos(
        $scholarship['scholarship_name'] . ' ' .
        ($scholarship['provider'] ?? ''),
        $search
    ) === false
) {
    continue;
}
        $reasons = [];
        $warnings = [];
        $possible = true;

        // Category matching
        $studentCategory = strtolower(trim($profile['category'] ?? ''));
        $schemeCategory = strtolower(trim($scholarship['category'] ?? ''));

        if (
            $schemeCategory !== '' &&
            $schemeCategory !== 'all' &&
            $schemeCategory !== 'all categories' &&
            $studentCategory !== $schemeCategory
        ) {
            $possible = false;
        }

        // State matching
        $studentState = strtolower(trim($profile['state'] ?? ''));
        $schemeState = strtolower(trim($scholarship['state'] ?? ''));

        if (
            $schemeState !== '' &&
            $schemeState !== 'all india' &&
            $schemeState !== 'all' &&
            $studentState !== $schemeState
        ) {
            $possible = false;
        }

        // Income matching, only when a limit is available
        if ($scholarship['max_income'] !== null &&
            $scholarship['max_income'] !== '') {

            if (
                $profile['annual_income'] === null ||
                $profile['annual_income'] === ''
            ) {
                $warnings[] = "Student income is missing.";
            } elseif (
                (float)$profile['annual_income'] >
                (float)$scholarship['max_income']
            ) {
                $possible = false;
            }
        } else {
            $warnings[] = "Income limit needs official verification.";
        }

        // Percentage matching, only when a limit is available
        if ($scholarship['min_percentage'] !== null &&
            $scholarship['min_percentage'] !== '') {

            if (
                $profile['percentage'] === null ||
                $profile['percentage'] === ''
            ) {
                $warnings[] = "Student percentage is missing.";
            } elseif (
                (float)$profile['percentage'] <
                (float)$scholarship['min_percentage']
            ) {
                $possible = false;
            }
        } else {
            $warnings[] = "Minimum percentage needs official verification.";
        }

        // Course and education conditions may need manual verification
        $warnings[] = "Check course, institution and other scheme conditions on the official portal.";

        if ($possible) {
            $scholarship['warnings'] = $warnings;
            $scholarships[] = $scholarship;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scholarship Results - ScholarMatch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2 class="mb-3">Scholarship Eligibility Results</h2>
        <form method="GET" class="mb-4">
    <div class="input-group">
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Search scholarship or provider..."
            value="<?php echo htmlspecialchars($search); ?>"
        >
        <button type="submit" class="btn btn-primary">
            Search
        </button>
        <a href="check_scholarships.php" class="btn btn-secondary">
            Reset
        </a>
    </div>
</form>
    <a href="dashboard.php" class="btn btn-secondary mb-4">
        Back to Dashboard
    </a>

    <?php if ($message !== ""): ?>

        <div class="alert alert-warning">
            <?php echo htmlspecialchars($message); ?>
            <a href="profile.php">Complete Profile</a>
        </div>

    <?php elseif (empty($scholarships)): ?>

        <div class="alert alert-info">
            No potential scholarship matches found.
            Check your profile details and try again.
        </div>

    <?php else: ?>

        <p>
            We found <?php echo count($scholarships); ?>
            potential scholarship matches.
        </p>

        <?php foreach ($scholarships as $item): ?>

            <div class="card shadow-sm mb-3">
                <div class="card-body">

                    <h5>
                        <?php echo htmlspecialchars($item['scholarship_name']); ?>
                    </h5>

                    <p class="text-muted">
                        Provider:
                        <?php echo htmlspecialchars($item['provider'] ?? 'Not specified'); ?>
                    </p>

                    <p>
                        <?php echo htmlspecialchars($item['description'] ?? ''); ?>
                    </p>

                    <span class="badge bg-warning text-dark">
                        Potential Match - Verify Conditions
                    </span>

                    <ul class="mt-3">
                        <?php foreach ($item['warnings'] as $warning): ?>
                            <li><?php echo htmlspecialchars($warning); ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if (!empty($item['application_link'])): ?>
                        <a href="<?php echo htmlspecialchars($item['application_link']); ?>"
                           target="_blank" rel="noopener noreferrer"
                           class="btn btn-primary btn-sm">
                            Official Website
                        </a>
                    <?php endif; ?>

                </div>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
