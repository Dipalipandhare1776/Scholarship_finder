<?php
require_once __DIR__ . "/backend/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || $email === "" || $password === "") {
        $message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
    } else {
        $check = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "This email is already registered. Please log in.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO students (full_name, email, password) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $name, $email, $hashedPassword);

            if ($stmt->execute()) {
                $stmt->close();
                $check->close();
                header("Location: login.php?registered=1");
                exit;
            } else {
                $message = "Registration failed. Please try again.";
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | ScholarMatch</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="auth-card">
    <a class="brand" href="index.php">ScholarMatch</a>
    <h1>Create your account</h1>
    <p class="muted">Register to find scholarships that match your profile.</p>

    <?php if ($message !== ""): ?>
        <div class="notice error"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label for="full_name">Full name</label>
        <input id="full_name" type="text" name="full_name" maxlength="100"
               value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>" required>

        <label for="email">Email address</label>
        <input id="email" type="email" name="email" maxlength="100"
               value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" minlength="8"
               autocomplete="new-password" required>
        <small>Use at least 8 characters.</small>

        <button type="submit">Create account</button>
    </form>

    <p class="bottom-text">Already registered? <a href="login.php">Log in</a></p>
</main>
</body>
</html>
