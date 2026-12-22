<?php
/**
 * ScholarMatch security & session helpers:
 * - CSRF token generation and verification
 * - Flash messages across redirects
 * - Session-based login throttling
 * - Safe local redirect validation
 */

function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    $token = htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verifyCsrf(?string $token = null): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
}

function setFlash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash_message'] = [
        'type' => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!empty($_SESSION['flash_message']) && is_array($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

function safeLocalRedirect(string $candidate, string $fallback = 'dashboard.php'): string
{
    $candidate = trim($candidate);
    if ($candidate === '' || preg_match('/^(https?:)?\/\//i', $candidate) || strpos($candidate, "\n") !== false || strpos($candidate, "\r") !== false) {
        return $fallback;
    }
    // Allow only relative .php paths with optional safe query string
    $parts = parse_url($candidate);
    $path = basename($parts['path'] ?? '');
    $allowedPages = [
        'dashboard.php',
        'profile.php',
        'scholarships.php',
        'check_scholarships.php',
        'my_scholarships.php',
        'guidelines.php',
        'settings.php',
        'admin_scholarships.php',
        'import_scholarships.php',
    ];
    if (!in_array($path, $allowedPages, true)) {
        return $fallback;
    }
    return $path . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '');
}

function getLoginThrottleRemaining(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);
    return max(0, $lockedUntil - time());
}

function recordFailedLogin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_locked_until'] = time() + 60; // 60s cooldown after 5 consecutive failures
        $_SESSION['login_attempts'] = 0;
    }
}

function clearLoginAttempts(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}
