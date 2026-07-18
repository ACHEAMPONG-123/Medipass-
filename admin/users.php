<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Handle Lock/Unlock Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $targetUserId = (int)$_POST['user_id'];
    $action = $_POST['action'];
    
    if ($action === 'lock') {
        Database::execute("UPDATE users SET status = 'locked' WHERE id = ?", [$targetUserId]);
    } elseif ($action === 'unlock') {
        Database::execute("UPDATE users SET status = 'active' WHERE id = ?", [$targetUserId]);
    }
}

// Fetch all users
$usersList = Database::fetchAll("SELECT id, first_name, last_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
?>
<main class="container">
    <div class="page-header d-flex justify-between align-items-center">
        <div>
            <h1>User Management</h1>
            <p class="text-muted">Manage all registered users in the system.</p>
        </div>
        <a href="/admin/dashboard.php" class="btn btn-outline">Back to Dashboard</a>
    </div>

    <div class="card mt-4">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersList)): ?>
                        <tr><td colspan="7" class="text-center">No users found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['id']) ?></td>
                            <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge role-<?= htmlspecialchars(strtolower($u['role'])) ?>"><?= htmlspecialchars(ucfirst($u['role'])) ?></span></td>
                            <td>
                                <?php $status = $u['status'] ?? 'active'; ?>
                                <span class="badge status-<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(ucfirst($status)) ?></span>
                            </td>
                            <td><?= htmlspecialchars(date('M j, Y', strtotime($u['created_at']))) ?></td>
                            <td>
                                <?php if ($u['id'] !== $user['id']): // Prevent locking self ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <?php if ($status === 'active'): ?>
                                        <button type="submit" name="action" value="lock" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to lock this user?');">Lock</button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="unlock" class="btn btn-sm btn-success">Unlock</button>
                                    <?php endif; ?>
                                </form>
                                <?php else: ?>
                                    <span class="text-muted text-sm">It's you</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
.d-flex { display: flex; }
.justify-between { justify-content: space-between; }
.align-items-center { align-items: center; }
.table-responsive { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
.data-table th, .data-table td { padding: 1rem; border-bottom: 1px solid var(--border-color, #e2e8f0); text-align: left; }
.data-table th { background: var(--surface-color-alt, #f8fafc); font-weight: 600; color: var(--text-muted, #64748b); }
.badge { padding: 0.25rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
.role-admin { background: #fee2e2; color: #991b1b; }
.role-doctor { background: #dbeafe; color: #1e40af; }
.role-patient { background: #f3f4f6; color: #374151; }
.status-active { background: #dcfce7; color: #166534; }
.status-locked { background: #fee2e2; color: #991b1b; }
.inline-form { display: inline-block; margin: 0; }
.text-sm { font-size: 0.875rem; }
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
