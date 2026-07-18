<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_DOCTOR);

$user = current_user();
$patient_id = isset($_GET['patient_id']) ? sanitize_int($_GET['patient_id']) : 0;

if (!$patient_id) {
    flash('error', 'No patient selected.');
    redirect('search-patient.php');
}

$patient = Database::fetchOne(
    'SELECT p.id, u.first_name, u.last_name, u.medipass_id 
     FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?',
    [$patient_id]
);

if (!$patient) {
    flash('error', 'Patient not found.');
    redirect('search-patient.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $purpose = sanitize_string($_POST['purpose'] ?? '');
    $request_type = $_POST['request_type'] ?? 'full_record';
    
    if (empty($purpose)) {
        flash('error', 'Purpose for access is required.');
    } else {
        Database::execute(
            'INSERT INTO access_requests (patient_id, requested_by, facility_id, request_type, purpose, status) 
             VALUES (?, ?, ?, ?, ?, "pending")',
            [$patient_id, $user['id'], $user['facility_id'], $request_type, $purpose]
        );
        audit_log('ACCESS_REQUEST', $user['id'], $patient_id, 'access_requests', null, 'info', ['type' => $request_type]);
        
        // Notify patient
        notify($patient['id'], 'access_request', 'New Access Request', 'Dr. ' . $user['last_name'] . ' requested access to your records.');
        
        flash('success', 'Access request submitted successfully. Waiting for patient approval.');
        redirect('search-patient.php');
    }
}

$pageTitle = 'Request Access';
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Request Record Access</h1>
        <p class="page-subtitle">Patient: <?= e($patient['first_name'] . ' ' . $patient['last_name']) ?> (<?= e($patient['medipass_id']) ?>)</p>
    </div>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <form action="" method="POST">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label class="form-label" for="request_type">Access Level <span class="required">*</span></label>
                <select name="request_type" id="request_type" class="form-control" required>
                    <option value="full_record">Full Medical Record</option>
                    <option value="medical_records">Consultation Notes Only</option>
                    <option value="lab_results">Laboratory Results</option>
                    <option value="prescriptions">Prescriptions</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="purpose">Purpose of Request <span class="required">*</span></label>
                <textarea name="purpose" id="purpose" class="form-control" rows="4" placeholder="Briefly state why you need access to this patient's records..." required></textarea>
                <p class="form-hint">This will be shown to the patient for approval.</p>
            </div>

            <div class="form-group" style="margin-top: var(--space-lg); display: flex; gap: var(--space-sm);">
                <button type="submit" class="btn btn-primary">Submit Request</button>
                <a href="search-patient.php" class="btn btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
