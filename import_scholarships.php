
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once "backend/db.php";

$message = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["csv_file"])) {

    if ($_FILES["csv_file"]["error"] !== UPLOAD_ERR_OK) {
        $message = "File upload failed. Please select the CSV again.";
    } else {

        $file = fopen($_FILES["csv_file"]["tmp_name"], "r");

        if ($file === false) {
            $message = "Unable to open CSV file.";
        } else {

            // Read CSV headings
            $headers = fgetcsv($file);

            // Remove UTF-8 BOM from first heading
            if (!empty($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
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

            if ($headers !== $requiredHeaders) {
                $message = "CSV headings do not match required format.";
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
                    $message = "Database error: " . $conn->error;
                    fclose($file);
                } else {

                    $count = 0;
                    $skipped = 0;

                    while (($row = fgetcsv($file)) !== false) {

                        // Skip completely empty rows
                        if ($row === [null] || count($row) === 1 && trim((string)$row[0]) === "") {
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
                        ] = array_map(
                            fn($value) => trim((string)$value),
                            $row
                        );

                        // Scholarship name is compulsory
                        if ($name === "") {
                            $skipped++;
                            $errors[] = "Skipped a row because scholarship name is empty.";
                            continue;
                        }

                        // Allow blank optional numeric fields
                        $income = $income === "" ? null : $income;
                        $percentage = $percentage === "" ? null : $percentage;
                        $deadline = $deadline === "" ? null : $deadline;

                        // Validate income
                        if (
                            $income !== null &&
                            (!is_numeric($income) || (float)$income < 0)
                        ) {
                            $skipped++;
                            $errors[] = "Invalid income value for: " . $name;
                            continue;
                        }

                        // Validate percentage
                        if (
                            $percentage !== null &&
                            (
                                !is_numeric($percentage) ||
                                (float)$percentage < 0 ||
                                (float)$percentage > 100
                            )
                        ) {
                            $skipped++;
                            $errors[] = "Invalid percentage for: " . $name;
                            continue;
                        }

                        // Validate date if provided
                        if ($deadline !== null) {
                            $date = DateTime::createFromFormat('Y-m-d', $deadline);

                            if (!$date || $date->format('Y-m-d') !== $deadline) {
                                $skipped++;
                                $errors[] = "Invalid deadline for: " . $name;
                                continue;
                            }
                        }

                        // Bind all fields as strings.
                        // NULL values remain SQL NULL.
                        $stmt->bind_param(
                            "ssssssssssss",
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
                            $deadline,
                            $name
                        );

                        if (!$stmt->execute()) {
                            $skipped++;
                            $errors[] = "Database error for " . $name . ": " . $stmt->error;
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

                    $message = "$count scholarships imported successfully. $skipped rows skipped.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Scholarships - ScholarMatch</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card shadow p-4 mx-auto" style="max-width: 650px;">

        <h2 class="mb-3">Import Scholarships</h2>

        <p class="text-muted">
            Upload your scholarship CSV file to add scholarship records
            to the ScholarMatch database.
        </p>

        <?php if ($message !== ""): ?>
            <div class="alert alert-info">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-warning">
                <strong>Import details:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach (array_slice($errors, 0, 10) as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label class="form-label">Select CSV File</label>

                <input
                    type="file"
                    name="csv_file"
                    class="form-control"
                    accept=".csv,text/csv"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Import Scholarships
            </button>

            <a href="dashboard.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </form>

    </div>

</div>

</body>
</html>
