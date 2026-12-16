<?php
// ================================================================
// FILE: admin/profile.php
// Admin Profile — change photo + password
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$user_id      = (int) $current_user['id'];
$page_title   = 'My Profile';

// Fetch fresh user data
$user = DB::one("SELECT * FROM users WHERE id = ?", [$user_id]);

$errors = [];

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid.';
    } else {
        $action = post('action', 'photo');

        // ---- Photo upload ----
        if ($action === 'photo' && !empty($_FILES['profile_pic'])) {
            $file = $_FILES['profile_pic'];

            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Please choose a file.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'File too large. Max 2MB.';
            } else {
                $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                if (!in_array($mime, $allowed)) {
                    $errors[] = 'Invalid file type. Only JPG, PNG, GIF, WebP allowed.';
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                    $upload_dir = __DIR__ . '/../storage/uploads/avatars/';

                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                    $target = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        // Delete old photo
                        if (!empty($user['profile_pic'])) {
                            $old_path = __DIR__ . '/../' . $user['profile_pic'];
                            if (file_exists($old_path)) @unlink($old_path);
                        }

                        $relative = 'storage/uploads/avatars/' . $filename;
                        DB::run("UPDATE users SET profile_pic = ?, updated_at = NOW() WHERE id = ?", [$relative, $user_id]);

                        $_SESSION['flash_success'] = 'Profile picture updated.';
                        redirect(APP_URL . '/admin/profile.php');
                    } else {
                        $errors[] = 'Failed to save file.';
                    }
                }
            }
        }

        // ---- Update profile ----
        if ($action === 'info') {
            $full_name = trim(post('full_name', ''));
            $phone     = trim(post('phone', ''));
            $email     = trim(post('email', ''));

            if ($full_name === '') $errors[] = 'Full name is required.';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';

            if (empty($errors)) {
                // Email uniqueness (excluding current user)
                $exists = DB::one("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user_id]);
                if ($exists) $errors[] = 'Email is already used by another account.';
            }

            if (empty($errors)) {
                DB::run("UPDATE users SET full_name = ?, phone = ?, email = ?, updated_at = NOW() WHERE id = ?", [
                    $full_name, $phone ?: null, $email, $user_id
                ]);
                $_SESSION['flash_success'] = 'Profile updated.';
                redirect(APP_URL . '/admin/profile.php');
            }
        }

        // ---- Change password ----
        if ($action === 'password') {
            $current  = post('current_password', '');
            $new      = post('new_password', '');
            $confirm  = post('confirm_password', '');

            if (!password_verify($current, $user['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            }
            if (strlen($new) < 6) $errors[] = 'New password must be at least 6 characters.';
            if ($new !== $confirm) $errors[] = 'Passwords do not match.';

            if (empty($errors)) {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                DB::run("UPDATE users SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?", [$hash, $user_id]);
                $_SESSION['flash_success'] = 'Password changed successfully.';
                redirect(APP_URL . '/admin/profile.php');
            }
        }
    }
}

// Re-fetch user after POST
$user = DB::one("SELECT * FROM users WHERE id = ?", [$user_id]);
$profile_pic = $user['profile_pic'] ?? null;
$full_name   = $user['full_name'] ?? 'Admin';
$role_label  = 'Administrator';

$current_page = basename($_SERVER['PHP_SELF']);

require __DIR__ . '/../includes/admin-sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($full_name) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #007EFF;
            --primary-dk: #0066CC;
            --blue-50: #EFF6FF;
            --blue-100: #DBEAFE;
            --blue-200: #BFDBFE;
            --blue-300: #93C5FD;
            --green-50: #ECFDF5;
            --green-200: #A7F3D0;
            --green-500: #10B981;
            --green-700: #047857;
            --red-50: #FEF2F2;
            --red-200: #FECACA;
            --red-500: #EF4444;
            --red-600: #DC2626;
            --slate-50: #F8FAFC;
            --slate-100: #F1F5F9;
            --slate-200: #E2E8F0;
            --slate-300: #CBD5E1;
            --slate-400: #94A3B8;
            --slate-500: #64748B;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1E293B;
            --sidebar-w: 270px;
            --sidebar-w-collapsed: 80px;
            --header-h: 70px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 100%; overflow-x: hidden; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--slate-50);
            background-image:
                radial-gradient(at 0% 0%, rgba(0, 126, 255, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(59, 130, 246, 0.05) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--slate-700);
            min-height: 100vh;
        }
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            width: calc(100% - var(--sidebar-w));
            transition: margin-left 0.3s, width 0.3s;
        }
        body.sidebar-collapsed .sa-main {
            margin-left: var(--sidebar-w-collapsed);
            width: calc(100% - var(--sidebar-w-collapsed));
        }
        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; width: 100%; }
        }
        .sa-content { padding: 1.75rem; max-width: 1200px; margin: 0 auto; width: 100%; }

        .sa-page-header { margin-bottom: 1.5rem; }
        .sa-page-header h1 {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--slate-800);
            letter-spacing: -0.03em;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.3rem;
        }
        .sa-page-header h1 i { color: var(--primary); }
        .sa-page-header p { color: var(--slate-500); font-size: 0.875rem; }

        .sa-alert {
            padding: 0.9rem 1.1rem;
            border-radius: 14px;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.7rem;
            line-height: 1.5;
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }

        .sa-form-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .sa-form-header {
            padding: 1.15rem 1.4rem;
            background: #007EFF;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .sa-form-header-icon {
            width: 40px; height: 40px;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        .sa-form-header h3 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-form-header p { font-size: 0.75rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }
        .sa-form-body { padding: 1.5rem 1.4rem; }

        /* Avatar preview */
        .avatar-preview-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .avatar-preview-large {
            width: 120px; height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #007EFF 0%, #60A5FA 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 800;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 8px 24px -6px rgba(0, 126, 255, 0.5);
            border: 4px solid #fff;
        }
        .avatar-preview-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .avatar-upload-area { flex: 1; min-width: 200px; }
        .avatar-upload-area h4 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--slate-800);
            margin: 0 0 0.35rem;
        }
        .avatar-upload-area p {
            font-size: 0.82rem;
            color: var(--slate-500);
            margin: 0 0 1rem;
            line-height: 1.5;
        }

        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.25rem; }
        .form-field { display: flex; flex-direction: column; gap: 0.4rem; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--slate-700);
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .form-field label i { color: var(--primary); font-size: 0.75rem; }
        .form-input {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border-radius: 11px;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            color: var(--slate-800);
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-input:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.12);
        }

        .sa-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.15rem;
            border-radius: 11px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .sa-btn-primary {
            background: #007EFF;
            color: #fff;
            box-shadow: 0 4px 14px -2px rgba(0, 126, 255, 0.55);
        }
        .sa-btn-primary:hover { background: #0066CC; transform: translateY(-2px); color: #fff; }
        .sa-btn-ghost {
            background: #fff;
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
        }
        .sa-btn-ghost:hover { border-color: var(--blue-300); background: var(--blue-50); color: var(--primary-dk); }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1.25rem 1.4rem;
            border-top: 1px solid var(--slate-200);
            background: var(--slate-50);
            border-radius: 0 0 18px 18px;
        }

        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .form-grid { grid-template-columns: 1fr; }
            .avatar-preview-section { flex-direction: column; align-items: stretch; }
            .avatar-preview-large { margin: 0 auto; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                    <p>Manage your profile picture, personal info, and password.</p>
                </div>
            </div>

            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= e($_SESSION['flash_error']) ?></span>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Photo Upload -->
            <div class="sa-form-card">
                <div class="sa-form-header">
                    <div class="sa-form-header-icon"><i class="fas fa-camera"></i></div>
                    <div>
                        <h3>Profile Picture</h3>
                        <p>Upload your profile photo (JPG, PNG, GIF, WebP — max 2MB).</p>
                    </div>
                </div>
                <div class="sa-form-body">
                    <div class="avatar-preview-section">
                        <div class="avatar-preview-large">
                            <?php if (!empty($profile_pic) && file_exists(__DIR__ . '/../' . $profile_pic)): ?>
                                <img src="<?= APP_URL ?>/<?= e($profile_pic) ?>?v=<?= time() ?>" alt="Profile">
                            <?php else: ?>
                                <?= strtoupper(substr($full_name, 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div class="avatar-upload-area">
                            <h4>Change Your Photo</h4>
                            <p>Photo will appear in the header and throughout the system. Recommended: 200×200px (square).</p>
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="photo">
                                <input type="file" name="profile_pic" id="profilePicInput"
                                       accept="image/jpeg,image/png,image/gif,image/webp"
                                       style="display:none;" required>
                                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                                    <label for="profilePicInput" class="sa-btn sa-btn-ghost">
                                        <i class="fas fa-upload"></i> <span id="picLabel">Choose Photo</span>
                                    </label>
                                    <button type="submit" class="sa-btn sa-btn-primary" id="picBtn" disabled>
                                        <i class="fas fa-save"></i> Upload Photo
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Personal Info -->
            <div class="sa-form-card">
                <div class="sa-form-header">
                    <div class="sa-form-header-icon"><i class="fas fa-user"></i></div>
                    <div>
                        <h3>Personal Information</h3>
                        <p>Update your name, phone, and email.</p>
                    </div>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="info">
                    <div class="sa-form-body">
                        <div class="form-grid">
                            <div class="form-field">
                                <label><i class="fas fa-user"></i> Full Name</label>
                                <input type="text" name="full_name" class="form-input"
                                       value="<?= e($user['full_name']) ?>" required>
                            </div>
                            <div class="form-field">
                                <label><i class="fas fa-phone"></i> Phone</label>
                                <input type="tel" name="phone" class="form-input"
                                       value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                            <div class="form-field full">
                                <label><i class="fas fa-envelope"></i> Email</label>
                                <input type="email" name="email" class="form-input"
                                       value="<?= e($user['email']) ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Password -->
            <div class="sa-form-card">
                <div class="sa-form-header">
                    <div class="sa-form-header-icon"><i class="fas fa-lock"></i></div>
                    <div>
                        <h3>Change Password</h3>
                        <p>Update your password regularly for security.</p>
                    </div>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="sa-form-body">
                        <div class="form-grid">
                            <div class="form-field full">
                                <label><i class="fas fa-lock"></i> Current Password</label>
                                <input type="password" name="current_password" class="form-input" required>
                            </div>
                            <div class="form-field">
                                <label><i class="fas fa-key"></i> New Password</label>
                                <input type="password" name="new_password" class="form-input" minlength="6" required>
                            </div>
                            <div class="form-field">
                                <label><i class="fas fa-key"></i> Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-input" minlength="6" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </main>

    <script>
        const picInput = document.getElementById('profilePicInput');
        const picBtn   = document.getElementById('picBtn');
        const picLabel = document.getElementById('picLabel');
        if (picInput) {
            picInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    if (this.files[0].size > 2 * 1024 * 1024) {
                        alert('File too large. Max 2MB.');
                        this.value = '';
                        picBtn.disabled = true;
                        picLabel.textContent = 'Choose Photo';
                        return;
                    }
                    picLabel.textContent = this.files[0].name;
                    picBtn.disabled = false;
                }
            });
        }
    </script>
</body>
</html>