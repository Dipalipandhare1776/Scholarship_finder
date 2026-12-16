<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit;
}

$name = htmlspecialchars($_SESSION["student_name"] ?? "Student", ENT_QUOTES, "UTF-8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ScholarMatch</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand light" href="dashboard.php">ScholarMatch</a>
    <a class="logout-link" href="logout.php">Log out</a>
</header>

<main class="dashboard-card">
    <p class="eyebrow">STUDENT DASHBOARD</p>
    <h1>Welcome, <?php echo $name; ?>!</h1>
    <p class="muted">Your account is ready. The next step is to complete your student profile.</p>

    <section class="feature-grid">
        <article class="feature">
            <h2>Complete your profile</h2>
            <p>Add your education, category, location and family income details.</p>
            <span class="status">Coming in next phase</span>
        </article>
        <article class="feature">
            <h2>Find scholarships</h2>
            <p>Check which scholarship schemes may match your details.</p>
            <span class="status">Coming in next phase</span>
        </article>
        <article class="feature">
            <h2>Saved scholarships</h2>
            <p>Keep useful scholarship opportunities in one place.</p>
            <span class="status">Coming in next phase</span>
        </article>
    </section>
</main>
</body>
</html>
