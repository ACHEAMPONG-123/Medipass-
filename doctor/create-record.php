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
    
    $visit_type = $_POST['visit_type'] ?? 'outpatient';
    $chief_complaint = sanitize_string($_POST['chief_complaint'] ?? '');
    $history_of_illness = sanitize_string($_POST['history_of_illness'] ?? '');
    $clinical_notes = sanitize_string($_POST['clinical_notes'] ?? '');
    $treatment_plan = sanitize_string($_POST['treatment_plan'] ?? '');
    $icd10_code = sanitize_string($_POST['icd10_code'] ?? '');
    $icd10_description = sanitize_string($_POST['icd10_description'] ?? '');
    
    if (empty($chief_complaint) || empty($icd10_code)) {
        flash('error', 'Chief complaint and Primary Diagnosis are required.');
    } else {
        $visit_reference = 'VIS-' . date('Ymd') . '-' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        
        try {
            Database::execute('BEGIN');
            
            Database::execute(
                'INSERT INTO medical_records 
                (patient_id, doctor_id, facility_id, visit_reference, visit_date, visit_type, chief_complaint, history_of_illness, clinical_notes, treatment_plan, record_status)
                VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, "finalized")',
                [
                    $patient_id, 
                    $user['id'], 
                    $user['facility_id'], 
                    $visit_reference, 
                    $visit_type, 
                    $chief_complaint, 
                    $history_of_illness, 
                    $clinical_notes, 
                    $treatment_plan
                ]
            );
            
            $record_id = Database::fetchOne('SELECT LAST_INSERT_ID() as id')['id'];
            
            Database::execute(
                'INSERT INTO diagnoses (record_id, patient_id, icd10_code, icd10_description, diagnosis_type) 
                 VALUES (?, ?, ?, ?, "primary")',
                [$record_id, $patient_id, $icd10_code, $icd10_description]
            );
            
            audit_log('CREATE_RECORD', $user['id'], $patient_id, 'medical_records', $record_id, 'info');
            Database::execute('COMMIT');
            
            flash('success', 'Medical record finalized successfully.');
            redirect('patient-view.php?patient_id=' . $patient_id);
            
        } catch (Exception $e) {
            Database::execute('ROLLBACK');
            error_log($e->getMessage());
            flash('error', 'Failed to create record. Please try again.');
        }
    }
}

$pageTitle = 'New Consultation';
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">New Consultation</h1>
        <p class="page-subtitle">Patient: <?= e($patient['first_name'] . ' ' . $patient['last_name']) ?> (<?= e($patient['medipass_id']) ?>)</p>
    </div>
</div>

<form action="" method="POST">
    <?= csrf_field() ?>
    <div class="card" style="margin-bottom: var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">Clinical Details</h2>
        </div>
        <div class="card-body">
            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="visit_type">Visit Type <span class="required">*</span></label>
                    <select name="visit_type" id="visit_type" class="form-control" required>
                        <option value="outpatient">Outpatient</option>
                        <option value="inpatient">Inpatient</option>
                        <option value="emergency">Emergency</option>
                        <option value="telemedicine">Telemedicine</option>
                        <option value="follow_up">Follow Up</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="chief_complaint">Chief Complaint <span class="required">*</span></label>
                <textarea name="chief_complaint" id="chief_complaint" class="form-control" rows="2" required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="history_of_illness">History of Present Illness</label>
                <textarea name="history_of_illness" id="history_of_illness" class="form-control" rows="4"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="clinical_notes">Clinical Notes (Examination)</label>
                <textarea name="clinical_notes" id="clinical_notes" class="form-control" rows="4"></textarea>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">Diagnosis & Plan</h2>
        </div>
        <div class="card-body">
            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="icd10_code">ICD-10 Code <span class="required">*</span></label>
                    <input type="text" name="icd10_code" id="icd10_code" class="form-control" placeholder="e.g. J01.9" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="icd10_description">Diagnosis Description <span class="required">*</span></label>
                    <input type="text" name="icd10_description" id="icd10_description" class="form-control" placeholder="e.g. Acute Sinusitis" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="treatment_plan">Treatment Plan</label>
                <textarea name="treatment_plan" id="treatment_plan" class="form-control" rows="3"></textarea>
            </div>
            
            <div class="form-group" style="display: flex; gap: var(--space-sm); margin-top: var(--space-lg);">
                <button type="submit" class="btn btn-success"><i data-lucide="check"></i> Finalize Record</button>
                <a href="patient-view.php?patient_id=<?= $patient_id ?>" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
