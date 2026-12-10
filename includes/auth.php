<?php
declare(strict_types=1);

/**
 * Shared authentication, session, CSRF, flash messaging, and formatting helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Escapes HTML output safely.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Resolves relative path prefix to the project root ('', '../', or '../../').
 */
function resolveBasePath(?string $explicit = null): string
{
    if ($explicit !== null) {
        return $explicit;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#/backend/[^/]+/[^/]+$#', $script)) {
        return '../../';
    }
    if (preg_match('#/(customer|restaurant|staff)/[^/]+$#', $script)) {
        return '../';
    }
    return '';
}

/**
 * Returns or initializes a per-session CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies submitted CSRF token.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Stores a one-time flash notification in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash message.
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Checks whether a user is logged in.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

/**
 * Returns the authenticated user session payload or null.
 */
function currentUser(): ?array
{
    return isLoggedIn() ? $_SESSION['user'] : null;
}

/**
 * Returns the dashboard URL relative to the root for a given role.
 */
function roleDashboardPath(string $role): string
{
    return match ($role) {
        'restaurant' => 'restaurant/dashboard.php',
        'staff' => 'staff/dashboard.php',
        default => 'customer/dashboard.php',
    };
}

/**
 * Redirects to the target path (relative to project root) and exits.
 */
function redirectTo(string $relativePath, string $basePath = ''): never
{
    header('Location: ' . $basePath . ltrim($relativePath, '/'));
    exit;
}

/**
 * Requires an authenticated user, otherwise redirects to login.
 */
function requireAuth(string $basePath = ''): array
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to access that page.');
        redirectTo('login.php', $basePath);
    }
    return $_SESSION['user'];
}

/**
 * Requires the authenticated user to hold one of the allowed roles.
 */
function requireRole(string|array $roles, string $basePath = ''): array
{
    $user = requireAuth($basePath);
    $allowed = is_array($roles) ? $roles : [$roles];

    if (!in_array($user['role'], $allowed, true)) {
        setFlash('danger', 'You do not have permission to access that portal.');
        redirectTo(roleDashboardPath($user['role']), $basePath);
    }

    return $user;
}

/**
 * Formats currency values consistently.
 */
function formatMoney(float|int|string $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

/**
 * Maps status keys to CSS badge modifier classes.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'confirmed', 'reviewed', 'active', 'bank_transfer' => 'badge-info',
        'preparing', 'paused' => 'badge-purple',
        'ready' => 'badge-teal',
        'out_for_delivery' => 'badge-indigo',
        'delivered', 'consumed', 'paid', 'resolved', 'completed' => 'badge-success',
        'cancelled', 'failed', 'refunded' => 'badge-danger',
        default => 'badge-warning',
    };
}

/**
 * Converts snake_case status strings to Title Case labels.
 */
function statusLabel(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}
