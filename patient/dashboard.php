<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$recent_records = [];
$stats = ['records' => 0, 'prescriptions' => 0, 'vaccinations' => 0];

if ($patient_id) {
    $recent_records = Database::fetchAll("SELECT * FROM medical_records WHERE patient_id = ? ORDER BY visit_date DESC LIMIT 5", [$patient_id]);
    
    $records_count = Database::fetchOne("SELECT COUNT(*) as count FROM medical_records WHERE patient_id = ?", [$patient_id]);
    $stats['records'] = $records_count['count'] ?? 0;
    
    $prescriptions_count = Database::fetchOne("SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = ?", [$patient_id]);
    $stats['prescriptions'] = $prescriptions_count['count'] ?? 0;
    
    $vaccinations_count = Database::fetchOne("SELECT COUNT(*) as count FROM vaccinations WHERE patient_id = ?", [$patient_id]);
    $stats['vaccinations'] = $vaccinations_count['count'] ?? 0;
}
?>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Welcome, <?= htmlspecialchars($user['name'] ?? 'Patient') ?></h1>
    </div>
    
    <div class="grid grid-cols-3 gap-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h3>Medical Records</h3>
                <p class="text-3xl font-bold mt-2"><?= htmlspecialchars($stats['records']) ?></p>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <h3>Active Prescriptions</h3>
                <p class="text-3xl font-bold mt-2"><?= htmlspecialchars($stats['prescriptions']) ?></p>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <h3>Vaccinations</h3>
                <p class="text-3xl font-bold mt-2"><?= htmlspecialchars($stats['vaccinations']) ?></p>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2 class="card-title m-0">Recent Medical Records</h2>
        </div>
        <div class="card-body">
            <?php if (empty($recent_records)): ?>
                <p class="text-muted">No recent records found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_records as $record): ?>
                                <tr>
                                    <td><?= htmlspecialchars($record['visit_date'] ?? '') ?></td>
                                    <td><span class="badge badge-primary"><?= htmlspecialchars($record['visit_type'] ?? 'General') ?></span></td>
                                    <td><?= htmlspecialchars($record['chief_complaint'] ?? '') ?></td>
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
