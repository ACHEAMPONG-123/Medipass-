<?php
/**
 * MediPass Ghana — Search Prescription
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PHARMACIST);

$pageTitle = 'Find Prescription';
$results = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['q'])) {
    $q = '%' . trim($_GET['q']) . '%';
    
    // Search by prescription ID, patient medipass ID, or patient name
    $results = Database::fetchAll(
        'SELECT p.*, pat.first_name, pat.last_name, pat.medipass_id, m.name as medication_name,
                doc.first_name as doc_first, doc.last_name as doc_last
         FROM prescriptions p
         JOIN patients pt ON p.patient_id = pt.id
         JOIN users pat ON pt.user_id = pat.id
         JOIN users doc ON p.doctor_id = doc.id
         LEFT JOIN medications m ON p.medication_id = m.id
         WHERE p.id LIKE ? OR pat.medipass_id LIKE ? OR pat.first_name LIKE ? OR pat.last_name LIKE ?
         ORDER BY p.created_at DESC LIMIT 50',
        [$q, $q, $q, $q]
    );
}

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Find Prescription</h1>
        <p class="page-subtitle">Search by Patient ID, Name, or Prescription ID.</p>
    </div>
</div>

<div class="card mb-xl">
    <div class="card-body">
        <form action="" method="GET" class="flex gap-md">
            <div class="input-group" style="flex:1;">
                <i data-lucide="search" class="input-icon"></i>
                <input type="text" name="q" class="form-control" placeholder="Enter Patient ID, Name, or Prescription ID" value="<?= e($_GET['q'] ?? '') ?>" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if (!empty($_GET['q'])): ?>
                <a href="search-prescription.php" class="btn btn-ghost">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($results !== null): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Search Results</h2>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID / Date</th>
                        <th>Patient</th>
                        <th>Medication</th>
                        <th>Prescribed By</th>
                        <th>Status</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No prescriptions found for "<?= e($_GET['q']) ?>".</td></tr>
                    <?php else: ?>
                        <?php foreach ($results as $req): ?>
                            <tr>
                                <td>
                                    <strong>#<?= $req['id'] ?></strong><br>
                                    <span class="text-sm text-muted"><?= format_date($req['created_at']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($req['first_name'] . ' ' . $req['last_name']) ?></strong><br>
                                    <span class="text-sm text-muted"><?= e($req['medipass_id']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($req['medication_name'] ?? $req['custom_medication']) ?></strong><br>
                                    <span class="text-sm text-muted"><?= e($req['dosage']) ?></span>
                                </td>
                                <td>Dr. <?= e($req['doc_first'] . ' ' . $req['doc_last']) ?></td>
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge badge-warning"><span class="dot"></span>Pending</span>
                                    <?php else: ?>
                                        <span class="badge badge-success"><span class="dot"></span>Dispensed</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right;">
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <a href="dispense.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-primary">Dispense</a>
                                    <?php else: ?>
                                        <a href="dispense.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-ghost">View</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
