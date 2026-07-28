<?php
/**
 * MediPass Ghana — Registration Page
 */
require_once __DIR__ . '/../includes/functions.php';

session_boot();
if (is_authenticated()) {
    $roleId = (int)$_SESSION['role_id'];
    redirect(ROLE_DASHBOARDS[$roleId] ?? BASE_URL . '/index.php');
}

// Allowed roles for self-registration
// In a real system, Admins might be invited rather than self-registered, 
// but for prototype purposes we allow all roles.
$roles = ROLE_NAMES;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/app.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .auth-form-panel { max-height: none; overflow-y: visible; padding: 40px; }
        .auth-page { overflow: auto; padding: 40px 20px; align-items: flex-start; }
    </style>
</head>
<body>

<div class="auth-page">
    <div class="auth-split" style="max-width:800px; margin:0 auto;">
        
        <div class="auth-form-panel" style="width:100%;">
            <div class="flex justify-between items-center mb-md">
                <div class="auth-promo-logo-text flex items-center gap-sm" style="color:var(--primary-dark);">
                    <i data-lucide="heart-pulse" style="color:var(--primary);width:28px;height:28px;"></i>
                    <span class="name" style="font-size:1.2rem;font-weight:800;">MediPass</span>
                </div>
                <a href="<?= e(BASE_URL) ?>/auth/login.php" class="text-sm font-semibold">Already have an account?</a>
            </div>

            <h1 class="auth-form-title">Create your account</h1>
            <p class="auth-form-subtitle">Join the digital health network of Ghana. Start by selecting your role.</p>

            <?php render_flash(); ?>

            <form id="register-form" action="<?= e(BASE_URL) ?>/auth/process/register.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="role-selector-grid">
                    <?php foreach ($roles as $id => $name): ?>
                        <div class="role-option">
                            <input type="radio" name="role_id" id="role_<?= $id ?>" value="<?= $id ?>" <?= $id === ROLE_PATIENT ? 'checked' : '' ?> required>
                            <label for="role_<?= $id ?>">
                                <i data-lucide="<?= match($id) {
                                    ROLE_PATIENT => 'user',
                                    ROLE_DOCTOR => 'stethoscope',
                                    ROLE_LAB_STAFF => 'flask-conical',
                                    ROLE_PHARMACIST => 'pill',
                                    ROLE_HOSPITAL_ADMIN => 'hospital',
                                    ROLE_SYSTEM_ADMIN => 'shield-alert',
                                    default => 'user'
                                } ?>"></i>
                                <?= e($name) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-row cols-2 mt-lg">
                    <div class="form-group">
                        <label class="form-label" for="first_name">First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="first_name" class="form-control" placeholder="Enter first name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="last_name">Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Enter last name" required>
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                        <div class="input-group">
                            <i data-lucide="mail" class="input-icon"></i>
                            <input type="email" name="email" id="email" class="form-control" placeholder="Enter email address" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number <span class="required">*</span></label>
                        <div class="input-group">
                            <i data-lucide="phone" class="input-icon"></i>
                            <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 0241234567" required>
                        </div>
                    </div>
                </div>

                <!-- Patient Specific Fields -->
                <div data-role-section="1">
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label" for="date_of_birth">Date of Birth <span class="required">*</span></label>
                            <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="gender">Gender <span class="required">*</span></label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Doctor Specific Fields -->
                <div data-role-section="2" style="display:none;">
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label" for="medical_license_no">Medical License No. <span class="required">*</span></label>
                            <input type="text" name="medical_license_no" id="medical_license_no" class="form-control" placeholder="e.g. MDC/GHA/1234">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="specialty">Primary Specialty <span class="required">*</span></label>
                            <input type="text" name="specialty" id="specialty" class="form-control" placeholder="e.g. General Practice, Cardiology">
                        </div>
                    </div>
                </div>

                <!-- Facility Association (For Staff & Admins) -->
                <div data-role-section="2,3,4,5,6" class="facility-section" style="display:none;">
                    <div class="form-group">
                        <label class="form-label" for="facility_id">Select Healthcare Facility <span class="required">*</span></label>
                        <select name="facility_id" id="facility_id" class="form-control">
                            <option value="">-- Choose Facility --</option>
                            <?php
                            try {
                                $facilities = Database::fetchAll('SELECT id, name FROM facilities ORDER BY name ASC');
                                foreach ($facilities as $f) {
                                    echo '<option value="'.e($f['id']).'">'.e($f['name']).'</option>';
                                }
                            } catch (Exception $e) {}
                            ?>
                        </select>
                        <div class="form-hint">Staff members must be linked to a registered facility.</div>
                    </div>
                </div>

                <div class="form-divider" style="margin:24px 0; border-top:1px solid var(--border);"></div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="password">Password <span class="required">*</span></label>
                        <div class="input-group">
                            <i data-lucide="lock" class="input-icon"></i>
                            <input type="password" name="password" id="password" class="form-control" required>
                            <button type="button" class="input-suffix icon-btn" data-password-toggle="password" tabindex="-1">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <div id="password-strength"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password_confirm">Confirm Password <span class="required">*</span></label>
                        <div class="input-group">
                            <i data-lucide="lock" class="input-icon"></i>
                            <input type="password" name="password_confirm" id="password_confirm" class="form-control" required>
                            <button type="button" class="input-suffix icon-btn" data-password-toggle="password_confirm" tabindex="-1">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-top:16px;">
                    <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                        <input type="checkbox" name="terms" required style="margin-top:4px;">
                        <span class="text-sm color-text-secondary">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. I consent to the secure processing of my data in accordance with Ghanaian data protection laws.</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-xl mt-lg">
                    Create Account
                </button>
            </form>

        </div>
    </div>
</div>

<script src="<?= e(BASE_URL) ?>/assets/js/validation.js"></script>
<script>
    lucide.createIcons();
    initRegisterForm();

    // Custom logic to handle facility visibility for multiple roles
    const facilitySection = document.querySelector('.facility-section');
    const roleInputs = document.querySelectorAll('input[name="role_id"]');
    
    function updateFacilityVisibility(roleId) {
        if ([2, 3, 4, 5, 6].includes(parseInt(roleId))) {
            facilitySection.style.display = 'block';
        } else {
            facilitySection.style.display = 'none';
        }
    }
    
    roleInputs.forEach(input => {
        if (input.checked) updateFacilityVisibility(input.value);
        input.addEventListener('change', () => updateFacilityVisibility(input.value));
    });
</script>
</body>
</html>
