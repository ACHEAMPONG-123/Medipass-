<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$vaccinations = [];
if ($patient_id) {
    $vaccinations = Database::fetchAll("SELECT * FROM vaccinations WHERE patient_id = ? ORDER BY date_administered DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Vaccinations</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($vaccinations)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No vaccinations found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Vaccine Name</th>
                                <th>Dose Number</th>
                                <th>Date Administered</th>
                                <th>Next Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vaccinations as $vax): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= htmlspecialchars($vax['vaccine_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($vax['dose_number'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($vax['date_administered'] ?? '') ?></td>
                                    <td>
                                        <?php if (!empty($vax['next_due_date'])): ?>
                                            <?= htmlspecialchars($vax['next_due_date']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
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
