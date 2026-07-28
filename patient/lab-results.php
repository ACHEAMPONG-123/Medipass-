<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT id FROM patients WHERE user_id = ?", [$user['id']]);
$patient_id = $patient['id'] ?? null;

$lab_results = [];
if ($patient_id) {
    $lab_results = Database::fetchAll("SELECT * FROM laboratory_results WHERE patient_id = ? ORDER BY order_date DESC", [$patient_id]);
}
?>
<div class="container">
    <h1 class="mb-4">Laboratory Results</h1>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($lab_results)): ?>
                <div class="text-center py-4">
                    <p class="text-muted m-0">No laboratory results found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Test Name</th>
                                <th>Result</th>
                                <th>Unit</th>
                                <th>Normal Range</th>
                                <th>Date Tested</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lab_results as $result): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= htmlspecialchars($result['test_name'] ?? '') ?></td>
                                    <td>
                                        <span class="font-weight-bold"><?= htmlspecialchars($result['result_value'] ?? '') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($result['result_unit'] ?? '') ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($result['reference_range'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($result['order_date'] ?? '') ?></td>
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
