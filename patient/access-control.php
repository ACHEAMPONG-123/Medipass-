<?php
/**
 * MediPass Ghana — Patient Access Control
 * Manage pending access requests and active permissions.
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PATIENT);

$user = current_user();
$pageTitle = 'Access Control';

$patientId = Database::fetchOne('SELECT id FROM patients WHERE user_id = ?', [$user['id']])['id'] ?? 0;

// Handle access approval/revocation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $requestId = sanitize_int($_POST['request_id'] ?? 0);
    
    // Verify ownership
    $req = Database::fetchOne('SELECT id FROM access_requests WHERE id = ? AND patient_id = ?', [$requestId, $patientId]);
    
    if ($req) {
        if ($action === 'approve') {
            Database::execute('UPDATE access_requests SET status = "approved", expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?', [$requestId]);
            audit_log('ACCESS_GRANTED', $user['id'], $patientId, 'access_request', $requestId);
            flash('success', 'Access granted successfully for 24 hours.');
        } elseif ($action === 'revoke' || $action === 'reject') {
            $status = $action === 'revoke' ? 'revoked' : 'rejected';
            Database::execute('UPDATE access_requests SET status = ? WHERE id = ?', [$status, $requestId]);
            audit_log('ACCESS_REVOKED', $user['id'], $patientId, 'access_request', $requestId);
            flash('success', 'Access ' . $status . '.');
        }
    }
    redirect(BASE_URL . '/patient/access-control.php');
}

// Fetch requests
$requests = Database::fetchAll(
    'SELECT a.*, u.first_name, u.last_name, f.name as facility_name 
     FROM access_requests a
     JOIN users u ON a.requested_by = u.id
     LEFT JOIN facilities f ON u.facility_id = f.id
     WHERE a.patient_id = ? 
     ORDER BY a.created_at DESC',
    [$patientId]
);

$pending = array_filter($requests, fn($r) => $r['status'] === 'pending');
$active  = array_filter($requests, fn($r) => $r['status'] === 'approved' && strtotime($r['expires_at']) > time());
$history = array_filter($requests, fn($r) => $r['status'] === 'rejected' || $r['status'] === 'revoked' || ($r['status'] === 'approved' && strtotime($r['expires_at']) <= time()));

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Access Control</h1>
        <p class="page-subtitle">Manage who can view your medical records.</p>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr; gap: 24px;">
    
    <!-- Pending Requests -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i data-lucide="bell"></i> Pending Requests</h2>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Doctor / Staff</th>
                        <th>Facility</th>
                        <th>Requested At</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pending)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No pending requests.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pending as $req): ?>
                        <tr>
                            <td>
                                <strong>Dr. <?= e($req['first_name'] . ' ' . $req['last_name']) ?></strong>
                            </td>
                            <td><?= e($req['facility_name'] ?? 'Unknown Facility') ?></td>
                            <td><?= time_ago($req['created_at']) ?></td>
                            <td style="text-align:right;">
                                <form action="" method="POST" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-ghost text-danger">Reject</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Access -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title text-success"><i data-lucide="shield-check"></i> Active Permissions</h2>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Doctor / Staff</th>
                        <th>Facility</th>
                        <th>Expires In</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($active)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No active permissions.</td></tr>
                    <?php else: ?>
                        <?php foreach ($active as $req): ?>
                        <tr>
                            <td><strong>Dr. <?= e($req['first_name'] . ' ' . $req['last_name']) ?></strong></td>
                            <td><?= e($req['facility_name']) ?></td>
                            <td class="text-warning">
                                <?= time_ago($req['expires_at']) ?>
                            </td>
                            <td style="text-align:right;">
                                <form action="" method="POST" data-confirm="Revoke access immediately?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                    <button type="submit" name="action" value="revoke" class="btn btn-sm btn-danger">Revoke</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
</div>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
