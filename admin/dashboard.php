<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

// Ensure admin access
if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access. Admins only.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Fetch system metrics
$totalUsers = Database::fetchOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;
$totalHospitals = Database::fetchOne("SELECT COUNT(*) as count FROM facilities")['count'] ?? 0;
$totalRecords = Database::fetchOne("SELECT COUNT(*) as count FROM medical_records")['count'] ?? 0;
$activeTokens = Database::fetchOne("SELECT COUNT(*) as count FROM qr_tokens WHERE status = 'active' AND expires_at > NOW()")['count'] ?? 0;

?>
<main class="container">
    <div class="page-header">
        <h1>Admin Dashboard</h1>
        <p class="text-muted">System-wide overview and metrics for MediPass Ghana.</p>
    </div>

    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-details">
                <h3>Total Users</h3>
                <p class="stat-number"><?= htmlspecialchars($totalUsers) ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🏥</div>
            <div class="stat-details">
                <h3>Facilities</h3>
                <p class="stat-number"><?= htmlspecialchars($totalHospitals) ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📄</div>
            <div class="stat-details">
                <h3>Medical Records</h3>
                <p class="stat-number"><?= htmlspecialchars($totalRecords) ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🔑</div>
            <div class="stat-details">
                <h3>Active QR Tokens</h3>
                <p class="stat-number"><?= htmlspecialchars($activeTokens) ?></p>
            </div>
        </div>
    </div>
    
    <div class="dashboard-actions mt-4">
        <h2>Quick Actions</h2>
        <div class="btn-group">
            <a href="/admin/users.php" class="btn btn-primary">Manage Users</a>
            <a href="/admin/facilities.php" class="btn btn-secondary">Manage Facilities</a>
            <a href="/admin/audit-logs.php" class="btn btn-outline">View Audit Logs</a>
        </div>
    </div>
</main>

<style>
/* Dashboard specific styles */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}
.stat-card {
    background: var(--surface-color, #ffffff);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    border: 1px solid var(--border-color, #e2e8f0);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 12px rgba(0,0,0,0.1);
}
.stat-icon {
    font-size: 2.5rem;
    background: var(--primary-light, #e0e7ff);
    width: 64px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}
.stat-details h3 {
    margin: 0;
    font-size: 0.9rem;
    color: var(--text-muted, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.stat-number {
    margin: 0.25rem 0 0;
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--text-color, #0f172a);
}
.mt-4 { margin-top: 2rem; }
.btn-group { display: flex; gap: 1rem; flex-wrap: wrap; }
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
