<?php
require_once __DIR__ . '/../includes/functions.php';
require_auth();
require_role(ROLE_LAB_STAFF);

$user = current_user();
$pageTitle = 'Test History';

// Fetch completed tests for this facility
$sql = "SELECT lr.*, p.first_name, p.last_name, p.medipass_id, u.first_name as doc_first, u.last_name as doc_last
        FROM laboratory_results lr
        JOIN patients p ON lr.patient_id = p.id
        JOIN users u ON lr.ordering_doctor_id = u.id
        WHERE lr.lab_facility_id = ? 
          AND lr.order_status IN ('resulted', 'verified')
        ORDER BY lr.result_date DESC LIMIT 100";

$history = Database::fetchAll($sql, [$user['facility_id']]);

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <span class="breadcrumb-item">MediPass</span>
            <span class="breadcrumb-sep">/</span>
            <a href="dashboard.php" class="breadcrumb-item">Laboratory</a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item">Test History</span>
        </div>
        <h1 class="page-title">Test History</h1>
        <p class="page-subtitle">Recently completed laboratory tests.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Completed Tests (Last 100)</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($history)): ?>
            <div style="padding: var(--space-xl); text-align: center; color: var(--text-muted);">
                <i data-lucide="folder-check" style="width: 48px; height: 48px; margin-bottom: 12px; opacity: 0.5;"></i>
                <p>No completed tests found.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper" style="border: none; box-shadow: none; border-radius: 0;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order Ref</th>
                            <th>Patient</th>
                            <th>Test Name</th>
                            <th>Result</th>
                            <th>Interpretation</th>
                            <th>Result Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $test): ?>
                            <tr>
                                <td>
                                    <strong><?= e($test['order_reference']) ?></strong>
                                </td>
                                <td>
                                    <strong><?= e($test['first_name'] . ' ' . $test['last_name']) ?></strong><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= e($test['medipass_id']) ?></span>
                                </td>
                                <td><?= e($test['test_name']) ?></td>
                                <td>
                                    <strong><?= e($test['result_value']) ?></strong> <?= e($test['result_unit']) ?>
                                </td>
                                <td>
                                    <?php if ($test['interpretation'] === 'normal'): ?>
                                        <span class="badge" style="background: var(--success-subtle); color: var(--success);">Normal</span>
                                    <?php elseif (in_array($test['interpretation'], ['high', 'low', 'abnormal'])): ?>
                                        <span class="badge" style="background: var(--warning-subtle); color: var(--warning);"><?= ucfirst($test['interpretation']) ?></span>
                                    <?php elseif (in_array($test['interpretation'], ['critical_high', 'critical_low'])): ?>
                                        <span class="badge" style="background: var(--danger-subtle); color: var(--danger);">Critical</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= format_date($test['result_date'], 'd M Y H:i') ?></td>
                                <td>
                                    <span class="badge" style="background: var(--surface-2); color: var(--text-secondary);">
                                        <?= ucwords(str_replace('_', ' ', $test['order_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="submit-result.php?test_id=<?= (int)$test['id'] ?>" class="btn btn-sm btn-ghost">View/Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
