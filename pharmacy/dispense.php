<?php
/**
 * MediPass Ghana — Dispense Prescription
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PHARMACIST);

$user = current_user();
$id = sanitize_int($_GET['id'] ?? 0);

if (!$id) {
    flash('error', 'Invalid prescription ID.');
    redirect(BASE_URL . '/pharmacy/search-prescription.php');
}

// Fetch prescription details
$prescription = Database::fetchOne(
    'SELECT p.*, pat.first_name, pat.last_name, pat.medipass_id, pt.id as patient_id, m.name as medication_name,
            doc.first_name as doc_first, doc.last_name as doc_last
     FROM prescriptions p
     JOIN patients pt ON p.patient_id = pt.id
     JOIN users pat ON pt.user_id = pat.id
     JOIN users doc ON p.doctor_id = doc.id
     LEFT JOIN medications m ON p.medication_id = m.id
     WHERE p.id = ?',
    [$id]
);

if (!$prescription) {
    flash('error', 'Prescription not found.');
    redirect(BASE_URL . '/pharmacy/search-prescription.php');
}

$pageTitle = 'Dispense Prescription #' . $id;

// Handle dispensing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $prescription['status'] === 'pending') {
    verify_csrf();
    
    Database::beginTransaction();
    try {
        Database::execute(
            'UPDATE prescriptions SET status = "dispensed", dispensed_by = ?, updated_at = NOW() WHERE id = ?',
            [$user['id'], $id]
        );
        
        audit_log('PRESCRIPTION_DISPENSED', $user['id'], $prescription['patient_id'], 'prescription', $id, 'info', ['medication' => $prescription['medication_name'] ?? $prescription['custom_medication']]);
        
        Database::commit();
        flash('success', 'Prescription marked as dispensed successfully.');
        redirect(BASE_URL . '/pharmacy/dispense.php?id=' . $id);
    } catch (Exception $e) {
        Database::rollback();
        flash('error', 'Error processing dispensation: ' . $e->getMessage());
    }
}

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <a href="dashboard.php" class="breadcrumb-item">Pharmacy</a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item">Prescription #<?= $id ?></span>
        </div>
        <h1 class="page-title">Prescription Details</h1>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    
    <!-- Details Card -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i data-lucide="file-text"></i> Clinical Details</h2>
            <?php if ($prescription['status'] === 'pending'): ?>
                <span class="badge badge-warning"><span class="dot"></span>Pending</span>
            <?php else: ?>
                <span class="badge badge-success"><span class="dot"></span>Dispensed</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="form-row cols-2 mb-lg">
                <div>
                    <div class="text-sm text-muted mb-xs">Medication</div>
                    <div class="font-semibold text-lg"><?= e($prescription['medication_name'] ?? $prescription['custom_medication']) ?></div>
                </div>
                <div>
                    <div class="text-sm text-muted mb-xs">Dosage & Frequency</div>
                    <div class="font-semibold text-lg"><?= e($prescription['dosage']) ?> — <?= e($prescription['frequency']) ?></div>
                </div>
            </div>
            
            <div class="form-row cols-2 mb-lg">
                <div>
                    <div class="text-sm text-muted mb-xs">Duration</div>
                    <div class="font-semibold"><?= e($prescription['duration']) ?></div>
                </div>
                <div>
                    <div class="text-sm text-muted mb-xs">Date Prescribed</div>
                    <div class="font-semibold"><?= format_date($prescription['created_at'], 'd M Y, H:i') ?></div>
                </div>
            </div>

            <?php if ($prescription['notes']): ?>
                <div>
                    <div class="text-sm text-muted mb-xs">Doctor's Notes</div>
                    <div class="p-4 bg-surface-2 rounded border border-strong">
                        <?= nl2br(e($prescription['notes'])) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($prescription['status'] === 'pending'): ?>
            <div class="card-footer flex justify-end">
                <form action="" method="POST" data-confirm="Confirm dispensation of this medication?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i data-lucide="check"></i> Mark as Dispensed
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info Sidebar -->
    <div class="flex flex-col gap-lg">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i data-lucide="user"></i> Patient Info</h2>
            </div>
            <div class="card-body">
                <div class="font-bold text-lg mb-xs"><?= e($prescription['first_name'] . ' ' . $prescription['last_name']) ?></div>
                <div class="text-muted text-sm"><?= e($prescription['medipass_id']) ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i data-lucide="stethoscope"></i> Prescribing Doctor</h2>
            </div>
            <div class="card-body">
                <div class="font-bold mb-xs">Dr. <?= e($prescription['doc_first'] . ' ' . $prescription['doc_last']) ?></div>
            </div>
        </div>
    </div>
    
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
