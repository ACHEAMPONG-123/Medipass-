<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$allergies = [];
if ($patient_id) {
    $allergies = Database::fetchAll("SELECT * FROM allergies WHERE patient_id = ? ORDER BY severity DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Allergies</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($allergies)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No allergies recorded.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Allergen</th>
                                <th>Severity</th>
                                <th>Reaction</th>
                                <th>Date Identified</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allergies as $allergy): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= htmlspecialchars($allergy['allergen'] ?? '') ?></td>
                                    <td>
                                        <?php 
                                            $severity = strtolower($allergy['severity'] ?? 'mild');
                                            $badgeClass = 'badge-info';
                                            if ($severity === 'severe') {
                                                $badgeClass = 'badge-danger';
                                            } elseif ($severity === 'moderate') {
                                                $badgeClass = 'badge-warning';
                                            }
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($allergy['severity'] ?? 'Mild') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($allergy['reaction'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($allergy['date_identified'] ?? 'Unknown') ?></td>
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
