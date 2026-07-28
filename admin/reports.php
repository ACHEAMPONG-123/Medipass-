<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Fetch basic aggregate reports
$usersByRole = Database::fetchAll("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$qrStatus = Database::fetchAll("SELECT CASE WHEN is_active = 1 THEN 'active' ELSE 'inactive' END AS status, COUNT(*) as count FROM qr_tokens GROUP BY is_active");

// Helper function to extract count
function getCount($array, $key, $valKey) {
    foreach ($array as $item) {
        if (($item[$key] ?? '') === $valKey) return $item['count'];
    }
    return 0;
}
?>
<main class="container">
    <div class="page-header d-flex justify-between align-items-center">
        <div>
            <h1>System Reports</h1>
            <p class="text-muted">Aggregate data and system analytics.</p>
        </div>
        <button class="btn btn-outline" onclick="window.print()">Print Report</button>
    </div>

    <div class="reports-grid mt-4" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- User Demographics -->
        <div class="card">
            <h3>Users by Role</h3>
            <table class="data-table mt-2">
                <thead>
                    <tr><th>Role</th><th>Count</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($usersByRole as $roleRow): ?>
                    <tr>
                        <td><?= htmlspecialchars(ucfirst($roleRow['role'])) ?></td>
                        <td><strong><?= htmlspecialchars($roleRow['count']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- QR Tokens -->
        <div class="card">
            <h3>QR Tokens Distribution</h3>
            <table class="data-table mt-2">
                <thead>
                    <tr><th>Status</th><th>Count</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($qrStatus as $qrRow): ?>
                    <tr>
                        <td><span class="badge"><?= htmlspecialchars(ucfirst($qrRow['status'])) ?></span></td>
                        <td><strong><?= htmlspecialchars($qrRow['count']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="card mt-4">
        <h3>System Health</h3>
        <p class="text-muted mb-4">Overview of current system parameters.</p>
        <ul style="list-style: none; padding: 0;">
            <li style="padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;"><strong>PHP Version:</strong> <?= phpversion() ?></li>
            <li style="padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;"><strong>Server Time:</strong> <?= date('Y-m-d H:i:s') ?></li>
            <li style="padding: 0.5rem 0;"><strong>Memory Usage:</strong> <?= round(memory_get_usage() / 1024 / 1024, 2) ?> MB</li>
        </ul>
    </div>
</main>

<style>
@media print {
    .btn, header, footer, nav { display: none !important; }
    body { background: white; }
    .container { width: 100%; max-width: 100%; padding: 0; }
    .card { border: none; box-shadow: none; }
}
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
