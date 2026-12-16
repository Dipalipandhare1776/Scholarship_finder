<?php
session_start();
require_once __DIR__ . "/backend/db.php";

if (isset($_SESSION["student_id"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$success = isset($_GET["registered"]) ? "Registration successful. Please log in." : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, password FROM students WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($student = $result->fetch_assoc()) {
        if (password_verify($password, $student["password"])) {
            session_regenerate_id(true);
            $_SESSION["student_id"] = (int)$student["id"];
            $_SESSION["student_name"] = $student["full_name"];

            $stmt->close();
            header("Location: dashboard.php");
            exit;
        }
    }

    $message = "Incorrect email or password.";
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ScholarMatch</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="auth-card">
    <a class="brand" href="index.php">ScholarMatch</a>
    <h1>Student login</h1>
    <p class="muted">Log in to continue to your dashboard.</p>

    <?php if ($success !== ""): ?>
        <div class="notice success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($message !== ""): ?>
        <div class="notice error"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" autocomplete="username" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password"
               autocomplete="current-password" required>

        <button type="submit">Log in</button>
    </form>

    <p class="bottom-text">New to ScholarMatch? <a href="register.php">Create an account</a></p>
</main>
</body>
</html>
