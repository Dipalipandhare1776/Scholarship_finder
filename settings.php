<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/backend/db.php";
require_once __DIR__ . "/includes/layout.php";
require_once __DIR__ . "/includes/security.php";

$studentId = (int)$_SESSION['student_id'];
$userRole = getCurrentUserRole($conn, $studentId);

$stmt = $conn->prepare("SELECT full_name, email, role, created_at FROM students WHERE id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

$studentName = $account['full_name'] ?? ($_SESSION['student_name'] ?? 'Student');
$message = "";
$messageType = "success";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $message = "Security token expired. Please refresh and try again.";
        $messageType = "error";
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'update_name') {
            $newName = trim((string)($_POST['full_name'] ?? ''));
            if ($newName === '' || strlen($newName) > 100) {
                $message = "Please enter a valid full name (1 to 100 characters).";
                $messageType = "error";
            } else {
                $upd = $conn->prepare("UPDATE students SET full_name = ? WHERE id = ?");
                $upd->bind_param("si", $newName, $studentId);
                if ($upd->execute()) {
                    $_SESSION['student_name'] = $newName;
                    $studentName = $newName;
                    $account['full_name'] = $newName;
                    $message = "Display name updated successfully.";
                    $messageType = "success";
                } else {
                    $message = "Could not update name. Please try again.";
                    $messageType = "error";
                }
                $upd->close();
            }
        } elseif ($formAction === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $message = "Please fill in all password fields.";
                $messageType = "error";
            } elseif (strlen($newPassword) < 8) {
                $message = "New password must be at least 8 characters long.";
                $messageType = "error";
            } elseif ($newPassword !== $confirmPassword) {
                $message = "New password and confirmation do not match.";
                $messageType = "error";
            } else {
                $pwStmt = $conn->prepare("SELECT password FROM students WHERE id = ?");
                $pwStmt->bind_param("i", $studentId);
                $pwStmt->execute();
                $pwRow = $pwStmt->get_result()->fetch_assoc();
                $pwStmt->close();

                if (!$pwRow || !password_verify($currentPassword, $pwRow['password'])) {
                    $message = "Your current password is incorrect.";
                    $messageType = "error";
                } else {
                    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
                    $upd->bind_param("si", $hashed, $studentId);
                    if ($upd->execute()) {
                        session_regenerate_id(true);
                        $message = "Password changed successfully!";
                        $messageType = "success";
                    } else {
                        $message = "Failed to update password. Please try again.";
                        $messageType = "error";
                    }
                    $upd->close();
                }
            }
        }
    }
}

renderAppHead('Account Settings');
?>
<body>
<?php renderTaskbar('', $studentName, $userRole, true); ?>

<main class="page-wrapper">
    <div class="page-header">
        <div>
            <span class="eyebrow">Account</span>
            <h1 class="page-title">Account Settings</h1>
            <p class="page-subtitle">Manage your display name, login security, and password.</p>
        </div>
        <a href="profile.php" class="btn btn-secondary btn-sm">Edit Scholarship Profile</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="notice <?= $messageType ?>"><div><?= htmlspecialchars($message) ?></div></div>
    <?php endif; ?>

    <div class="profile-layout">
        <div style="display: grid; gap: 22px;">
            <!-- Update Name -->
            <form method="POST" action="settings.php" class="card">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="update_name">
                <h2 class="form-section-title">Account Details</h2>
                <p class="form-section-desc">Your email is used for logging in to ScholarMatch.</p>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="req">*</span></label>
                        <input id="full_name" type="text" name="full_name" maxlength="100" required
                               value="<?= htmlspecialchars($account['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Registered Email</label>
                        <input type="email" value="<?= htmlspecialchars($account['email'] ?? '') ?>" disabled style="background: var(--slate-100); color: var(--slate-500);">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Update Name</button>
                </div>
            </form>

            <!-- Change Password -->
            <form method="POST" action="settings.php" class="card">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="change_password">
                <h2 class="form-section-title">Change Password</h2>
                <p class="form-section-desc">Use a strong, unique password with at least 8 characters.</p>

                <div class="form-grid">
                    <div class="form-group full">
                        <label for="current_password">Current Password <span class="req">*</span></label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password <span class="req">*</span></label>
                        <input id="new_password" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password <span class="req">*</span></label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-dark btn-sm">Change Password</button>
                </div>
            </form>
        </div>

        <aside class="card tips-card">
            <h3>Account Summary</h3>
            <ul class="tips-list" style="list-style: none; padding-left: 0;">
                <li><strong>Role:</strong> <?= htmlspecialchars(ucfirst($account['role'] ?? 'student')) ?></li>
                <li><strong>Member Since:</strong> <?= !empty($account['created_at']) ? htmlspecialchars(date('d M Y', strtotime($account['created_at']))) : '—' ?></li>
                <li><strong>Password Security:</strong> Stored using PHP <code>password_hash()</code> bcrypt/argon hashing.</li>
                <li><strong>CSRF Protection:</strong> Enabled on all account and scholarship forms.</li>
            </ul>
            <div class="card-footer-action" style="margin-top: 14px;">
                <a href="logout.php" class="btn btn-secondary btn-sm btn-block">Sign Out</a>
            </div>
        </aside>
    </div>
</main>

<?php renderFooter(); ?>
</body>
</html>
