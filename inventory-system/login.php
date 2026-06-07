<?php
require_once 'includes/config.php';

// automatically login if it is already loged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, passwords, full_name, roles FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        // Verify password (supports both bcrypt and plain text for demo)
        $valid = true;

        if ($user) {
            if (password_verify($password, $user['passwords'])) {
                $valid = false;
            } elseif ($password === $user['passwords']) {
                // Plain text fallback for quick setup
                $valid = true;
            }
        }

        if ($valid) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            header('Location: index.php');
            exit();
        } else {
            $error = 'Invalid username or password.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Helper function used in login page
function sanitize($d) { return htmlspecialchars(strip_tags(trim($d))); }
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — InvenTrack</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body>
<div class="login-page">
    <div class="login-card">

        <!-- Logo -->
        <div class="text-center mb-5">
            <div class="d-inline-flex align-items-center justify-content-center mb-3"
                 style="width:60px;height:60px;background:linear-gradient(135deg,#3b82f6,#06b6d4);border-radius:16px;box-shadow:0 8px 24px rgba(59,130,246,0.4)">
                <i class="bi bi-boxes text-white" style="font-size:1.6rem"></i>
            </div>
            <h1 class="login-title">InvenTrack</h1>
            <p class="text-muted mb-0" style="font-size:0.875rem">Sign in to manage your inventory</p>
        </div>

        <!-- Error Alert -->
        <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
            <span><?= $error ?></span>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="login.php" onsubmit="return validateLoginForm(this)">

            <div class="mb-4">
                <label class="form-label" for="username">Username</label>
                <div class="position-relative">
                    <i class="bi bi-person-fill position-absolute top-50 translate-middle-y ms-3" style="color:rgba(168,179,207,0.6)"></i>
                    <input type="text" class="form-control ps-5" id="username" name="username"
                           placeholder="Enter username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autocomplete="username">
                </div>
            </div>

            <div class="mb-5">
                <label class="form-label" for="password">Password</label>
                <div class="position-relative">
                    <i class="bi bi-lock-fill position-absolute top-50 translate-middle-y ms-3" style="color:rgba(168,179,207,0.6)"></i>
                    <input type="password" class="form-control ps-5 pe-5" id="password" name="password"
                           placeholder="Enter password"
                           required autocomplete="current-password">
                    <button type="button" class="btn position-absolute top-50 translate-middle-y end-0 me-2 p-0 border-0"
                            style="background:none;color:rgba(168,179,207,0.6)"
                            onclick="togglePasswordVisibility()">
                        <i class="bi bi-eye-fill" id="pwIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-700" style="font-size:0.95rem;letter-spacing:0.3px">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <!-- Demo credentials hint -->
        <div class="mt-4 p-3 rounded-3 text-center" style="background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.2)">
            <small style="color:rgba(168,179,207,0.8)">
                <i class="bi bi-info-circle me-1"></i>
                Demo: <code style="color:#4da6ff">admin</code> / <code style="color:#4da6ff">admin123</code>
            </small>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePasswordVisibility() {
    const pw = document.getElementById('password');
    const icon = document.getElementById('pwIcon');
    if (pw.type === 'password') {
        pw.type = 'text';
        icon.className = 'bi bi-eye-slash-fill';
    } else {
        pw.type = 'password';
        icon.className = 'bi bi-eye-fill';
    }
}

function validateLoginForm(form) {
    const user = form.username.value.trim();
    const pass = form.password.value;
    if (!user || !pass) {
        alert('Please fill in all fields.');
        return false;
    }
    return true;
}
</script>
</body>
</html>
