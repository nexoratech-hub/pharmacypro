<?php
// ================================================================
// FILE: core/helpers.php
// ================================================================
// ✅ CSRF helpers (csrf_token, csrf_field, csrf_verify)
// ✅ CSRF for AJAX (csrf_meta, csrf_header_name)
// ✅ Flash messages
// ✅ Post/Get helpers
// ✅ Format helpers (date, datetime, money)
// ✅ Client IP
// ================================================================

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// ── Escape HTML ────────────────────────────────────────────
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ── Redirect ───────────────────────────────────────────────
function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}

// ── Flash messages ─────────────────────────────────────────
function flash(string $key, ?string $message = null, string $type = 'success')
{
    if ($message === null) {
        $msg = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }
    $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
    return null;
}

// ================================================================
// CSRF — Core
// ================================================================

/**
 * Get current CSRF token (generates if missing).
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/**
 * Render hidden CSRF input for forms.
 * Field name: `_csrf`
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF token from POST or header.
 * Accepts: $_POST['_csrf'], or X-CSRF-Token header.
 */
function csrf_verify(?string $token = null): bool
{
    if ($token === null) {
        $token = $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';
    }
    return !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
}

/**
 * Render <meta name="csrf-token" content="..."> for JS.
 * Put in <head> then JS reads: document.querySelector('meta[name="csrf-token"]').content
 */
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

/**
 * CSRF field name (for JS reference).
 */
function csrf_field_name(): string
{
    return '_csrf';
}

/**
 * CSRF header name (for AJAX fetch).
 */
function csrf_header_name(): string
{
    return 'X-CSRF-Token';
}

// ================================================================
// POST / GET
// ================================================================

/**
 * Get trimmed POST value.
 */
function post(string $key, $default = null)
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/**
 * Get trimmed GET value.
 */
function get(string $key, $default = null)
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

// ================================================================
// Client
// ================================================================

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function user_agent(): string
{
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

// ================================================================
// Format
// ================================================================

function fmt_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function fmt_datetime(?string $date): string
{
    return fmt_date($date, 'd/m/Y H:i');
}

function fmt_time(?string $date): string
{
    return fmt_date($date, 'H:i');
}

function money($amount): string
{
    return 'TSh ' . number_format((float) $amount, 0, '.', ',');
}

/**
 * Compact money — TSh 1.5M / TSh 2.3B
 */
function money_short($amount): string
{
    $amount = (float) $amount;
    if ($amount >= 1000000000) {
        return 'TSh ' . number_format($amount / 1000000000, 2) . 'B';
    }
    if ($amount >= 1000000) {
        return 'TSh ' . number_format($amount / 1000000, 2) . 'M';
    }
    if ($amount >= 1000) {
        return 'TSh ' . number_format($amount / 1000, 1) . 'K';
    }
    return 'TSh ' . number_format($amount);
}

// ================================================================
// String
// ================================================================

function str_limit(?string $str, int $limit = 50, string $end = '...'): string
{
    $str = (string) $str;
    if (mb_strlen($str) <= $limit) return $str;
    return mb_substr($str, 0, $limit) . $end;
}

function initials(?string $name): string
{
    $name = trim((string) $name);
    if ($name === '') return '?';
    $parts = preg_split('/\s+/', $name);
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return strtoupper($first . $last);
}

// ================================================================
// Misc
// ================================================================

function is_ajax(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_ok($data = [], int $status = 200): void
{
    json_response(array_merge(['ok' => true], $data), $status);
}

function json_error(string $message, int $status = 400, $extra = []): void
{
    json_response(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}