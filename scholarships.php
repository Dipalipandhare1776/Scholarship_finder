
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once "backend/db.php";

$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM scholarships";
$params = [];
$types = "";

if ($search !== '') {
    $sql .= " WHERE scholarship_name LIKE ?
              OR provider LIKE ?
              OR category LIKE ?
              OR state LIKE ?";

    $keyword = "%" . $search . "%";

    $params = [$keyword, $keyword, $keyword, $keyword];
    $types = "ssss";
}

$sql .= " ORDER BY scholarship_name ASC";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>All Scholarships - ScholarMatch</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .topbar {
            background: #182848;
            padding: 16px 0;
            color: white;
        }

        .scholarship-card {
            background: white;
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            height: 100%;
        }

        .scholarship-card h5 {
            color: #182848;
            font-weight: bold;
        }

        .muted {
            color: #666;
        }
    </style>
</head>

<body>

<nav class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <h4 class="mb-0">ScholarMatch</h4>

        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>
    </div>
</nav>

<div class="container py-5">

    <h2 class="mb-2">All Scholarships</h2>

    <p class="text-muted">
        Explore scholarship opportunities available in our database.
    </p>

    <form method="GET" class="mb-4">
        <div class="input-group">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search by name, provider, category or state..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button class="btn btn-primary" type="submit">
                Search
            </button>

            <a href="scholarships.php" class="btn btn-secondary">
                Reset
            </a>
        </div>
    </form>

    <p class="fw-semibold">
        <?php echo (int)$total; ?> scholarships found
    </p>

    <div class="row g-4">

        <?php if ($total > 0): ?>

            <?php while ($item = $result->fetch_assoc()): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="card scholarship-card p-4">

                        <h5>
                            <?php echo htmlspecialchars($item['scholarship_name']); ?>
                        </h5>

                        <p class="muted mb-2">
                            Provider:
                            <?php echo htmlspecialchars($item['provider'] ?: 'Not specified'); ?>
                        </p>

                        <p>
                            <?php echo htmlspecialchars($item['description'] ?: 'No description available.'); ?>
                        </p>

                        <hr>

                        <p class="mb-1">
                            <strong>Category:</strong>
                            <?php echo htmlspecialchars($item['category'] ?: 'Verify official conditions'); ?>
                        </p>

                        <p class="mb-1">
                            <strong>State:</strong>
                            <?php echo htmlspecialchars($item['state'] ?: 'Not specified'); ?>
                        </p>

                        <p class="mb-1">
                            <strong>Education:</strong>
                            <?php echo htmlspecialchars($item['education_level'] ?: 'Verify official conditions'); ?>
                        </p>

                        <p class="mb-1">
                            <strong>Maximum Income:</strong>
                            <?php echo $item['max_income'] !== null
                                ? '₹' . number_format((float)$item['max_income'])
                                : 'Check official portal'; ?>
                        </p>

                        <p class="mb-3">
                            <strong>Minimum Percentage:</strong>
                            <?php echo $item['min_percentage'] !== null
                                ? htmlspecialchars($item['min_percentage']) . '%'
                                : 'Check official portal'; ?>
                        </p>

                        <?php if (!empty($item['application_link'])): ?>

                            <a
                                href="<?php echo htmlspecialchars($item['application_link']); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-primary"
                            >
                                Official Website
                            </a>

                        <?php else: ?>

                            <span class="text-muted">
                                Official link unavailable
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="alert alert-info">
                    No scholarships found. Try another search.
                </div>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>
