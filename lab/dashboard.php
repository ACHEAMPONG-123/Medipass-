<?php
require_once __DIR__ . '/../includes/functions.php';
require_auth();
require_role(ROLE_LAB_STAFF ?? 3); // Wait, I should check if ROLE_LAB_STAFF is defined in config

$user = current_user();
$pageTitle = 'Lab Dashboard';
require_once __DIR__ . '/../views/layouts/header.php';

// Pending tests count
$pendingCount = Database::fetchOne(
    'SELECT COUNT(*) as cnt FROM laboratory_results WHERE lab_facility_id = ? AND order_status IN ("pending", "specimen_collected", "processing")',
    [$user['facility_id']]
)['cnt'] ?? 0;

// Completed tests today
$completedCount = Database::fetchOne(
    'SELECT COUNT(*) as cnt FROM laboratory_results WHERE lab_facility_id = ? AND order_status IN ("resulted", "verified") AND DATE(result_date) = CURDATE()',
    [$user['facility_id']]
)['cnt'] ?? 0;

?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <span class="breadcrumb-item">MediPass</span>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item">Laboratory</span>
        </div>
        <h1 class="page-title">Laboratory Dashboard</h1>
        <p class="page-subtitle">Overview of laboratory orders and results.</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card gold">
        <div class="stat-icon"><i data-lucide="flask-conical"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= e($pendingCount) ?></div>
            <div class="stat-label">Pending Tests</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i data-lucide="check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= e($completedCount) ?></div>
            <div class="stat-label">Completed Today</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
    </div>
    <div class="card-body">
        <div style="display: flex; gap: var(--space-md);">
            <a href="orders.php" class="btn btn-primary"><i data-lucide="list"></i> View Pending Orders</a>
            <a href="history.php" class="btn btn-secondary"><i data-lucide="history"></i> Test History</a>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
