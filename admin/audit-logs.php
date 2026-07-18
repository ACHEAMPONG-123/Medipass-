<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Pagination setup
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Fetch total count for pagination
$totalLogs = Database::fetchOne("SELECT COUNT(*) as count FROM audit_logs")['count'] ?? 0;
$totalPages = ceil($totalLogs / $limit);

// Fetch logs with pagination
$logs = Database::fetchAll(
    "SELECT a.*, u.first_name, u.last_name, u.email 
     FROM audit_logs a 
     LEFT JOIN users u ON a.user_id = u.id 
     ORDER BY a.created_at DESC 
     LIMIT ? OFFSET ?",
    [$limit, $offset]
);
?>
<main class="container">
    <div class="page-header d-flex justify-between align-items-center">
        <div>
            <h1>Audit Logs</h1>
            <p class="text-muted">System activity and security monitoring.</p>
        </div>
        <span class="badge" style="background: #e2e8f0; color: #475569;">Total: <?= number_format($totalLogs) ?> logs</span>
    </div>

    <div class="card mt-4">
        <div class="table-responsive">
            <table class="data-table" style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Resource</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center">No audit logs found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-nowrap"><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
                            <td>
                                <?php if ($log['user_id']): ?>
                                    <?= htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($log['email']) ?></small>
                                <?php else: ?>
                                    <em>System / Guest</em>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge action-<?= htmlspecialchars(strtolower($log['action'] ?? 'info')) ?>"><?= htmlspecialchars($log['action']) ?></span></td>
                            <td><?= htmlspecialchars($log['resource'] ?? 'N/A') ?></td>
                            <td style="max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                                <?= htmlspecialchars($log['details'] ?? '-') ?>
                            </td>
                            <td><code><?= htmlspecialchars($log['ip_address'] ?? 'Unknown') ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="pagination mt-4">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="btn btn-outline btn-sm">Previous</a>
            <?php endif; ?>
            <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>" class="btn btn-outline btn-sm">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<style>
.text-nowrap { white-space: nowrap; }
.pagination { display: flex; justify-content: space-between; align-items: center; padding-top: 1rem; border-top: 1px solid var(--border-color, #e2e8f0); }
.page-info { font-weight: 500; color: var(--text-muted, #64748b); }
.badge.action-login { background: #dcfce7; color: #166534; }
.badge.action-logout { background: #f3f4f6; color: #374151; }
.badge.action-update { background: #dbeafe; color: #1e40af; }
.badge.action-delete { background: #fee2e2; color: #991b1b; }
.badge.action-create { background: #fae8ff; color: #86198f; }
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
