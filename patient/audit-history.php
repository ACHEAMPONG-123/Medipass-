<?php
/**
 * MediPass Ghana — Patient Audit History
 * Shows the immutable log of who accessed their records.
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PATIENT);

$user = current_user();
$pageTitle = 'Audit History';

$patientId = Database::fetchOne('SELECT id FROM patients WHERE user_id = ?', [$user['id']])['id'] ?? 0;

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$total = Database::fetchOne('SELECT COUNT(*) as c FROM audit_logs WHERE patient_id = ?', [$patientId])['c'] ?? 0;
$paginator = paginate((int)$total, $perPage, $page);

// Fetch logs
$logs = Database::fetchAll(
    'SELECT a.*, u.first_name, u.last_name, r.name as role_name 
     FROM audit_logs a
     LEFT JOIN users u ON a.user_id = u.id
     LEFT JOIN roles r ON u.role_id = r.id
     WHERE a.patient_id = ? 
     ORDER BY a.created_at DESC
     LIMIT ? OFFSET ?',
    [$patientId, $perPage, $paginator['offset']]
);

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Audit History</h1>
        <p class="page-subtitle">A secure, immutable record of all activity on your account.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i data-lucide="history"></i> Activity Log</h2>
    </div>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Action</th>
                    <th>Performed By</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No activity recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td style="white-space: nowrap;">
                            <strong><?= format_date($log['created_at'], 'd M Y') ?></strong><br>
                            <span class="text-sm text-muted"><?= format_date($log['created_at'], 'H:i:s') ?></span>
                        </td>
                        <td>
                            <?php
                                $badgeClass = match($log['severity']) {
                                    'info'     => 'badge-info',
                                    'warning'  => 'badge-warning',
                                    'critical' => 'badge-danger',
                                    'security' => 'badge-purple',
                                    default    => 'badge-gray',
                                };
                            ?>
                            <span class="badge <?= $badgeClass ?>"><span class="dot"></span><?= e(str_replace('_', ' ', $log['action'])) ?></span>
                            <?php if ($log['resource_type']): ?>
                                <div class="text-sm mt-sm text-muted">Target: <?= e($log['resource_type']) ?> #<?= $log['resource_id'] ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['user_id'] === $user['id']): ?>
                                <strong>You</strong>
                            <?php else: ?>
                                <strong><?= e($log['first_name'] . ' ' . $log['last_name']) ?></strong><br>
                                <span class="text-sm text-muted"><?= e($log['role_name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="font-family: monospace; font-size: 0.85em;">
                            <?= e($log['ip_address']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($paginator['total_pages'] > 1): ?>
    <div class="card-footer flex justify-between items-center">
        <span class="text-sm text-muted">Showing <?= count($logs) ?> of <?= $total ?> records</span>
        <div class="flex gap-sm">
            <a href="?page=<?= $page - 1 ?>" class="btn btn-sm btn-ghost" <?= !$paginator['has_prev'] ? 'disabled' : '' ?>>Previous</a>
            <a href="?page=<?= $page + 1 ?>" class="btn btn-sm btn-ghost" <?= !$paginator['has_next'] ? 'disabled' : '' ?>>Next</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
