<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_DOCTOR);

$user = current_user();
$pageTitle = 'Doctor Dashboard';

// Overview Stats
$stats = [];
$stats['total_patients'] = Database::fetchOne(
    'SELECT COUNT(DISTINCT patient_id) as cnt FROM medical_records WHERE doctor_id = ?',
    [$user['id']]
)['cnt'] ?? 0;

$stats['pending_labs'] = Database::fetchOne(
    'SELECT COUNT(*) as cnt FROM laboratory_results WHERE ordering_doctor_id = ? AND order_status = "pending"',
    [$user['id']]
)['cnt'] ?? 0;

$stats['total_records'] = Database::fetchOne(
    'SELECT COUNT(*) as cnt FROM medical_records WHERE doctor_id = ?',
    [$user['id']]
)['cnt'] ?? 0;

// Recent patients (last 5 records)
$recent_records = Database::fetchAll(
    'SELECT m.visit_date, m.visit_reference, p.id as patient_id, u.first_name, u.last_name, u.medipass_id
     FROM medical_records m
     JOIN patients p ON m.patient_id = p.id
     JOIN users u ON p.user_id = u.id
     WHERE m.doctor_id = ?
     ORDER BY m.visit_date DESC LIMIT 5',
    [$user['id']]
);

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Welcome, Dr. <?= e($user['last_name']) ?></h1>
        <p class="page-subtitle">Here is your clinical overview for today.</p>
    </div>
    <div class="page-header-right">
        <a href="search-patient.php" class="btn btn-primary">
            <i data-lucide="search"></i> Find Patient
        </a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon">
            <i data-lucide="users"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= e($stats['total_patients']) ?></div>
            <div class="stat-label">Unique Patients Seen</div>
        </div>
    </div>
    <div class="stat-card gold">
        <div class="stat-icon">
            <i data-lucide="flask-conical"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= e($stats['pending_labs']) ?></div>
            <div class="stat-label">Pending Lab Results</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">
            <i data-lucide="file-text"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= e($stats['total_records']) ?></div>
            <div class="stat-label">Total Consultations</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i data-lucide="clock"></i> Recent Consultations</h2>
    </div>
    <div class="card-body">
        <?php if (empty($recent_records)): ?>
            <p style="color: var(--text-muted)">No recent consultations found.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visit Ref</th>
                            <th>MediPass ID</th>
                            <th>Patient Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_records as $rec): ?>
                        <tr>
                            <td><?= e(format_date($rec['visit_date'])) ?></td>
                            <td><?= e($rec['visit_reference']) ?></td>
                            <td><?= e($rec['medipass_id']) ?></td>
                            <td><strong><?= e($rec['first_name'] . ' ' . $rec['last_name']) ?></strong></td>
                            <td>
                                <a href="patient-view.php?patient_id=<?= e($rec['patient_id']) ?>" class="btn btn-sm btn-ghost">
                                    View Patient
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
