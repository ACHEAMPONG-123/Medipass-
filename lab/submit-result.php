<?php
require_once __DIR__ . '/../includes/functions.php';
require_auth();
require_role(ROLE_LAB_STAFF);

$user = current_user();
$testId = sanitize_int($_GET['test_id'] ?? 0);

if (!$testId) {
    flash('error', 'Invalid test ID.');
    redirect('orders.php');
}

// Fetch test details
$sql = "SELECT lr.*, p.first_name, p.last_name, p.medipass_id, p.gender, p.date_of_birth,
        u.first_name as doc_first, u.last_name as doc_last
        FROM laboratory_results lr
        JOIN patients p ON lr.patient_id = p.id
        JOIN users u ON lr.ordering_doctor_id = u.id
        WHERE lr.id = ? AND lr.lab_facility_id = ?";

$test = Database::fetchOne($sql, [$testId, $user['facility_id']]);

if (!$test) {
    flash('error', 'Test not found or unauthorized access.');
    redirect('orders.php');
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $resultValue = sanitize_string($_POST['result_value'] ?? '');
    $resultUnit = sanitize_string($_POST['result_unit'] ?? '');
    $referenceRange = sanitize_string($_POST['reference_range'] ?? '');
    $interpretation = $_POST['interpretation'] ?? null;
    $resultNotes = sanitize_string($_POST['result_notes'] ?? '');
    
    // Status can be updated from pending -> processing -> resulted
    $newStatus = sanitize_string($_POST['order_status'] ?? 'resulted');
    if (!in_array($newStatus, ['pending', 'specimen_collected', 'processing', 'resulted', 'verified', 'cancelled'])) {
        $newStatus = 'resulted';
    }

    try {
        $updateSql = "UPDATE laboratory_results 
                      SET result_value = ?, result_unit = ?, reference_range = ?, 
                          interpretation = ?, result_notes = ?, order_status = ?, 
                          performed_by = ?, result_date = NOW()
                      WHERE id = ?";
                      
        Database::execute($updateSql, [
            $resultValue, $resultUnit, $referenceRange,
            $interpretation, $resultNotes, $newStatus,
            $user['id'], $testId
        ]);
        
        audit_log('LAB_RESULT_SUBMITTED', $user['id'], $test['patient_id'], 'laboratory_results', $testId);
        
        flash('success', 'Laboratory result saved successfully.');
        if ($newStatus === 'resulted' || $newStatus === 'verified') {
            redirect('history.php');
        } else {
            redirect("submit-result.php?test_id={$testId}");
        }
    } catch (Throwable $e) {
        flash('error', 'An error occurred while saving the result.');
        error_log('Lab Result Error: ' . $e->getMessage());
    }
}

$pageTitle = 'Submit Result - ' . e($test['order_reference']);
require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <span class="breadcrumb-item">MediPass</span>
            <span class="breadcrumb-sep">/</span>
            <a href="dashboard.php" class="breadcrumb-item">Laboratory</a>
            <span class="breadcrumb-sep">/</span>
            <a href="orders.php" class="breadcrumb-item">Orders</a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item">Submit Result</span>
        </div>
        <h1 class="page-title">Submit Lab Result</h1>
        <p class="page-subtitle">Test: <?= e($test['test_name']) ?> (Ref: <?= e($test['order_reference']) ?>)</p>
    </div>
</div>

<div class="form-row cols-2">
    <!-- Patient & Order Info -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Order Information</h2>
        </div>
        <div class="card-body">
            <table class="table" style="border: 1px solid var(--border); border-radius: var(--radius-sm); margin-bottom: 0;">
                <tbody>
                    <tr>
                        <td style="width: 40%;"><strong>Patient Name</strong></td>
                        <td><?= e($test['first_name'] . ' ' . $test['last_name']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>MediPass ID</strong></td>
                        <td><?= e($test['medipass_id']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Age / Gender</strong></td>
                        <td><?= calculate_age($test['date_of_birth']) ?> yrs / <?= ucfirst(e($test['gender'])) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Ordering Doctor</strong></td>
                        <td>Dr. <?= e($test['doc_first'] . ' ' . $test['doc_last']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Order Date</strong></td>
                        <td><?= format_date($test['order_date'], 'd M Y H:i') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Priority</strong></td>
                        <td><?= ucfirst(e($test['priority'])) ?></td>
                    </tr>
                    <?php if (!empty($test['clinical_notes'])): ?>
                    <tr>
                        <td><strong>Clinical Notes</strong></td>
                        <td><?= e($test['clinical_notes']) ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Result Entry Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Result Data</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label class="form-label">Order Status <span class="required">*</span></label>
                    <select name="order_status" class="form-control" required>
                        <option value="pending" <?= $test['order_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="specimen_collected" <?= $test['order_status'] === 'specimen_collected' ? 'selected' : '' ?>>Specimen Collected</option>
                        <option value="processing" <?= $test['order_status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="resulted" <?= $test['order_status'] === 'resulted' ? 'selected' : '' ?>>Resulted (Completed)</option>
                        <option value="verified" <?= $test['order_status'] === 'verified' ? 'selected' : '' ?>>Verified</option>
                    </select>
                </div>
                
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Result Value</label>
                        <input type="text" name="result_value" class="form-control" value="<?= e($test['result_value']) ?>" placeholder="e.g. 14.5">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Result Unit</label>
                        <input type="text" name="result_unit" class="form-control" value="<?= e($test['result_unit']) ?>" placeholder="e.g. g/dL">
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Reference Range</label>
                        <input type="text" name="reference_range" class="form-control" value="<?= e($test['reference_range']) ?>" placeholder="e.g. 12.0 - 16.0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Interpretation</label>
                        <select name="interpretation" class="form-control">
                            <option value="">None</option>
                            <option value="normal" <?= $test['interpretation'] === 'normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="low" <?= $test['interpretation'] === 'low' ? 'selected' : '' ?>>Low</option>
                            <option value="high" <?= $test['interpretation'] === 'high' ? 'selected' : '' ?>>High</option>
                            <option value="critical_low" <?= $test['interpretation'] === 'critical_low' ? 'selected' : '' ?>>Critical Low</option>
                            <option value="critical_high" <?= $test['interpretation'] === 'critical_high' ? 'selected' : '' ?>>Critical High</option>
                            <option value="abnormal" <?= $test['interpretation'] === 'abnormal' ? 'selected' : '' ?>>Abnormal</option>
                            <option value="inconclusive" <?= $test['interpretation'] === 'inconclusive' ? 'selected' : '' ?>>Inconclusive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Result Notes / Remarks</label>
                    <textarea name="result_notes" class="form-control" rows="3" placeholder="Add any comments on the result..."><?= e($test['result_notes']) ?></textarea>
                </div>
                
                <div style="margin-top: var(--space-lg); text-align: right;">
                    <a href="orders.php" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Result</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
