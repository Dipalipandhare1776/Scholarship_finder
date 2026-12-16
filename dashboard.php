
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once "backend/db.php";

$studentId = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';

// Get actual role from database
$roleStmt = $conn->prepare(
    "SELECT role FROM students WHERE id = ?"
);

$roleStmt->bind_param("i", $studentId);
$roleStmt->execute();

$roleResult = $roleStmt->get_result();
$user = $roleResult->fetch_assoc();

$roleStmt->close();

$userRole = $user['role'] ?? 'student';

// Get student profile
$stmt = $conn->prepare(
    "SELECT * FROM student_profiles WHERE student_id = ?"
);

$stmt->bind_param("i", $studentId);
$stmt->execute();

$profileResult = $stmt->get_result();
$profile = $profileResult->fetch_assoc();

$stmt->close();

// Count scholarships
$scholarshipCount = 0;

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM scholarships"
);

if ($result) {
    $scholarshipCount = $result->fetch_assoc()['total'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ScholarMatch Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #182848;
            padding: 14px 0;
        }

        .navbar-brand {
            color: white;
            font-size: 23px;
            font-weight: bold;
        }

        .navbar-brand:hover {
            color: #ddd;
        }

        .logout-btn {
            white-space: nowrap;
            min-width: 90px;
            display: inline-block;
            text-align: center;
        }

        .welcome-section {
            background: linear-gradient(120deg, #182848, #4b6cb7);
            color: white;
            padding: 35px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .dashboard-card {
            background: white;
            border: none;
            border-radius: 14px;
            padding: 25px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            transition: 0.2s;
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
        }

        .dashboard-card h5 {
            font-weight: bold;
            margin-bottom: 12px;
        }

        .dashboard-card p {
            color: #666;
            min-height: 45px;
        }

        .main-title {
            font-weight: bold;
            color: #182848;
        }

        footer {
            color: #777;
            text-align: center;
            padding: 25px;
        }
    </style>

</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand">
    <div class="container">

        <a class="navbar-brand text-decoration-none"
           href="dashboard.php">
            ScholarMatch
        </a>

        <div class="ms-auto flex-shrink-0">
            <a href="logout.php"
               class="btn btn-outline-light btn-sm logout-btn">
                Logout
            </a>
        </div>

    </div>
</nav>


<div class="container">

    <!-- WELCOME -->
    <div class="welcome-section">

        <h2>
            Welcome, <?php echo htmlspecialchars($studentName); ?>!
        </h2>

        <p class="mb-0">
            Find scholarships that match your education and eligibility.
        </p>

    </div>


    <!-- DASHBOARD -->
    <div class="mt-5">

        <h3 class="main-title mb-4">
            Your Dashboard
        </h3>

        <div class="row g-4">

            <!-- PROFILE -->
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card">

                    <h5>My Profile</h5>

                    <p>
                        <?php if ($profile): ?>
                            Your student profile is saved.
                        <?php else: ?>
                            Complete your personal and educational details.
                        <?php endif; ?>
                    </p>

                    <a href="profile.php" class="btn btn-primary">
                        <?php echo $profile ? 'Edit Profile' : 'Complete Profile'; ?>
                    </a>

                </div>
            </div>


            <!-- ELIGIBILITY CHECKER -->
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card">

                    <h5>Check Scholarships</h5>

                    <p>
                        Discover potential scholarships based on your profile.
                    </p>

                    <a href="check_scholarships.php"
                       class="btn btn-success">
                        Check Now
                    </a>

                </div>
            </div>


            <!-- SEARCH -->
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card">

                    <h5>Search Scholarships</h5>

                   <!-- VIEW ALL SCHOLARSHIPS -->
<div class="col-md-6 col-lg-4">
    <div class="dashboard-card">

        <h5>View All Scholarships</h5>

        <p>
            Browse and search all available scholarship opportunities.
        </p>

        <a href="scholarships.php"
           class="btn btn-primary">
            View All Scholarships
        </a>

    </div>
</div>


            <!-- ADMIN ONLY IMPORT CARD -->
            <?php if ($userRole === 'admin'): ?>

                <div class="col-md-6 col-lg-4">
                    <div class="dashboard-card">

                        <h5>Import Scholarships</h5>

                        <p>
                            Add scholarship records using a CSV file.
                        </p>

                        <a href="import_scholarships.php"
                           class="btn btn-dark">
                            Import CSV
                        </a>

                    </div>
                </div>

            <?php endif; ?>


            <!-- SCHOLARSHIP COUNT -->
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card">

                    <h5>Available Scholarships</h5>

                    <h2 class="text-primary">
                        <?php echo (int)$scholarshipCount; ?>
                    </h2>

                    <p>
                        Scholarship records currently stored in the database.
                    </p>

                </div>
            </div>

        </div>

    </div>

</div>


<footer>
    ScholarMatch &copy; <?php echo date("Y"); ?>
    | Scholarship Finder
</footer>

</body>
</html>
