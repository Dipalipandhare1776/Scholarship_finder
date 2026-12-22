<?php
session_start();
require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/security.php";

if (isset($_SESSION["student_id"])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrf()) {
        $message = "Security token expired. Please refresh and try again.";
    } else {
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
                    exit();
                } else {
                    $message = "Registration failed. Please try again.";
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

renderAppHead('Register');
?>
<body class="auth-page">
<div class="auth-shell">
    <aside class="auth-aside">
        <div>
            <a class="auth-brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </span>
                <span>ScholarMatch</span>
            </a>

            <h2>Start matching with genuine scholarships.</h2>
            <p>Create your free student account in under a minute and track your eligibility across Maharashtra and national schemes.</p>

            <ul class="auth-features">
                <li><span class="auth-check">&#10003;</span><span>Secure password hashing &amp; CSRF-protected forms</span></li>
                <li><span class="auth-check">&#10003;</span><span>Maharashtra districts &amp; reservation categories built in</span></li>
                <li><span class="auth-check">&#10003;</span><span>Application status tracker &amp; printable reports</span></li>
            </ul>
        </div>

        <div class="auth-aside-footer">
            Want to see required documents first? <a href="guidelines.php#documents">View Document Checklist &rarr;</a>
        </div>
    </aside>

    <main class="auth-main">
        <h1>Create your account</h1>
        <p class="muted">Register to find scholarships that match your profile.</p>

        <?php if ($message !== ""): ?>
            <div class="notice error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="auth-form">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="full_name">Full name</label>
                <input id="full_name" type="text" name="full_name" maxlength="100"
                       placeholder="Enter your full name"
                       value="<?= htmlspecialchars($_POST["full_name"] ?? "") ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" maxlength="100"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST["email"] ?? "") ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" minlength="8"
                       placeholder="Minimum 8 characters"
                       autocomplete="new-password" required>
                <span class="field-hint">Use at least 8 characters including letters and numbers.</span>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">Create account</button>
        </form>

        <p class="bottom-text">Already registered? <a href="login.php">Log in</a></p>
    </main>
</div>
</body>
</html>
