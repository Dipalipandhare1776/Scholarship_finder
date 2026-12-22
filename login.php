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
$success = isset($_GET["registered"]) ? "Registration successful! Please log in to continue." : "";
$lockRemaining = getLoginThrottleRemaining();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($lockRemaining > 0) {
        $message = "Too many failed attempts. Please wait {$lockRemaining} seconds before trying again.";
    } elseif (!verifyCsrf()) {
        $message = "Security token expired. Please refresh and try again.";
    } else {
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
                clearLoginAttempts();
                session_regenerate_id(true);
                $_SESSION["student_id"] = (int)$student["id"];
                $_SESSION["student_name"] = $student["full_name"];

                $stmt->close();
                header("Location: dashboard.php");
                exit();
            }
        }

        recordFailedLogin();
        $lockRemaining = getLoginThrottleRemaining();
        $message = $lockRemaining > 0
            ? "Too many failed attempts. Please wait {$lockRemaining} seconds before trying again."
            : "Incorrect email or password.";
        $stmt->close();
    }
}

renderAppHead('Login');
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

            <h2>Find scholarships built for your profile.</h2>
            <p>A student-first eligibility checker covering Maharashtra (MahaDBT), National (NSP), AICTE, and foundation scholarship schemes.</p>

            <ul class="auth-features">
                <li><span class="auth-check">&#10003;</span><span>Searchable list of all 36 Maharashtra districts</span></li>
                <li><span class="auth-check">&#10003;</span><span>Smart match score with full reason breakdown</span></li>
                <li><span class="auth-check">&#10003;</span><span>Save bookmarks &amp; track every application</span></li>
            </ul>
        </div>

        <div class="auth-aside-footer">
            Need help getting started? <a href="guidelines.php">Read Application Guidelines &rarr;</a>
        </div>
    </aside>

    <main class="auth-main">
        <h1>Student login</h1>
        <p class="muted">Sign in to access your dashboard and matched scholarships.</p>

        <?php if ($success !== ""): ?>
            <div class="notice success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($message !== ""): ?>
            <div class="notice error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="auth-form">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" placeholder="you@example.com"
                       autocomplete="username" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" placeholder="Enter your password"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">Log in</button>
        </form>

        <p class="bottom-text">New to ScholarMatch? <a href="register.php">Create an account</a></p>
        <p class="bottom-text" style="margin-top: 8px;"><a href="index.php">&larr; Back to Home</a></p>
    </main>
</div>
</body>
</html>
