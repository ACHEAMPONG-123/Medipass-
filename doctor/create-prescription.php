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
    
    $diagnosis_summary = sanitize_string($_POST['diagnosis_summary'] ?? '');
    $special_instructions = sanitize_string($_POST['special_instructions'] ?? '');
    
    $drug_name = sanitize_string($_POST['drug_name'] ?? '');
    $strength = sanitize_string($_POST['strength'] ?? '');
    $dose = sanitize_string($_POST['dose'] ?? '');
    $frequency = sanitize_string($_POST['frequency'] ?? '');
    $duration_days = sanitize_int($_POST['duration_days'] ?? 0);
    $quantity = sanitize_int($_POST['quantity_prescribed'] ?? 0);
    
    if (empty($drug_name) || empty($dose) || $duration_days <= 0 || $quantity <= 0) {
        flash('error', 'Please fill in all required drug details correctly.');
    } else {
        $rx_reference = 'RX-' . date('Ymd') . '-' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        $valid_until = date('Y-m-d', strtotime('+30 days'));
        
        try {
            Database::execute('BEGIN');
            
            // Insert header
            Database::execute(
                'INSERT INTO prescriptions 
                (patient_id, prescriber_id, facility_id, rx_reference, prescribed_date, valid_until, status, diagnosis_summary, special_instructions)
                VALUES (?, ?, ?, ?, CURDATE(), ?, "active", ?, ?)',
                [
                    $patient_id, 
                    $user['id'], 
                    $user['facility_id'], 
                    $rx_reference, 
                    $valid_until, 
                    $diagnosis_summary, 
                    $special_instructions
                ]
            );
            
            $prescription_id = Database::fetchOne('SELECT LAST_INSERT_ID() as id')['id'];
            
            // Insert item
            Database::execute(
                'INSERT INTO prescription_items 
                (prescription_id, drug_name, strength, dose, frequency, duration_days, quantity_prescribed) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$prescription_id, $drug_name, $strength, $dose, $frequency, $duration_days, $quantity]
            );
            
            audit_log('CREATE_PRESCRIPTION', $user['id'], $patient_id, 'prescriptions', $prescription_id, 'info');
            Database::execute('COMMIT');
            
            flash('success', 'Prescription created successfully.');
            redirect('patient-view.php?patient_id=' . $patient_id);
            
        } catch (Exception $e) {
            Database::execute('ROLLBACK');
            error_log($e->getMessage());
            flash('error', 'Failed to create prescription. Please try again.');
        }
    }
}

$pageTitle = 'New Prescription';
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">New Prescription</h1>
        <p class="page-subtitle">Patient: <?= e($patient['first_name'] . ' ' . $patient['last_name']) ?> (<?= e($patient['medipass_id']) ?>)</p>
    </div>
</div>

<form action="" method="POST">
    <?= csrf_field() ?>
    <div class="card" style="margin-bottom: var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">General Info</h2>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label" for="diagnosis_summary">Diagnosis Summary</label>
                <input type="text" name="diagnosis_summary" id="diagnosis_summary" class="form-control" placeholder="e.g. Hypertension">
            </div>

            <div class="form-group">
                <label class="form-label" for="special_instructions">Special Instructions to Pharmacist</label>
                <textarea name="special_instructions" id="special_instructions" class="form-control" rows="2"></textarea>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">Medication Item</h2>
        </div>
        <div class="card-body">
            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="drug_name">Drug Name <span class="required">*</span></label>
                    <input type="text" name="drug_name" id="drug_name" class="form-control" placeholder="e.g. Amoxicillin" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="strength">Strength</label>
                    <input type="text" name="strength" id="strength" class="form-control" placeholder="e.g. 500mg">
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="dose">Dose <span class="required">*</span></label>
                    <input type="text" name="dose" id="dose" class="form-control" placeholder="e.g. 1 capsule" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="frequency">Frequency <span class="required">*</span></label>
                    <input type="text" name="frequency" id="frequency" class="form-control" placeholder="e.g. Three times daily" required>
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label class="form-label" for="duration_days">Duration (Days) <span class="required">*</span></label>
                    <input type="number" name="duration_days" id="duration_days" class="form-control" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="quantity_prescribed">Total Quantity <span class="required">*</span></label>
                    <input type="number" name="quantity_prescribed" id="quantity_prescribed" class="form-control" min="1" required>
                </div>
            </div>
            
            <div class="form-group" style="display: flex; gap: var(--space-sm); margin-top: var(--space-lg);">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Issue Prescription</button>
                <a href="patient-view.php?patient_id=<?= $patient_id ?>" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
