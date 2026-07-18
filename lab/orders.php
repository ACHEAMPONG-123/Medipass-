<?php
require_once __DIR__ . '/../includes/functions.php';
require_auth();
require_role(ROLE_LAB_STAFF);

$user = current_user();
$pageTitle = 'Pending Lab Orders';

// Fetch pending orders for this facility
$sql = "SELECT lr.*, p.first_name, p.last_name, p.medipass_id, u.first_name as doc_first, u.last_name as doc_last
        FROM laboratory_results lr
        JOIN patients p ON lr.patient_id = p.id
        JOIN users u ON lr.ordering_doctor_id = u.id
        WHERE lr.lab_facility_id = ? 
          AND lr.order_status IN ('pending', 'specimen_collected', 'processing')
        ORDER BY FIELD(lr.priority, 'stat', 'urgent', 'routine'), lr.order_date ASC";

$orders = Database::fetchAll($sql, [$user['facility_id']]);

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <span class="breadcrumb-item">MediPass</span>
            <span class="breadcrumb-sep">/</span>
            <a href="dashboard.php" class="breadcrumb-item">Laboratory</a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item">Pending Orders</span>
        </div>
        <h1 class="page-title">Pending Orders</h1>
        <p class="page-subtitle">Manage and submit results for pending laboratory tests.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Order List</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($orders)): ?>
            <div style="padding: var(--space-xl); text-align: center; color: var(--text-muted);">
                <i data-lucide="inbox" style="width: 48px; height: 48px; margin-bottom: 12px; opacity: 0.5;"></i>
                <p>No pending laboratory orders found.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper" style="border: none; box-shadow: none; border-radius: 0;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order Ref / Date</th>
                            <th>Patient</th>
                            <th>Test Details</th>
                            <th>Doctor</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= e($order['order_reference']) ?></strong><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= format_date($order['order_date'], 'd M Y H:i') ?></span>
                                </td>
                                <td>
                                    <strong><?= e($order['first_name'] . ' ' . $order['last_name']) ?></strong><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= e($order['medipass_id']) ?></span>
                                </td>
                                <td>
                                    <?= e($order['test_name']) ?><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= e($order['test_category']) ?></span>
                                </td>
                                <td>Dr. <?= e($order['doc_first'] . ' ' . $order['doc_last']) ?></td>
                                <td>
                                    <?php if ($order['priority'] === 'stat'): ?>
                                        <span class="badge" style="background: var(--danger-subtle); color: var(--danger);">STAT</span>
                                    <?php elseif ($order['priority'] === 'urgent'): ?>
                                        <span class="badge" style="background: var(--warning-subtle); color: var(--warning);">Urgent</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: var(--info-subtle); color: var(--info);">Routine</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge" style="background: var(--surface-2); color: var(--text-secondary);">
                                        <?= ucwords(str_replace('_', ' ', $order['order_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="submit-result.php?test_id=<?= (int)$order['id'] ?>" class="btn btn-sm btn-primary">
                                        Update / Result
                                    </a>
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
