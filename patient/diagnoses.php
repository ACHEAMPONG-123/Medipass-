<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$diagnoses = [];
if ($patient_id) {
    $diagnoses = Database::fetchAll("SELECT * FROM diagnoses WHERE patient_id = ? ORDER BY onset_date DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Diagnoses</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($diagnoses)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No diagnoses found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Condition</th>
                                <th>Date Diagnosed</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($diagnoses as $diagnosis): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= htmlspecialchars($diagnosis['icd10_description'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($diagnosis['onset_date'] ?? '') ?></td>
                                    <td>
                                        <?php 
                                            $isActive = $diagnosis['is_active'] ?? 1;
                                            $badgeClass = $isActive ? 'badge-warning' : 'badge-success';
                                            $statusText = $isActive ? 'Active' : 'Resolved';
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusText) ?></span>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($diagnosis['notes'] ?? '')) ?></td>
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
