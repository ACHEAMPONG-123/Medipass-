<?php
/**
 * MediPass Ghana — Login Page
 */
require_once __DIR__ . '/../includes/functions.php';

session_boot();
if (is_authenticated()) {
    $roleId = (int)$_SESSION['role_id'];
    redirect(ROLE_DASHBOARDS[$roleId] ?? BASE_URL . '/index.php');
}

$errorMsg = '';
if (isset($_GET['error'])) {
    $errorMsg = match($_GET['error']) {
        'session_expired' => 'Your session has expired. Please log in again.',
        'unauthorized'    => 'You are not authorized to view that page.',
        'locked'          => 'Account locked due to too many failed attempts.',
        'invalid'         => 'Invalid email or password.',
        default           => 'An error occurred. Please log in.',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/app.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="auth-page">
    <div class="auth-split">
        
        <!-- Branding Panel -->
        <div class="auth-promo">
            <div>
                <div class="auth-promo-logo">
                    <div class="auth-promo-logo-icon">
                        <i data-lucide="heart-pulse"></i>
                    </div>
                    <div class="auth-promo-logo-text">
                        <div class="name">MediPass</div>
                        <div class="tagline">Ghana</div>
                    </div>
                </div>
                <div class="auth-promo-features mt-lg">
                    <h2>Your Secure Digital Health Passport</h2>
                    <p>Access your medical records, test results, and prescriptions anywhere, anytime. Securely share your health history with verified medical professionals.</p>
                    
                    <div class="mt-lg">
                        <div class="promo-feature">
                            <div class="promo-feature-icon"><i data-lucide="shield-check"></i></div>
                            <span>End-to-end encrypted clinical data</span>
                        </div>
                        <div class="promo-feature">
                            <div class="promo-feature-icon"><i data-lucide="qr-code"></i></div>
                            <span>QR Code based instant secure access</span>
                        </div>
                        <div class="promo-feature">
                            <div class="promo-feature-icon"><i data-lucide="clock"></i></div>
                            <span>24/7 Immutable audit trails</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="auth-promo-footer">
                &copy; <?= date('Y') ?> Ministry of Health, Ghana. All rights reserved.
            </div>
        </div>

        <!-- Form Panel -->
        <div class="auth-form-panel">
            <h1 class="auth-form-title">Welcome Back</h1>
            <p class="auth-form-subtitle">Please enter your credentials to securely access your account.</p>

            <?php if ($errorMsg): ?>
                <div class="alert alert-error" role="alert">
                    <i data-lucide="alert-circle"></i>
                    <span><?= e($errorMsg) ?></span>
                </div>
            <?php endif; ?>
            
            <?php render_flash(); ?>

            <form id="login-form" action="<?= e(BASE_URL) ?>/auth/process/login.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                    <div class="input-group">
                        <i data-lucide="mail" class="input-icon"></i>
                        <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <div class="flex justify-between items-center mb-sm" style="margin-bottom:6px;">
                        <label class="form-label" for="password" style="margin:0;">Password <span class="required">*</span></label>
                        <a href="#" class="text-sm" style="font-weight:600;">Forgot password?</a>
                    </div>
                    <div class="input-group">
                        <i data-lucide="lock" class="input-icon"></i>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                        <button type="button" class="input-suffix icon-btn" data-password-toggle="password" aria-label="Toggle password visibility">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-xl mt-lg">
                    Sign In
                    <i data-lucide="arrow-right"></i>
                </button>
            </form>

            <div class="auth-divider">or continue with</div>

            <a href="<?= e(BASE_URL) ?>/auth/register.php" class="btn btn-ghost btn-block">
                Create a new account
            </a>

            <div class="auth-footer-link" style="margin-top:40px;">
                By logging in, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
            </div>
        </div>

    </div>
</div>

<script src="<?= e(BASE_URL) ?>/assets/js/validation.js"></script>
<script>
    lucide.createIcons();
    initLoginForm();
</script>
</body>
</html>
