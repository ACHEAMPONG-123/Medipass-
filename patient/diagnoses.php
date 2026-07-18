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
    $diagnoses = Database::fetchAll("SELECT * FROM diagnoses WHERE patient_id = ? ORDER BY date_diagnosed DESC", [$patient_id]);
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
                                    <td class="font-weight-bold"><?= htmlspecialchars($diagnosis['condition_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($diagnosis['date_diagnosed'] ?? '') ?></td>
                                    <td>
                                        <?php 
                                            $status = strtolower($diagnosis['status'] ?? 'active');
                                            $badgeClass = $status === 'resolved' ? 'badge-success' : 'badge-warning';
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($diagnosis['status'] ?? 'Active') ?></span>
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
