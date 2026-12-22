<?php
/**
 * Shared layout helpers: professional top navigation taskbar,
 * guidelines utility strip, flash notice renderer, and footer.
 */

function getCurrentUserRole(mysqli $conn, int $studentId): string
{
    $stmt = $conn->prepare("SELECT role FROM students WHERE id = ?");
    if (!$stmt) {
        return 'student';
    }
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['role'] ?? 'student';
}

function renderAppHead(string $title): void
{
    $safeTitle = htmlspecialchars($title);
    $cssFile = __DIR__ . '/../assets/style.css';
    $cssVersion = file_exists($cssFile) ? (string)filemtime($cssFile) : '3';
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safeTitle} | ScholarMatch</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v={$cssVersion}">
</head>
HTML;
}

function renderFlashNotice(?array $flash): void
{
    if (!$flash || empty($flash['message'])) {
        return;
    }
    $type = htmlspecialchars($flash['type'] ?? 'info');
    $msg = htmlspecialchars($flash['message']);
    echo "<div class=\"notice {$type}\"><div>{$msg}</div></div>";
}

function renderTaskbar(string $activePage = '', string $studentName = '', string $userRole = 'student', bool $isLoggedIn = true): void
{
    $safeName = htmlspecialchars($studentName ?: 'Student');
    $initials = 'S';
    if ($studentName !== '') {
        $parts = preg_split('/\s+/', trim($studentName));
        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    }

    $navItems = $isLoggedIn
        ? [
            ['href' => 'dashboard.php', 'label' => 'Dashboard', 'key' => 'dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['href' => 'profile.php', 'label' => 'Profile', 'key' => 'profile', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ['href' => 'check_scholarships.php', 'label' => 'Eligibility', 'key' => 'check', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['href' => 'scholarships.php', 'label' => 'Scholarships', 'key' => 'scholarships', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            ['href' => 'my_scholarships.php', 'label' => 'Saved & Tracker', 'key' => 'saved', 'icon' => 'M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z'],
            ['href' => 'guidelines.php', 'label' => 'Guidelines', 'key' => 'guidelines', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        ]
        : [
            ['href' => 'index.php', 'label' => 'Home', 'key' => 'home', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['href' => 'guidelines.php', 'label' => 'Guidelines', 'key' => 'guidelines', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        ];

    if ($isLoggedIn && $userRole === 'admin') {
        $navItems[] = [
            'href' => 'admin_scholarships.php',
            'label' => 'Admin',
            'key' => 'admin',
            'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
        ];
    }

    $homeHref = $isLoggedIn ? 'dashboard.php' : 'index.php';
    ?>
    <header class="taskbar no-print" id="siteTaskbar">
        <div class="taskbar-inner">
            <a class="taskbar-brand" href="<?= $homeHref ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </span>
                <span class="brand-text">ScholarMatch</span>
            </a>

            <button class="taskbar-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" onclick="toggleTaskbarMenu()">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

            <nav class="taskbar-nav" id="taskbarNav" aria-label="Primary navigation">
                <ul class="taskbar-links">
                    <?php foreach ($navItems as $item): ?>
                        <li>
                            <a href="<?= $item['href'] ?>"
                               class="taskbar-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="<?= $item['icon'] ?>"/>
                                </svg>
                                <span><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="taskbar-actions">
                    <?php if ($isLoggedIn): ?>
                        <a href="settings.php" class="user-chip" title="Account settings & password">
                            <span class="user-avatar"><?= htmlspecialchars($initials) ?></span>
                            <span class="user-name"><?= $safeName ?></span>
                            <?php if ($userRole === 'admin'): ?>
                                <span class="role-badge">Admin</span>
                            <?php endif; ?>
                        </a>
                        <a href="logout.php" class="btn-taskbar-logout">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-taskbar-ghost">Log in</a>
                        <a href="register.php" class="btn-taskbar-primary">Register</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>

        <!-- Secondary quick guidelines strip -->
        <div class="guideline-bar">
            <div class="guideline-bar-inner">
                <div class="guideline-pill">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
                    <span><strong>Quick Guide:</strong> Keep your Maharashtra district, category, income &amp; marks accurate. Always verify final rules on official portals.</span>
                </div>
                <div class="guideline-bar-links">
                    <a href="guidelines.php">Guidelines</a>
                    <span class="sep">&middot;</span>
                    <a href="guidelines.php#documents">Documents</a>
                    <?php if ($isLoggedIn): ?>
                        <span class="sep">&middot;</span>
                        <a href="settings.php">Settings</a>
                    <?php endif; ?>
                    <span class="sep">&middot;</span>
                    <a href="https://mahadbt.maharashtra.gov.in/" target="_blank" rel="noopener noreferrer">MahaDBT &#8599;</a>
                    <span class="sep">&middot;</span>
                    <a href="https://scholarships.gov.in/" target="_blank" rel="noopener noreferrer">NSP &#8599;</a>
                </div>
            </div>
        </div>
    </header>
    <script>
    function toggleTaskbarMenu() {
        var nav = document.getElementById('taskbarNav');
        var btn = document.querySelector('.taskbar-toggle');
        if (!nav || !btn) return;
        var open = nav.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    </script>
    <?php
}

function renderFooter(): void
{
    $year = date('Y');
    echo <<<HTML
    <footer class="site-footer no-print">
        <div class="site-footer-inner">
            <div>
                <strong>ScholarMatch</strong> &copy; {$year} &mdash; Student Scholarship Eligibility Finder
            </div>
            <div class="footer-links">
                <a href="guidelines.php">Guidelines</a>
                <a href="guidelines.php#documents">Documents</a>
                <a href="https://mahadbt.maharashtra.gov.in/" target="_blank" rel="noopener noreferrer">MahaDBT Portal</a>
                <a href="https://scholarships.gov.in/" target="_blank" rel="noopener noreferrer">NSP Portal</a>
            </div>
        </div>
    </footer>
HTML;
}
