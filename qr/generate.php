<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'patient') {
    echo "<main class='container'><div class='alert alert-danger'>Access Denied. Only patients can generate access QR tokens.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

$token = null;

$patientRow = Database::fetchOne('SELECT id FROM patients WHERE user_id = ?', [$user['id']]);
if (!$patientRow) {
    echo "<main class='container'><div class='alert alert-danger'>Patient record not found.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}
$patientId = $patientRow['id'];

// Handle token generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    // Invalidate existing active tokens
    Database::execute("UPDATE qr_tokens SET is_active = 0 WHERE patient_id = ? AND is_active = 1", [$patientId]);
    
    // Create new token
    $token = bin2hex(random_bytes(16)); // Secure random 32-character string
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour')); // Valid for 1 hour
    
    Database::execute(
        "INSERT INTO qr_tokens (patient_id, token, token_hash, expires_at, is_active) VALUES (?, ?, ?, ?, 1)",
        [$patientId, $token, hash('sha256', $token), $expiresAt]
    );
    
    // Log the action
    Database::execute(
        "INSERT INTO audit_logs (user_id, action, resource, details, ip_address) VALUES (?, 'create', 'qr_token', 'Generated new access token', ?)",
        [$user['id'], $_SERVER['REMOTE_ADDR']]
    );
}

// Fetch current active token if one exists
$activeToken = Database::fetchOne(
    "SELECT * FROM qr_tokens WHERE patient_id = ? AND is_active = 1 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1",
    [$patientId]
);
?>
<main class="container text-center">
    <div class="page-header">
        <h1>Generate Access QR</h1>
        <p class="text-muted">Generate a temporary, secure QR code to grant doctors access to your medical history.</p>
    </div>

    <div class="card card-centered mt-4" style="max-width: 450px; margin: 0 auto; text-align: center; padding: 2rem;">
        <?php if ($activeToken): ?>
            <div class="status-indicator" style="color: #166534; background: #dcfce7; padding: 0.5rem; border-radius: 9999px; display: inline-block; font-weight: 600; margin-bottom: 1.5rem;">
                ● Active Token
            </div>
            
            <div class="qr-placeholder" style="margin: 0 auto 1.5rem; padding: 2rem; background: white; border: 2px dashed #cbd5e1; border-radius: 12px; display: inline-block;">
                <!-- Typically a JS library like qrcode.js would convert this token into an image -->
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($activeToken['token']) ?>" alt="QR Code" style="width: 200px; height: 200px;">
            </div>
            
            <div class="token-text" style="background: #f1f5f9; padding: 1rem; border-radius: 8px; font-family: monospace; font-size: 1.1rem; letter-spacing: 1px; word-break: break-all;">
                <?= htmlspecialchars($activeToken['token']) ?>
            </div>
            
            <p class="text-muted mt-4">
                <strong>Expires at:</strong> <?= htmlspecialchars(date('h:i A (M j, Y)', strtotime($activeToken['expires_at']))) ?>
            </p>
            
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 1rem;">
                Show this QR code or read the token out loud to the hospital staff. Valid for 1 hour.
            </p>

            <form method="POST" class="mt-4">
                <button type="submit" name="generate" class="btn btn-outline" onclick="return confirm('Generating a new token will invalidate this one. Continue?');">Revoke & Generate New</button>
            </form>
        <?php else: ?>
            <div class="icon-placeholder" style="font-size: 4rem; margin-bottom: 1rem; color: #cbd5e1;">📱</div>
            <h3 style="margin-bottom: 1rem;">No Active Token</h3>
            <p class="text-muted mb-4">You do not have an active access token. Generate one to safely allow medical staff to view your records.</p>
            <form method="POST">
                <button type="submit" name="generate" class="btn btn-primary btn-lg" style="width: 100%;">Generate Secure Token</button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
