<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_DOCTOR);

$user = current_user();
$patient_id = isset($_GET['patient_id']) ? sanitize_int($_GET['patient_id']) : 0;

if (!$patient_id) {
    flash('error', 'No patient selected.');
    redirect('search-patient.php');
}

// Fetch patient info
$patient = Database::fetchOne(
    'SELECT p.*, u.first_name, u.last_name, u.medipass_id, u.email, u.phone
     FROM patients p
     JOIN users u ON p.user_id = u.id
     WHERE p.id = ?',
    [$patient_id]
);

if (!$patient) {
    flash('error', 'Patient not found.');
    redirect('search-patient.php');
}

// Check access
$has_access = false;
// Rule 1: Doctor's facility is the patient's primary facility
if ($patient['primary_facility_id'] == $user['facility_id'] && $user['facility_id'] !== null) {
    $has_access = true;
} else {
    // Rule 2: Active approved access request
    $access = Database::fetchOne(
        'SELECT id FROM access_requests 
         WHERE patient_id = ? AND requested_by = ? AND status = "approved" 
         AND (expires_at IS NULL OR expires_at > NOW())',
        [$patient_id, $user['id']]
    );
    if ($access) {
        $has_access = true;
    }
}

if (!$has_access) {
    flash('warning', 'You do not have active access to this patient\'s records. Please request access.');
    redirect('request-access.php?patient_id=' . $patient_id);
}

// Log access
log_access($user['id'], $patient_id, 'patient_profile', $patient_id, 'view');
audit_log('PATIENT_VIEW', $user['id'], $patient_id, 'patient', $patient_id, 'info');

// Fetch Medical Records
$records = Database::fetchAll(
    'SELECT m.*, u.first_name as doc_first, u.last_name as doc_last, f.name as facility_name
     FROM medical_records m
     JOIN users u ON m.doctor_id = u.id
     JOIN facilities f ON m.facility_id = f.id
     WHERE m.patient_id = ? AND m.record_status IN ("finalized", "amended")
     ORDER BY m.visit_date DESC',
    [$patient_id]
);

$pageTitle = 'Patient View - ' . $patient['medipass_id'];
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <a href="dashboard.php" class="breadcrumb-item">Dashboard</a>
            <span class="breadcrumb-sep">/</span>
            <a href="search-patient.php" class="breadcrumb-item">Patients</a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item"><?= e($patient['medipass_id']) ?></span>
        </div>
        <h1 class="page-title"><?= e($patient['first_name'] . ' ' . $patient['last_name']) ?></h1>
        <p class="page-subtitle">
            <?= calculate_age($patient['date_of_birth']) ?> yrs • 
            <span style="text-transform: capitalize;"><?= e($patient['gender']) ?></span> • 
            Blood: <?= e($patient['blood_type']) ?>
        </p>
    </div>
    <div class="page-header-right" style="display: flex; gap: var(--space-sm);">
        <a href="create-record.php?patient_id=<?= $patient_id ?>" class="btn btn-primary">
            <i data-lucide="plus"></i> New Record
        </a>
        <a href="create-prescription.php?patient_id=<?= $patient_id ?>" class="btn btn-secondary">
            <i data-lucide="pill"></i> Prescribe
        </a>
        <a href="request-lab.php?patient_id=<?= $patient_id ?>" class="btn btn-secondary">
            <i data-lucide="flask-conical"></i> Request Lab
        </a>
    </div>
</div>

<div class="card" style="margin-bottom: var(--space-lg);">
    <div class="card-header">
        <h2 class="card-title"><i data-lucide="activity"></i> Clinical History</h2>
    </div>
    <div class="card-body">
        <?php if (empty($records)): ?>
            <p style="color: var(--text-muted)">No finalized medical records found for this patient.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visit Ref</th>
                            <th>Facility</th>
                            <th>Doctor</th>
                            <th>Chief Complaint</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $rec): ?>
                        <tr>
                            <td><?= e(format_date($rec['visit_date'])) ?></td>
                            <td><?= e($rec['visit_reference']) ?></td>
                            <td><?= e($rec['facility_name']) ?></td>
                            <td>Dr. <?= e($rec['doc_last']) ?></td>
                            <td><?= e(substr($rec['chief_complaint'], 0, 50)) ?><?= strlen($rec['chief_complaint']) > 50 ? '...' : '' ?></td>
                            <td>
                                <span class="badge badge-success"><?= e(ucfirst($rec['record_status'])) ?></span>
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
