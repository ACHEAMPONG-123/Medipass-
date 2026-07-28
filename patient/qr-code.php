<?php
/**
 * MediPass Ghana — Patient QR Code System
 */
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_PATIENT);

$user = current_user();
$pageTitle = 'My QR Code';

// Fetch patient ID
$patientRow = Database::fetchOne('SELECT id FROM patients WHERE user_id = ?', [$user['id']]);
if (!$patientRow) {
    die("Patient record not found.");
}
$patientId = $patientRow['id'];

// Check if a valid token exists
$token = Database::fetchOne(
    'SELECT token, expires_at FROM qr_tokens 
     WHERE patient_id = ? AND is_active = 1 AND expires_at > NOW()
     ORDER BY created_at DESC LIMIT 1',
    [$patientId]
);

$qrValue = $token ? $token['token'] : null;

// Handle token generation via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    // Invalidate old tokens
    Database::execute('UPDATE qr_tokens SET is_active = 0 WHERE patient_id = ?', [$patientId]);
    
    $expiryHours = sanitize_int($_POST['expiry'] ?? 24);
    if (!in_array($expiryHours, [1, 24, 72, 168])) $expiryHours = 24;
    
    // Generate new secure random token
    $newTokenRaw = bin2hex(random_bytes(16)); // 32 chars
    $hash = hash('sha256', $newTokenRaw);
    
    Database::execute(
        'INSERT INTO qr_tokens (patient_id, token, token_hash, expires_at, is_active) 
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), 1)',
        [$patientId, $newTokenRaw, $hash, $expiryHours]
    );
    
    audit_log('QR_GENERATED', $user['id'], $patientId, 'qr_token', Database::lastInsertId());
    
    flash('success', 'New QR Code generated successfully.');
    redirect(BASE_URL . '/patient/qr-code.php');
}

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">My Digital Passport</h1>
        <p class="page-subtitle">Generate a secure QR code to share your health records with medical professionals.</p>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 24px;">
    
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i data-lucide="qr-code"></i> Active QR Code</h2>
        </div>
        <div class="card-body">
            <?php if ($qrValue): ?>
                <div class="qr-container">
                    <div class="qr-code-wrapper" id="qrcode"></div>
                    <div class="qr-info">
                        <strong>QR Token:</strong> <br>
                        <span style="font-family: monospace; font-size: 1.1em; color: var(--text-primary);"><?= substr($qrValue, 0, 16) ?>...</span><br><br>
                        Expires at: <strong class="text-danger"><?= format_date($token['expires_at'], 'd M Y, H:i') ?></strong>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="shield-off"></i></div>
                    <div class="empty-title">No Active QR Code</div>
                    <div class="empty-desc">Generate a new QR code to securely grant access to your records during hospital visits.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i data-lucide="settings-2"></i> Settings</h2>
        </div>
        <div class="card-body">
            <form action="" method="POST">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label class="form-label" for="expiry">Code Expiry Duration</label>
                    <select name="expiry" id="expiry" class="form-control" required>
                        <option value="1">1 Hour (Quick Consult)</option>
                        <option value="24" selected>24 Hours (Standard Visit)</option>
                        <option value="72">3 Days (Admission)</option>
                        <option value="168">7 Days (Extended Care)</option>
                    </select>
                    <div class="form-hint">After expiry, medical staff will need you to generate a new code to access your records.</div>
                </div>
                
                <button type="submit" class="btn btn-primary mt-md">
                    <i data-lucide="refresh-cw"></i> Generate New QR Code
                </button>
            </form>
            
            <div class="alert alert-info mt-lg" style="margin-bottom:0;">
                <i data-lucide="info"></i>
                <span>
                    <strong>How it works:</strong> Show your QR code to the doctor or pharmacist. When scanned, it grants them temporary read-access to your medical history, diagnoses, and prescriptions.
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Simple JS QR Code Generator -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const qrValue = "<?= e($qrValue) ?>";
        if (qrValue) {
            new QRCode(document.getElementById("qrcode"), {
                text: qrValue,
                width: 200,
                height: 200,
                colorDark : "#0F172A",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
        }
    });
</script>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
