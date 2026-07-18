<?php
/**
 * Shared sidebar navigation — role-aware.
 * Include after session_boot() and require_auth() have been called.
 */

$user     = current_user();
$roleId   = (int)($user['role_id'] ?? 0);
$userName = $user['name'] ?? 'User';
$initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', trim($userName)), 0, 2)));

// Base URL for asset/page references
$base = BASE_URL;

// Per-role nav configuration
$navConfig = [
    ROLE_PATIENT => [
        'sections' => [
            '' => [
                ['href' => "$base/patient/dashboard.php",       'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
                ['href' => "$base/patient/profile.php",         'icon' => 'user',             'label' => 'My Profile'],
            ],
            'Health Records' => [
                ['href' => "$base/patient/records.php",         'icon' => 'file-text',        'label' => 'Medical Records'],
                ['href' => "$base/patient/diagnoses.php",       'icon' => 'stethoscope',      'label' => 'Diagnoses'],
                ['href' => "$base/patient/prescriptions.php",   'icon' => 'pill',             'label' => 'Prescriptions'],
                ['href' => "$base/patient/lab-results.php",     'icon' => 'flask-conical',    'label' => 'Lab Results'],
                ['href' => "$base/patient/vaccinations.php",    'icon' => 'syringe',          'label' => 'Vaccinations'],
                ['href' => "$base/patient/allergies.php",       'icon' => 'shield-alert',     'label' => 'Allergies'],
            ],
            'Privacy & Access' => [
                ['href' => "$base/patient/qr-code.php",         'icon' => 'qr-code',          'label' => 'My QR Code'],
                ['href' => "$base/patient/access-control.php",  'icon' => 'lock',             'label' => 'Access Control'],
                ['href' => "$base/patient/audit-history.php",   'icon' => 'history',          'label' => 'Audit History'],
            ],
        ],
    ],
    ROLE_DOCTOR => [
        'sections' => [
            '' => [
                ['href' => "$base/doctor/dashboard.php",        'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ],
            'Patients' => [
                ['href' => "$base/doctor/search-patient.php",   'icon' => 'search',           'label' => 'Search Patient'],
                ['href' => "$base/doctor/request-access.php",   'icon' => 'key',              'label' => 'Access Requests'],
            ],
            'Clinical' => [
                ['href' => "$base/doctor/create-record.php",    'icon' => 'file-plus',        'label' => 'New Record'],
                ['href' => "$base/doctor/create-prescription.php",'icon'=> 'pill',            'label' => 'Prescriptions'],
                ['href' => "$base/doctor/request-lab.php",      'icon' => 'flask-conical',    'label' => 'Lab Orders'],
            ],
        ],
    ],
    ROLE_LAB_STAFF => [
        'sections' => [
            '' => [
                ['href' => "$base/lab/dashboard.php",           'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ],
            'Laboratory' => [
                ['href' => "$base/lab/orders.php",              'icon' => 'clipboard-list',   'label' => 'Test Orders'],
                ['href' => "$base/lab/submit-result.php",       'icon' => 'upload',           'label' => 'Submit Result'],
                ['href' => "$base/lab/history.php",             'icon' => 'history',          'label' => 'Result History'],
            ],
        ],
    ],
    ROLE_PHARMACIST => [
        'sections' => [
            '' => [
                ['href' => "$base/pharmacy/dashboard.php",      'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ],
            'Prescriptions' => [
                ['href' => "$base/pharmacy/search-prescription.php",'icon'=>'search',         'label' => 'Find Prescription'],
                ['href' => "$base/pharmacy/dispense.php",        'icon' => 'package-check',   'label' => 'Dispense Queue'],
            ],
        ],
    ],
    ROLE_HOSPITAL_ADMIN => [
        'sections' => [
            '' => [
                ['href' => "$base/admin/dashboard.php",         'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ],
            'Facility' => [
                ['href' => "$base/admin/users.php",             'icon' => 'users',            'label' => 'Staff Management'],
                ['href' => "$base/admin/departments.php",       'icon' => 'building-2',       'label' => 'Departments'],
                ['href' => "$base/admin/reports.php",           'icon' => 'bar-chart-3',      'label' => 'Reports'],
                ['href' => "$base/admin/audit-logs.php",        'icon' => 'scroll-text',      'label' => 'Audit Logs'],
            ],
        ],
    ],
    ROLE_SYSTEM_ADMIN => [
        'sections' => [
            '' => [
                ['href' => "$base/admin/dashboard.php",         'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ],
            'Management' => [
                ['href' => "$base/admin/users.php",             'icon' => 'users',            'label' => 'Users'],
                ['href' => "$base/admin/facilities.php",        'icon' => 'hospital',         'label' => 'Facilities'],
                ['href' => "$base/admin/departments.php",       'icon' => 'building-2',       'label' => 'Departments'],
            ],
            'System' => [
                ['href' => "$base/admin/audit-logs.php",        'icon' => 'scroll-text',      'label' => 'Audit Logs'],
                ['href' => "$base/admin/reports.php",           'icon' => 'bar-chart-3',      'label' => 'Reports'],
            ],
        ],
    ],
];

$nav     = $navConfig[$roleId] ?? ['sections' => []];
$currentPath = $_SERVER['PHP_SELF'] ?? '';
?>

<!-- Sidebar Overlay (mobile) -->
<div id="sidebar-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:99;" onclick="document.getElementById('app-sidebar').classList.remove('open');this.style.display='none';"></div>

<!-- Sidebar -->
<aside class="sidebar" id="app-sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-logo">
            <i data-lucide="heart-pulse"></i>
        </div>
        <div class="sidebar-brand-text">
            <div class="brand-name">MediPass</div>
            <div class="brand-sub">Ghana &bull; Digital Health</div>
        </div>
    </div>

    <!-- User info -->
    <div class="sidebar-user">
        <div class="sidebar-avatar"><?= e($initials) ?></div>
        <div class="sidebar-user-info">
            <div class="user-name"><?= e($userName) ?></div>
            <div class="user-role"><?= e(ROLE_NAMES[$roleId] ?? 'User') ?></div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav" aria-label="Main navigation">
        <?php foreach ($nav['sections'] as $sectionLabel => $items): ?>
            <?php if ($sectionLabel): ?>
                <div class="nav-section-label"><?= e($sectionLabel) ?></div>
            <?php endif; ?>

            <?php foreach ($items as $item):
                $isActive = strpos($currentPath, basename($item['href'])) !== false;
            ?>
                <a href="<?= e($item['href']) ?>"
                   class="nav-item <?= $isActive ? 'active' : '' ?>"
                   aria-current="<?= $isActive ? 'page' : 'false' ?>">
                    <i data-lucide="<?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="nav-badge"><?= (int)$item['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <!-- Footer actions -->
    <div class="sidebar-footer">
        <a href="<?= e($base) ?>/auth/logout.php"
           class="nav-item"
           data-confirm="Are you sure you want to log out?"
           style="color: #EF4444;">
            <i data-lucide="log-out"></i>
            <span>Log Out</span>
        </a>
        <div style="font-size:0.65rem;color:rgba(148,163,184,0.5);padding:8px 20px 0;">
            MediPass Ghana v<?= APP_VERSION ?>
        </div>
    </div>
</aside>
