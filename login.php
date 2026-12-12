<?php
/**
 * Customer & Sales Management System
 * Authentication / Login Screen
 */

require_once __DIR__ . '/includes/bootstrap.php';

use App\Repositories\UserRepository;

// If already authenticated, redirect to dashboard
if (is_logged_in()) {
    redirect('pages/dashboard.php');
}

$userRepo = new UserRepository();
$errors = [];
$email = '';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Handle POST Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Check rate limiting first
    if ($userRepo->isRateLimited($ipAddress, $email, MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_MINUTES)) {
        $errors['general'] = "Too many failed login attempts. For security reasons, please wait " . LOGIN_LOCKOUT_MINUTES . " minutes before trying again.";
    } else {
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        if (empty($errors)) {
            $user = $userRepo->findByEmail($email);

            if ($user && !empty($user['is_active']) && password_verify($password, $user['password_hash'])) {
                // Record successful attempt
                $userRepo->recordLoginAttempt($ipAddress, $email, true);
                $userRepo->updateLastLogin((int)$user['id']);

                // Authenticate and establish session
                login_user($user);

                $redirectUrl = $_SESSION['intended_url'] ?? 'pages/dashboard.php';
                unset($_SESSION['intended_url']);
                redirect($redirectUrl);
            } else {
                // Record failed attempt
                $userRepo->recordLoginAttempt($ipAddress, $email, false);
                $errors['general'] = 'Invalid email address or password. Please verify your credentials.';
            }
        }
    }
}

$baseUrl = get_base_url();
$isExpired = isset($_GET['expired']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?= APP_NAME ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Core Stylesheet -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/forms.css">

    <style>
        body.login-body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 10% 20%, rgba(79, 70, 229, 0.08) 0%, rgba(248, 250, 252, 1) 90%);
            padding: 24px;
        }
        .login-container {
            width: 100%;
            max-width: 440px;
        }
        .login-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            padding: 40px;
        }
        .login-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
        }
        .login-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, #818cf8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 8px 16px rgba(79, 70, 229, 0.3);
        }
        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }
        .login-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
        }
        .login-subtitle {
            font-size: 0.88rem;
            color: var(--text-muted);
            margin-top: 6px;
        }
        .demo-credentials-box {
            background-color: #f8fafc;
            border: 1px dashed var(--border-color-dark);
            border-radius: var(--radius-md);
            padding: 14px;
            margin-top: 24px;
            font-size: 0.82rem;
            color: var(--text-secondary);
        }
        .demo-credentials-box strong {
            color: var(--primary);
        }
    </style>
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <div class="login-icon-box">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="20" x2="18" y2="10"/>
                        <line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                </div>
            </div>

            <div class="login-header">
                <h1 class="login-title">Sign in to SalesPulse</h1>
                <p class="login-subtitle">Customer &amp; Sales Management Workspace</p>
            </div>

            <?php if ($isExpired): ?>
                <div class="alert alert-warning" role="alert">
                    <span class="alert-text">Your session has expired. Please sign in again.</span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-text"><?= e($errors['general']) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= $baseUrl ?>/login.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input 
                        type="email" 
                        name="email" 
                        id="email" 
                        class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($email) ?>" 
                        placeholder="admin@example.com"
                        required 
                        autofocus
                    >
                    <?php if (!empty($errors['email'])): ?>
                        <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>" 
                        placeholder="••••••••••••"
                        required
                    >
                    <?php if (!empty($errors['password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="padding: 12px; margin-top: 12px; font-size: 0.95rem;">
                    <span>Sign In to Dashboard</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </button>
            </form>

            <div class="demo-credentials-box">
                <div style="font-weight: 700; margin-bottom: 4px;">Demo Credentials:</div>
                <div>Admin: <strong>admin@example.com</strong> / <strong>Admin@123456</strong></div>
                <div>Staff: <strong>staff@example.com</strong> / <strong>Staff@123456</strong></div>
            </div>
        </div>
    </div>
</body>
</html>
