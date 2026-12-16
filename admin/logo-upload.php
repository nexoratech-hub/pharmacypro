<?php
// ================================================================
// FILE: admin/logo-upload.php
// Handle pharmacy logo upload — redirects back
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);

// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/index.php');
}

if (!csrf_verify()) {
    $_SESSION['flash_error'] = 'Security token invalid.';
    redirect(APP_URL . '/admin/index.php');
}

if (empty($_FILES['sidebar_logo']) || $_FILES['sidebar_logo']['error'] === UPLOAD_ERR_NO_FILE) {
    redirect(APP_URL . '/admin/index.php');
}

$file = $_FILES['sidebar_logo'];

// Validate size
if ($file['size'] > 2 * 1024 * 1024) {
    $_SESSION['flash_error'] = 'File too large. Max 2MB.';
    redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/admin/index.php');
}

// Validate MIME type
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed)) {
    $_SESSION['flash_error'] = 'Invalid file type. Only JPG, PNG, GIF, WebP allowed.';
    redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/admin/index.php');
}

// Generate filename
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$filename = 'logo_' . $pharmacy_id . '_' . time() . '.' . $ext;
$upload_dir = __DIR__ . '/../storage/uploads/logos/';

// Create directory if not exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$target = $upload_dir . $filename;

// Move file
if (move_uploaded_file($file['tmp_name'], $target)) {
    // Delete old logo
    $old = DB::one("SELECT logo FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    if (!empty($old['logo'])) {
        $old_path = __DIR__ . '/../' . $old['logo'];
        if (file_exists($old_path)) {
            @unlink($old_path);
        }
    }

    // Update database
    $relative_path = 'storage/uploads/logos/' . $filename;
    DB::run("UPDATE pharmacies SET logo = ?, updated_at = NOW() WHERE id = ?", [$relative_path, $pharmacy_id]);

    $_SESSION['flash_success'] = 'Logo updated successfully.';
} else {
    $_SESSION['flash_error'] = 'Failed to save file.';
}

// Redirect back
$referer = $_SERVER['HTTP_REFERER'] ?? (APP_URL . '/admin/index.php');
redirect($referer);