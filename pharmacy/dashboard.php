<?php
/**
 * MediPass Ghana — Pharmacy Dashboard
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PHARMACIST);

$user = current_user();
$pageTitle = 'Pharmacy Dashboard';

$stats = [
    'pending'   => Database::fetchOne('SELECT COUNT(*) as c FROM prescriptions WHERE status = "pending"')['c'] ?? 0,
    'dispensed' => Database::fetchOne('SELECT COUNT(*) as c FROM prescriptions WHERE status = "dispensed" AND dispensed_by = ?', [$user['id']])['c'] ?? 0,
];

// Recent dispensed
$recentDispensed = Database::fetchAll(
    'SELECT p.*, pat.first_name, pat.last_name, pat.medipass_id, m.name as medication_name 
     FROM prescriptions p
     JOIN patients pt ON p.patient_id = pt.id
     JOIN users pat ON pt.user_id = pat.id
     LEFT JOIN medications m ON p.medication_id = m.id
     WHERE p.status = "dispensed" AND p.dispensed_by = ?
     ORDER BY p.updated_at DESC LIMIT 5',
    [$user['id']]
);

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Pharmacy Dashboard</h1>
        <p class="page-subtitle">Welcome, <?= e($user['name']) ?>.</p>
    </div>
    <div class="page-header-right">
        <a href="<?= e(BASE_URL) ?>/pharmacy/search-prescription.php" class="btn btn-primary">
            <i data-lucide="search"></i> Find Prescription
        </a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card gold">
        <div class="stat-icon"><i data-lucide="clock"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= (int)$stats['pending'] ?></div>
            <div class="stat-label">Pending System-wide</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i data-lucide="check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= (int)$stats['dispensed'] ?></div>
            <div class="stat-label">Dispensed by You</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i data-lucide="history"></i> Recently Dispensed by You</h2>
    </div>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Medication</th>
                    <th>Dosage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentDispensed)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">You haven't dispensed any prescriptions yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentDispensed as $req): ?>
                        <tr>
                            <td><?= format_date($req['updated_at']) ?></td>
                            <td>
                                <strong><?= e($req['first_name'] . ' ' . $req['last_name']) ?></strong><br>
                                <span class="text-sm text-muted"><?= e($req['medipass_id']) ?></span>
                            </td>
                            <td><strong><?= e($req['medication_name'] ?? $req['custom_medication']) ?></strong></td>
                            <td><?= e($req['dosage']) ?></td>
                            <td><span class="badge badge-success"><span class="dot"></span>Dispensed</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
