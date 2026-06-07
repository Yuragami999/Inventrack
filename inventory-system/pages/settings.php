<?php
// ============================================
// pages/settings.php — Settings & Profile
// ============================================
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle  = 'Settings';
$activePage = 'settings';
$assetPath  = '../';

$success = '';
$error   = '';

// ---- Fetch current user ----
$uid = $_SESSION['user_id'];
$userQ = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($userQ, 'i', $uid);
mysqli_stmt_execute($userQ);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($userQ));

// ---- Handle Profile Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');

    if ($action === 'profile') {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $full_name, $email, $uid);
        mysqli_stmt_execute($stmt);
        $_SESSION['full_name'] = $full_name;
        $success = 'Profile updated successfully!';
        $user['full_name'] = $full_name;
        $user['email'] = $email;
    } elseif ($action === 'password') {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password']) && $current !== $user['password']) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'si', $hash, $uid);
            mysqli_stmt_execute($stmt);
            $success = 'Password changed successfully!';
        }
    }
}

include '../includes/header.php';
?>

<div class="page-title-area">
    <h1>Settings</h1>
    <p>Manage your profile and account preferences.</p>
</div>

<?php if ($success): ?>
<div class="alert alert-success d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger d-flex align-items-center gap-2">
    <i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile Card -->
    <div class="col-md-4">
        <div class="card text-center p-4">

            <div class="user-avatar mx-auto mb-3"
                 style="width:80px;
                 height:80px;
                 font-size:2rem;
                 background:linear-gradient(135deg,#3b82f6,#06b6d4)
                 ">
                <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h5>
            <p class="text-muted mb-2">@<?= htmlspecialchars($user['username']) ?></p>
            <span class="badge bg-primary"><?= ucfirst($user['roles']) ?></span>
            <hr class="my-3">
            <div class="text-start">
                <div class="d-flex gap-2 mb-2">
                    <i class="bi bi-envelope-fill text-muted mt-1"></i>
                    <span style="font-size:0.875rem"><?= htmlspecialchars($user['email'] ?: 'No email set') ?></span>
                </div>
                <div class="d-flex gap-2">
                    <i class="bi bi-calendar-fill text-muted mt-1"></i>
                    <span style="font-size:0.875rem">Joined <?= date('M Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Forms -->
    <div class="col-md-8">

        <!-- Update Profile -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-person-fill me-2 text-primary"></i>Update Profile
            </div>
            <div class="card-body">
                <form method="POST" action="settings.php">
                    <input type="hidden" name="action" value="profile">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name"
                                   value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"
                                   placeholder="Your full name">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email"
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                   placeholder="your@email.com">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                            <div class="form-text">Username cannot be changed.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= ucfirst($user['roles']) ?>" disabled>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
<!-- ==================================================== -->
        <!-- <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-person-fill me-2 text-primary"></i>Add admin
            </div>
            <div class="card-body">
                <form method="POST" action="settings.php">
                    <input type="hidden" name="action" value="profile">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name"
                                   placeholder="Your full name">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email"
                                   placeholder="your@email.com">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" placeholder="Username" >
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= ucfirst($user['roles']) ?>" disabled>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Add admin
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div> -->
<!-- ============================================================ -->

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-shield-lock-fill me-2 text-warning"></i>Change Password
            </div>
            <div class="card-body">
                <form method="POST" action="settings.php" onsubmit="return validatePasswordForm()">
                    <input type="hidden" name="action" value="password">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password" id="current_password"
                                   placeholder="Enter current password" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" id="new_password"
                                   placeholder="Min. 6 characters" required minlength="6">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" id="confirm_password"
                                   placeholder="Repeat new password" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-warning text-dark">
                                <i class="bi bi-lock-fill me-1"></i>Change Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?php
$extraJs = '<script>
function validatePasswordForm() {
    const np = document.getElementById("new_password").value;
    const cp = document.getElementById("confirm_password").value;
    if (np.length < 6) { showToast("New password must be at least 6 characters.", "warning"); return false; }
    if (np !== cp) { showToast("Passwords do not match.", "warning"); return false; }
    return true;
}
</script>';
include '../includes/footer.php';
?>
