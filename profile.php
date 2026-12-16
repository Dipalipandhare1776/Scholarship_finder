
<?php
session_start();
require_once "backend/db.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dob = $_POST['dob'] ?: null;
    $gender = $_POST['gender'];
    $category = $_POST['category'];
    $state = trim($_POST['state']);
    $district = trim($_POST['district']);
    $income = (float)$_POST['income'];
    $education = $_POST['education'];
    $course = trim($_POST['course']);
    $year = $_POST['year'];
    $percentage = (float)$_POST['percentage'];

    if ($income < 0 || $percentage < 0 || $percentage > 100) {
        $message = "Enter valid income and percentage.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO student_profiles
            (student_id, date_of_birth, gender, category, state,
            district, annual_income, education_level, course,
            year_of_study, percentage)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            date_of_birth=VALUES(date_of_birth),
            gender=VALUES(gender),
            category=VALUES(category),
            state=VALUES(state),
            district=VALUES(district),
            annual_income=VALUES(annual_income),
            education_level=VALUES(education_level),
            course=VALUES(course),
            year_of_study=VALUES(year_of_study),
            percentage=VALUES(percentage)"
        );

        $stmt->bind_param(
            "isssssdsssd",
            $student_id, $dob, $gender, $category, $state,
            $district, $income, $education, $course, $year,
            $percentage
        );

        if ($stmt->execute()) {
            $message = "Profile saved successfully!";
        } else {
            $message = "Error saving profile: " . $stmt->error;
        }
    }
}

$stmt = $conn->prepare(
    "SELECT * FROM student_profiles WHERE student_id = ?"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc() ?? [];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Profile - ScholarMatch</title>
    <link href="assets/style.css" rel="stylesheet">
    <style>
        body { font-family: Arial; background:#f4f6fb; padding:25px; }
        .container { max-width:750px; margin:auto; background:white;
                     padding:25px; border-radius:12px; }
        .grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
        label { display:block; margin:12px 0 6px; }
        input, select { width:100%; padding:10px; box-sizing:border-box; }
        button { margin-top:20px; padding:12px 25px; cursor:pointer; }
        .message { color:green; }
        @media(max-width:600px) {
            .grid { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Student Profile</h2>
    <p>Enter your details to find suitable scholarships.</p>

    <p class="message">
        <?= htmlspecialchars($message) ?>
    </p>

    <form method="POST">
        <div class="grid">
            <div>
                <label>Date of Birth</label>
                <input type="date" name="dob"
                    value="<?= htmlspecialchars($profile['date_of_birth'] ?? '') ?>">
            </div>
            <div>
                <label>Gender</label>
                <select name="gender">
                    <option value="">Select</option>
                    <?php foreach (['Male','Female','Other'] as $v): ?>
                    <option value="<?= $v ?>" <?= ($profile['gender'] ?? '') === $v ? 'selected' : '' ?>>
                        <?= $v ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Category</label>
                <select name="category">
                    <option value="">Select</option>
                    <?php foreach (['General','OBC','SC','ST','EWS','Other'] as $v): ?>
                    <option value="<?= $v ?>" <?= ($profile['category'] ?? '') === $v ? 'selected' : '' ?>>
                        <?= $v ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>State</label>
                <input name="state" required value="<?= htmlspecialchars($profile['state'] ?? '') ?>">
            </div>
            <div>
                <label>District</label>
                <input name="district" required value="<?= htmlspecialchars($profile['district'] ?? '') ?>">
            </div>
            <div>
                <label>Annual Family Income (₹)</label>
                <input type="number" name="income" min="0" step="0.01" required value="<?= htmlspecialchars($profile['annual_income'] ?? '0') ?>">
            </div>
            <div>
                <label>Education Level</label>
                <select name="education" required>
                    <option value="">Select</option>
                    <?php foreach (['School','Diploma','Undergraduate','Postgraduate','PhD'] as $v): ?>
                    <option value="<?= $v ?>" <?= ($profile['education_level'] ?? '') === $v ? 'selected' : '' ?>>
                        <?= $v ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Course</label>
                <input name="course" required value="<?= htmlspecialchars($profile['course'] ?? '') ?>">
            </div>
            <div>
                <label>Year of Study</label>
                <select name="year" required>
                    <option value="">Select</option>
                    <?php foreach (['1st Year','2nd Year','3rd Year','4th Year'] as $v): ?>
                    <option value="<?= $v ?>" <?= ($profile['year_of_study'] ?? '') === $v ? 'selected' : '' ?>>
                        <?= $v ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Last Exam Percentage</label>
                <input type="number" name="percentage" min="0" max="100" step="0.01" required value="<?= htmlspecialchars($profile['percentage'] ?? '') ?>">
            </div>
        </div>

        <button type="submit">Save Profile</button>
    </form>

    <p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>
