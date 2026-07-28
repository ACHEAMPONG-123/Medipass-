<?php
require_once __DIR__ . '/../views/layouts/header.php';

$user = current_user();
if (!$user) {
    header('Location: /login.php');
    exit;
}

$patient = Database::fetchOne("SELECT p.*, u.email, u.first_name, u.last_name, u.phone FROM patients p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?", [$user['id']]);
?>
<div class="container">
    <h1 class="mb-4">My Profile</h1>
    <div class="card">
        <div class="card-body">
            <?php if ($patient): ?>
                <div class="grid grid-cols-2 gap-4">
                    <div class="mb-3">
                        <strong class="d-block text-muted">Full Name</strong>
                        <div class="text-lg"><?= htmlspecialchars(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? '')) ?></div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Email Address</strong>
                        <div class="text-lg"><?= htmlspecialchars($patient['email'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Date of Birth</strong>
                        <div class="text-lg"><?= htmlspecialchars($patient['date_of_birth'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Gender</strong>
                        <div class="text-lg"><?= htmlspecialchars($patient['gender'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Blood Group</strong>
                        <div class="text-lg">
                            <span class="badge badge-info"><?= htmlspecialchars($patient['blood_type'] ?? 'Unknown') ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Contact Number</strong>
                        <div class="text-lg"><?= htmlspecialchars($patient['phone'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="mb-3">
                        <strong class="d-block text-muted">Address</strong>
                        <div class="text-lg"><?= htmlspecialchars($patient['address'] ?? 'Not specified') ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <p class="m-0">Profile information not found. Please contact administration.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
