<?php
// ================================================================
// FILE: core/guard.php
// ✅ Auth guards + role checks
// ✅ Subscription access check kwa pharmacy users
// ✅ Friendly messages kwa pending/expired/trial_expired/suspended
// ================================================================

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

// ================================================================
// AUTH GUARDS
// ================================================================

function require_login(): array
{
    $user = Auth::user();
    if (!$user) {
        redirect(APP_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if (!empty($_SESSION['login_at']) && (time() - $_SESSION['login_at']) > SESSION_LIFETIME) {
        Auth::logout();
        redirect(APP_URL . '/auth/login.php?timeout=1');
    }
    return $user;
}

function require_role($roles): array
{
    $user = require_login();
    $roles = (array) $roles;

    if (!in_array($user['role_code'], $roles, true)) {
        http_response_code(403);
        die('403 — Access denied.');
    }

    // ✅ Subscription access check kwa pharmacy users (sio super_admin)
    // Super admin hana pharmacy_id → haizuiliwi
    if (!empty($user['pharmacy_id']) && !in_array('super_admin', $roles, true)) {
        $access = check_pharmacy_access((int)$user['pharmacy_id']);

        if (!$access['allowed']) {
            // Log out na ujumbe wa kirafiki
            $block_data = subscription_access_message($access['code']);

            Auth::logout();

            // Anzisha session mpya kwa ujumbe
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['subscription_block'] = [
                'code'    => $access['code'],
                'title'   => $block_data['title'],
                'message' => $block_data['message'],
                'icon'    => $block_data['icon'],
                'color'   => $block_data['color'],
                'reason'  => $access['reason'],
            ];

            redirect(APP_URL . '/auth/login.php?blocked=1');
        }
    }

    return $user;
}

function can(string $permission): bool
{
    if (empty($_SESSION['user_id'])) return false;
    $user = Auth::user();
    if (!$user) return false;
    return in_array($permission, Auth::permissions((int)$user['role_id']), true);
}

function enforce_password_change(): void
{
    if (empty($_SESSION['must_change_password'])) return;
    $current = basename($_SERVER['PHP_SELF']);
    if ($current === 'change-password.php') return;
    redirect(APP_URL . '/auth/change-password.php?force=1');
}

// ================================================================
// SUBSCRIPTION ACCESS CHECK
// ================================================================
// Inarudisha array:
//   ['allowed' => bool, 'reason' => string, 'code' => string]
//
// code: 'active' | 'trial' | 'trial_expired' | 'pending' | 'expired'
//       | 'suspended' | 'cancelled' | 'no_subscription' | 'unknown'
// ================================================================
function check_pharmacy_access(int $pharmacy_id): array
{
    $pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    if (!$pharmacy) {
        return ['allowed' => false, 'reason' => 'Pharmacy not found.', 'code' => 'not_found'];
    }

    $status = $pharmacy['status'] ?? 'trial';

    // 1. Status-based blocks (hizi ni za haraka)
    if ($status === 'suspended') {
        return [
            'allowed' => false,
            'reason'  => 'Akaunti yako imesimamishwa (suspended).',
            'code'    => 'suspended',
        ];
    }
    if ($status === 'cancelled') {
        return [
            'allowed' => false,
            'reason'  => 'Subscription yako imefutwa (cancelled).',
            'code'    => 'cancelled',
        ];
    }
    if ($status === 'expired') {
        return [
            'allowed' => false,
            'reason'  => 'Subscription yako imeisha (expired).',
            'code'    => 'expired',
        ];
    }

    // 2. Trial status — angalia trial_ends_at
    if ($status === 'trial') {
        $trial_ends = $pharmacy['trial_ends_at'] ?? null;

        // Kama trial_ends_at haipo (NULL) — tuna-ruhusu (labda trial haina kikomo)
        if (!$trial_ends) {
            return ['allowed' => true, 'reason' => '', 'code' => 'trial'];
        }

        if (strtotime($trial_ends) < time()) {
            return [
                'allowed' => false,
                'reason'  => 'Trial yako imeisha.',
                'code'    => 'trial_expired',
            ];
        }

        // Trial hai
        return ['allowed' => true, 'reason' => '', 'code' => 'trial'];
    }

    // 3. Active — angalia subscription ya hivi karibuni
    $sub = DB::one("
        SELECT * FROM subscriptions
        WHERE pharmacy_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ", [$pharmacy_id]);

    if (!$sub) {
        return [
            'allowed' => false,
            'reason'  => 'Hakuna subscription inayotumika.',
            'code'    => 'no_subscription',
        ];
    }

    // Subscription pending — haijalipwa
    if ($sub['status'] === 'pending') {
        return [
            'allowed' => false,
            'reason'  => 'Subscription yako bado haijalipwa (pending).',
            'code'    => 'pending',
        ];
    }

    if (in_array($sub['status'], ['failed', 'cancelled', 'refunded'], true)) {
        return [
            'allowed' => false,
            'reason'  => 'Subscription yako imeisha.',
            'code'    => $sub['status'],
        ];
    }

    // Subscription paid — angalia period_end
    if ($sub['status'] === 'paid') {
        if (!empty($sub['period_end']) && strtotime($sub['period_end']) < time()) {
            return [
                'allowed' => false,
                'reason'  => 'Subscription yako imeisha (expired).',
                'code'    => 'expired',
            ];
        }
        // Paid + hai
        return ['allowed' => true, 'reason' => '', 'code' => 'active'];
    }

    // Fallback
    return [
        'allowed' => false,
        'reason'  => 'Subscription yako haiwezi kuthibitishwa.',
        'code'    => 'unknown',
    ];
}

// ================================================================
// FRIENDLY MESSAGES — kwa subscription block
// ================================================================
// Inarudisha array: ['title', 'message', 'icon', 'color']
// ================================================================
function subscription_access_message(string $code): array
{
    // Chukua contact info kutoka system_settings (kama ipo)
    $platform_email = 'support@bismarttech.co.tz';
    $platform_phone = '+255700000000';

    try {
        $row = DB::one("SELECT setting_value FROM system_settings WHERE setting_key = 'platform_email'");
        if ($row && !empty($row['setting_value'])) $platform_email = $row['setting_value'];

        $row = DB::one("SELECT setting_value FROM system_settings WHERE setting_key = 'platform_phone'");
        if ($row && !empty($row['setting_value'])) $platform_phone = $row['setting_value'];
    } catch (Exception $e) {
        // fallback default tayari zimewekwa
    }

    $contact = "Unaweza kuwasiliana nasi kwa: <strong>{$platform_email}</strong> au <strong>{$platform_phone}</strong>.";

    switch ($code) {
        case 'pending':
            return [
                'title'   => 'Subscription Yako Bado Haijalipwa',
                'message' => "Subscription yako bado haijalipwa (pending). Tafadhali lipia ili kuendelea kutumia mfumo. {$contact}",
                'icon'    => 'fa-hourglass-half',
                'color'   => 'amber',
            ];
        case 'trial_expired':
            return [
                'title'   => 'Trial Yako Imeisha',
                'message' => "Trial yako ya bure imeisha. Tafadhali lipia package ili kuendelea kutumia mfumo. {$contact}",
                'icon'    => 'fa-clock',
                'color'   => 'amber',
            ];
        case 'expired':
            return [
                'title'   => 'Subscription Yako Imeisha',
                'message' => "Subscription yako imeisha (expired). Tafadhali lipia ili kuendelea kutumia mfumo. {$contact}",
                'icon'    => 'fa-calendar-xmark',
                'color'   => 'red',
            ];
        case 'suspended':
            return [
                'title'   => 'Akaunti Yako Imesimamishwa',
                'message' => "Akaunti yako imesimamishwa (suspended). {$contact}",
                'icon'    => 'fa-ban',
                'color'   => 'red',
            ];
        case 'cancelled':
            return [
                'title'   => 'Subscription Yako Imefutwa',
                'message' => "Subscription yako imefutwa (cancelled). {$contact}",
                'icon'    => 'fa-circle-xmark',
                'color'   => 'red',
            ];
        case 'no_subscription':
            return [
                'title'   => 'Hakuna Subscription',
                'message' => "Hakuna subscription inayotumika kwa akaunti yako. {$contact}",
                'icon'    => 'fa-file-invoice',
                'color'   => 'amber',
            ];
        case 'failed':
        case 'refunded':
            return [
                'title'   => 'Subscription Yako Imeisha',
                'message' => "Subscription yako imeisha. {$contact}",
                'icon'    => 'fa-circle-xmark',
                'color'   => 'red',
            ];
        default:
            return [
                'title'   => 'Subscription Haijathibitishwa',
                'message' => "Subscription yako haiwezi kuthibitishwa kwa sasa. {$contact}",
                'icon'    => 'fa-circle-exclamation',
                'color'   => 'amber',
            ];
    }
}