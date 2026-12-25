<?php
// ================================================================
// FILE: super-admin/profile.php
// Super Admin Profile — GREEN THEME (#05472A)
// ✅ Green theme sawa na sidebar
// ✅ Profile picture upload
// ✅ Change password
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$user_id      = (int)($current_user['id'] ?? 0);
$page_title   = 'My Profile';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$errors = [];

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/profile.php');
    }

    $action = post('action', '');

    // ---- UPDATE PROFILE ----
    if ($action === 'update_profile') {
        $full_name = trim(post('full_name', ''));
        $email     = trim(post('email', ''));
        $phone     = trim(post('phone', ''));

        if ($full_name === '') $errors[] = 'Full name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';

        if (empty($errors)) {
            $exists = DB::one("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user_id]);
            if ($exists) $errors[] = 'Email already used by another user.';
        }

        $profile_pic = $current_user['profile_pic'] ?? null;
        if (!empty($_FILES['profile_pic']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $errors[] = 'Profile picture must be JPG, PNG, GIF, or WEBP.';
            } elseif ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile picture max 2MB.';
            } else {
                $upload_dir = __DIR__ . '/../uploads/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $filename)) {
                    if ($profile_pic && file_exists(__DIR__ . '/../' . $profile_pic)) {
                        @unlink(__DIR__ . '/../' . $profile_pic);
                    }
                    $profile_pic = 'uploads/profiles/' . $filename;
                } else {
                    $errors[] = 'Failed to upload profile picture.';
                }
            }
        }

        if (empty($errors)) {
            try {
                DB::run("
                    UPDATE users
                    SET full_name = ?, email = ?, phone = ?, profile_pic = ?, updated_at = NOW()
                    WHERE id = ?
                ", [$full_name, $email, $phone ?: null, $profile_pic, $user_id]);

                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $_SESSION['profile_pic'] = $profile_pic;

                $_SESSION['flash_success'] = 'Profile updated successfully.';
                redirect(APP_URL . '/super-admin/profile.php');
            } catch (Exception $e) {
                error_log("Profile update error: " . $e->getMessage());
                $errors[] = 'Failed to update profile.';
            }
        }
    }

    // ---- CHANGE PASSWORD ----
    if ($action === 'change_password') {
        $current_pwd = post('current_password', '');
        $new_pwd     = post('new_password', '');
        $confirm_pwd = post('confirm_password', '');

        if ($current_pwd === '') $errors[] = 'Current password is required.';
        if ($new_pwd === '') $errors[] = 'New password is required.';
        if (strlen($new_pwd) < 8) $errors[] = 'New password must be at least 8 characters.';
        if ($new_pwd !== $confirm_pwd) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            try {
                $user = DB::one("SELECT password_hash FROM users WHERE id = ?", [$user_id]);
                if (!$user || !password_verify($current_pwd, $user['password_hash'])) {
                    $errors[] = 'Current password is incorrect.';
                } else {
                    $new_hash = password_hash($new_pwd, PASSWORD_DEFAULT);
                    DB::run("UPDATE users SET password_hash = ?, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?", [$new_hash, $user_id]);
                    $_SESSION['flash_success'] = 'Password changed successfully.';
                    redirect(APP_URL . '/super-admin/profile.php');
                }
            } catch (Exception $e) {
                error_log("Password change error: " . $e->getMessage());
                $errors[] = 'Failed to change password.';
            }
        }
    }
}

$user = DB::one("
    SELECT u.*, r.role_code, r.role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.id = ?
", [$user_id]);

if (!$user) die('User not found.');

$profile_pic_url = !empty($user['profile_pic']) ? APP_URL . '/' . $user['profile_pic'] : null;
$initial = strtoupper(substr($user['full_name'] ?? 'SA', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — PharmacyPro SaaS</title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            /* ✅ GREEN THEME — sawa na sidebar */
            --green-50:#ECFDF5;
            --green-100:#D1FAE5;
            --green-200:#A7F3D0;
            --green-300:#6EE7B7;
            --green-400:#34D399;
            --green-500:#10B981;
            --green-600:#059669;
            --green-700:#047857;
            --green-800:#065F46;
            --green-900:#064E3B;
            --green-dark:#05472A;

            --slate-50:#F8FAFC; --slate-100:#F1F5F9; --slate-200:#E2E8F0;
            --slate-300:#CBD5E1; --slate-400:#94A3B8; --slate-500:#64748B;
            --slate-600:#475569; --slate-700:#334155; --slate-800:#1E293B; --slate-900:#0F172A;

            --red-50:#FEF2F2; --red-500:#EF4444; --red-600:#DC2626;
            --amber-50:#FFFBEB; --amber-500:#F59E0B; --amber-600:#D97706;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { width:100%; overflow-x:hidden; }
        body {
            font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
            background:var(--slate-50);
            background-image:
                radial-gradient(at 0% 0%, rgba(5, 71, 42, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.05) 0px, transparent 50%);
            background-attachment:fixed;
            color:var(--slate-700); min-height:100vh; -webkit-font-smoothing:antialiased;
        }

        .sa-main {
            margin-left:280px; padding-top:70px; min-height:100vh;
            width:calc(100% - 280px); max-width:calc(100% - 280px);
            transition:margin-left 0.3s cubic-bezier(0.16,1,0.3,1),
                        width 0.3s cubic-bezier(0.16,1,0.3,1);
            position:relative; z-index:1; overflow-x:hidden;
        }
        body.sidebar-collapsed .sa-main {
            margin-left:80px; width:calc(100% - 80px); max-width:calc(100% - 80px);
        }
        @media (max-width:991.98px) {
            .sa-main { margin-left:0; width:100%; max-width:100%; }
        }
        .sa-content { padding:1.75rem; max-width:1600px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.6rem; font-weight:800; color:var(--slate-800);
            letter-spacing:-0.03em; display:flex; align-items:center;
            gap:0.6rem; margin-bottom:0.3rem;
        }
        .sa-page-header h1 i { color:var(--green-dark); }
        .sa-page-header p { color:var(--slate-500); font-size:0.875rem; margin:0; }

        .sa-btn {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.15rem; border-radius:11px; font-size:0.88rem;
            font-weight:600; cursor:pointer; border:none; text-decoration:none;
            transition:all 0.2s ease; font-family:inherit;
        }
        .sa-btn-primary {
            background:var(--green-dark); color:#fff;
            box-shadow:0 4px 14px -2px rgba(5, 71, 42, 0.5);
        }
        .sa-btn-primary:hover {
            background:var(--green-800); color:#fff;
            transform:translateY(-2px);
            box-shadow:0 6px 18px -2px rgba(5, 71, 42, 0.6);
        }
        .sa-btn-ghost { background:#fff; color:var(--slate-700); border:1px solid var(--slate-200); }
        .sa-btn-ghost:hover { border-color:var(--green-300); background:var(--green-50); color:var(--green-700); }

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

        .profile-grid {
            display:grid;
            grid-template-columns:340px 1fr;
            gap:1.5rem;
        }
        @media (max-width:991.98px) {
            .profile-grid { grid-template-columns:1fr; }
        }

        .profile-card {
            background:#fff;
            border-radius:18px;
            border:1px solid var(--slate-200);
            box-shadow:0 1px 2px rgba(15,23,42,0.04);
            overflow:hidden;
            margin-bottom:1.5rem;
        }
        .profile-card-header {
            padding:1.15rem 1.35rem;
            background:linear-gradient(135deg, var(--green-dark) 0%, var(--green-800) 100%);
            color:#fff;
            display:flex; align-items:center; gap:0.75rem;
        }
        .profile-card-header h3 {
            font-size:1rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .profile-card-header i { font-size:1rem; }
        .profile-card-body { padding:1.35rem; }

        /* Profile summary */
        .profile-summary {
            text-align:center;
            padding:2rem 1.5rem;
        }
        .profile-avatar {
            width:110px; height:110px;
            border-radius:50%;
            margin:0 auto 1rem;
            background:linear-gradient(135deg, var(--green-500) 0%, var(--green-700) 100%);
            display:flex; align-items:center; justify-content:center;
            font-size:2.5rem; font-weight:800; color:#fff;
            box-shadow:0 10px 28px -6px rgba(5, 71, 42, 0.5);
            overflow:hidden;
            position:relative;
            border:4px solid #fff;
            outline:2px solid var(--green-200);
        }
        .profile-avatar img {
            width:100%; height:100%; object-fit:cover;
        }
        .profile-name {
            font-size:1.3rem; font-weight:800; color:var(--slate-800);
            margin-bottom:0.25rem;
        }
        .profile-role {
            display:inline-flex; align-items:center; gap:0.35rem;
            font-size:0.78rem; font-weight:700;
            padding:0.35rem 0.75rem;
            border-radius:20px;
            background:var(--green-50); color:var(--green-700);
            border:1px solid var(--green-200);
        }
        .profile-role i { font-size:0.7rem; }

        .profile-meta {
            margin-top:1.25rem;
            padding-top:1.25rem;
            border-top:1px solid var(--slate-100);
            text-align:left;
        }
        .profile-meta-item {
            display:flex; align-items:center; gap:0.6rem;
            padding:0.6rem 0;
            font-size:0.82rem; color:var(--slate-600);
        }
        .profile-meta-item i {
            width:18px; color:var(--green-dark); font-size:0.8rem;
        }

        /* Form */
        .form-grid {
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:1.1rem;
        }
        .form-field { display:flex; flex-direction:column; gap:0.35rem; }
        .form-field.full { grid-column:1 / -1; }
        .form-field label {
            font-size:0.78rem; font-weight:600; color:var(--slate-700);
            display:flex; align-items:center; gap:0.3rem;
        }
        .form-field label i { color:var(--green-dark); font-size:0.7rem; }
        .form-field label .required { color:var(--red-500); }
        .form-input {
            width:100%; height:44px; padding:0 12px;
            border-radius:10px; border:1px solid var(--slate-200);
            background:var(--slate-50); color:var(--slate-800);
            font-size:0.88rem; font-family:inherit; outline:none;
            transition:all 0.2s ease;
        }
        .form-input:focus {
            background:#fff; border-color:var(--green-dark);
            box-shadow:0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        .form-input[readonly] {
            background:var(--slate-100); color:var(--slate-500); cursor:not-allowed;
        }
        .form-help { font-size:0.72rem; color:var(--slate-500); margin-top:2px; }

        .form-actions {
            display:flex; justify-content:flex-end; gap:0.75rem;
            padding-top:1rem; margin-top:1rem;
            border-top:1px solid var(--slate-100);
        }

        /* Avatar upload */
        .avatar-upload-wrap {
            display:flex; align-items:center; gap:1rem;
            margin-bottom:1rem;
        }
        .avatar-upload-preview {
            width:80px; height:80px;
            border-radius:50%;
            background:linear-gradient(135deg, var(--green-500) 0%, var(--green-700) 100%);
            display:flex; align-items:center; justify-content:center;
            font-size:1.8rem; font-weight:800; color:#fff;
            overflow:hidden; flex-shrink:0;
            border:3px solid #fff;
            outline:2px solid var(--green-200);
        }
        .avatar-upload-preview img {
            width:100%; height:100%; object-fit:cover;
        }
        .avatar-upload-info { flex:1; }
        .avatar-upload-info label {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.55rem 1rem;
            background:var(--green-50);
            color:var(--green-700);
            border:1px solid var(--green-200);
            border-radius:9px;
            font-size:0.82rem; font-weight:600;
            cursor:pointer;
            transition:all 0.2s ease;
        }
        .avatar-upload-info label:hover {
            background:var(--green-100);
            border-color:var(--green-300);
        }
        .avatar-upload-info small {
            display:block; font-size:0.72rem; color:var(--slate-500);
            margin-top:0.4rem;
        }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .form-grid { grid-template-columns:1fr; }
            .profile-grid { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/super-admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/super-admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                    <p>Manage your account information and security.</p>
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

            <div class="profile-grid">

                <!-- LEFT: Profile Summary -->
                <div>
                    <div class="profile-card">
                        <div class="profile-summary">
                            <div class="profile-avatar">
                                <?php if ($profile_pic_url): ?>
                                    <img src="<?= e($profile_pic_url) ?>" alt="Profile">
                                <?php else: ?>
                                    <?= e($initial) ?>
                                <?php endif; ?>
                            </div>
                            <div class="profile-name"><?= e($user['full_name']) ?></div>
                            <div class="profile-role">
                                <i class="fas fa-crown"></i>
                                <?= e($user['role_name'] ?? 'Super Admin') ?>
                            </div>

                            <div class="profile-meta">
                                <div class="profile-meta-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?= e($user['email']) ?></span>
                                </div>
                                <?php if (!empty($user['phone'])): ?>
                                    <div class="profile-meta-item">
                                        <i class="fas fa-phone"></i>
                                        <span><?= e($user['phone']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="profile-meta-item">
                                    <i class="fas fa-user-tag"></i>
                                    <span>Username: <?= e($user['username'] ?? '—') ?></span>
                                </div>
                                <div class="profile-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span>Member since: <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                                </div>
                                <?php if (!empty($user['last_login_at'])): ?>
                                    <div class="profile-meta-item">
                                        <i class="fas fa-sign-in-alt"></i>
                                        <span>Last login: <?= date('d M Y, H:i', strtotime($user['last_login_at'])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Forms -->
                <div>

                    <!-- Profile Info -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <i class="fas fa-user-edit"></i>
                            <h3>Profile Information</h3>
                        </div>
                        <div class="profile-card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_profile">

                                <div class="avatar-upload-wrap">
                                    <div class="avatar-upload-preview">
                                        <?php if ($profile_pic_url): ?>
                                            <img src="<?= e($profile_pic_url) ?>" alt="Profile" id="avatarPreview">
                                        <?php else: ?>
                                            <span id="avatarPreview"><?= e($initial) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="avatar-upload-info">
                                        <label for="profile_pic_input">
                                            <i class="fas fa-camera"></i> Change Photo
                                        </label>
                                        <input type="file" name="profile_pic" id="profile_pic_input"
                                               accept="image/*" style="display:none;"
                                               onchange="previewAvatar(this)">
                                        <small>JPG, PNG, GIF, WEBP — max 2MB</small>
                                    </div>
                                </div>

                                <div class="form-grid">
                                    <div class="form-field full">
                                        <label><i class="fas fa-user"></i> Full Name <span class="required">*</span></label>
                                        <input type="text" name="full_name" class="form-input"
                                               value="<?= e($user['full_name']) ?>" required>
                                    </div>
                                    <div class="form-field">
                                        <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                                        <input type="email" name="email" class="form-input"
                                               value="<?= e($user['email']) ?>" required>
                                    </div>
                                    <div class="form-field">
                                        <label><i class="fas fa-phone"></i> Phone</label>
                                        <input type="tel" name="phone" class="form-input"
                                               value="<?= e($user['phone'] ?? '') ?>" placeholder="Optional">
                                    </div>
                                    <div class="form-field full">
                                        <label><i class="fas fa-user-tag"></i> Username</label>
                                        <input type="text" class="form-input"
                                               value="<?= e($user['username'] ?? '—') ?>" readonly>
                                        <span class="form-help">Username cannot be changed.</span>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="sa-btn sa-btn-primary">
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <i class="fas fa-lock"></i>
                            <h3>Change Password</h3>
                        </div>
                        <div class="profile-card-body">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="change_password">

                                <div class="form-grid">
                                    <div class="form-field full">
                                        <label><i class="fas fa-lock"></i> Current Password <span class="required">*</span></label>
                                        <input type="password" name="current_password" class="form-input" required placeholder="Enter current password">
                                    </div>
                                    <div class="form-field">
                                        <label><i class="fas fa-key"></i> New Password <span class="required">*</span></label>
                                        <input type="password" name="new_password" class="form-input" required minlength="8" placeholder="Min 8 characters">
                                    </div>
                                    <div class="form-field">
                                        <label><i class="fas fa-key"></i> Confirm Password <span class="required">*</span></label>
                                        <input type="password" name="confirm_password" class="form-input" required minlength="8" placeholder="Repeat new password">
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="sa-btn sa-btn-primary">
                                        <i class="fas fa-key"></i> Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <script>
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarPreview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.id = 'avatarPreview';
                        img.style.width = '100%';
                        img.style.height = '100%';
                        img.style.objectFit = 'cover';
                        preview.parentNode.replaceChild(img, preview);
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>

</body>
</html>