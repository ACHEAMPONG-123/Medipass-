<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$records = [];
if ($patient_id) {
    $records = Database::fetchAll("SELECT * FROM medical_records WHERE patient_id = ? ORDER BY visit_date DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Medical Records</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($records)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No medical records found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Hospital / Clinic</th>
                                <th>Doctor ID</th>
                                <th>Type</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?= htmlspecialchars($record['visit_date'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($record['facility_id'] ?? 'Unknown') ?></td>
                                    <td><?= htmlspecialchars($record['doctor_id'] ?? 'N/A') ?></td>
                                    <td><span class="badge badge-primary"><?= htmlspecialchars($record['visit_type'] ?? 'General') ?></span></td>
                                    <td><?= nl2br(htmlspecialchars($record['chief_complaint'] ?? '')) ?></td>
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
