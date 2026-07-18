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

$lab_facilities = Database::fetchAll(
    'SELECT id, name FROM facilities WHERE type IN ("laboratory", "hospital", "polyclinic", "clinic") AND is_active = 1 ORDER BY name ASC'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $lab_facility_id = sanitize_int($_POST['lab_facility_id'] ?? 0);
    $priority = $_POST['priority'] ?? 'routine';
    $test_code = sanitize_string($_POST['test_code'] ?? '');
    $test_name = sanitize_string($_POST['test_name'] ?? '');
    $clinical_notes = sanitize_string($_POST['clinical_notes'] ?? '');
    
    if (empty($lab_facility_id) || empty($test_name)) {
        flash('error', 'Lab facility and Test Name are required.');
    } else {
        $order_reference = 'LAB-' . date('Ymd') . '-' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        
        try {
            Database::execute(
                'INSERT INTO laboratory_results 
                (patient_id, ordering_doctor_id, lab_facility_id, order_reference, order_date, priority, order_status, test_code, test_name, clinical_notes)
                VALUES (?, ?, ?, ?, NOW(), ?, "pending", ?, ?, ?)',
                [
                    $patient_id, 
                    $user['id'], 
                    $lab_facility_id, 
                    $order_reference, 
                    $priority, 
                    $test_code, 
                    $test_name, 
                    $clinical_notes
                ]
            );
            
            $lab_id = Database::fetchOne('SELECT LAST_INSERT_ID() as id')['id'];
            audit_log('CREATE_LAB_ORDER', $user['id'], $patient_id, 'laboratory_results', $lab_id, 'info');
            
            flash('success', 'Lab test requested successfully.');
            redirect('patient-view.php?patient_id=' . $patient_id);
            
        } catch (Exception $e) {
            error_log($e->getMessage());
            flash('error', 'Failed to request lab test. Please try again.');
        }
    }
}

$pageTitle = 'Request Lab Test';
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Request Lab Test</h1>
        <p class="page-subtitle">Patient: <?= e($patient['first_name'] . ' ' . $patient['last_name']) ?> (<?= e($patient['medipass_id']) ?>)</p>
    </div>
</div>

<form action="" method="POST">
    <?= csrf_field() ?>
    <div class="card" style="max-width: 800px; margin-bottom: var(--space-xl);">
        <div class="card-body">
            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="lab_facility_id">Target Laboratory/Facility <span class="required">*</span></label>
                    <select name="lab_facility_id" id="lab_facility_id" class="form-control" required>
                        <option value="">Select a facility</option>
                        <?php foreach ($lab_facilities as $fac): ?>
                            <option value="<?= $fac['id'] ?>"><?= e($fac['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="priority">Priority <span class="required">*</span></label>
                    <select name="priority" id="priority" class="form-control" required>
                        <option value="routine">Routine</option>
                        <option value="urgent">Urgent</option>
                        <option value="stat">STAT (Immediate)</option>
                    </select>
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="test_code">Test Code (Optional)</label>
                    <input type="text" name="test_code" id="test_code" class="form-control" placeholder="e.g. FBC">
                </div>
                <div class="form-group">
                    <label class="form-label" for="test_name">Test Name <span class="required">*</span></label>
                    <input type="text" name="test_name" id="test_name" class="form-control" placeholder="e.g. Full Blood Count" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="clinical_notes">Clinical Notes / Indication</label>
                <textarea name="clinical_notes" id="clinical_notes" class="form-control" rows="3" placeholder="Reason for the test..."></textarea>
            </div>
            
            <div class="form-group" style="display: flex; gap: var(--space-sm); margin-top: var(--space-lg);">
                <button type="submit" class="btn btn-primary"><i data-lucide="send"></i> Submit Request</button>
                <a href="patient-view.php?patient_id=<?= $patient_id ?>" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
