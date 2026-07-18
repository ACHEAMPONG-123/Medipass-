<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$prescriptions = [];
if ($patient_id) {
    $prescriptions = Database::fetchAll("SELECT * FROM prescriptions WHERE patient_id = ? ORDER BY start_date DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Prescriptions</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($prescriptions)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No prescriptions found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Medication</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prescriptions as $rx): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= htmlspecialchars($rx['medication'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($rx['dosage'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($rx['frequency'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($rx['start_date'] ?? '') ?></td>
                                    <td>
                                        <?php if (!empty($rx['end_date'])): ?>
                                            <?= htmlspecialchars($rx['end_date']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Ongoing</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
