<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

// Ensure doctor or hospital staff access
if (!$user || !in_array($user['role'], ['doctor', 'admin'])) {
    echo "<main class='container'><div class='alert alert-danger'>Access Denied.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

$token = $_POST['token'] ?? $_GET['token'] ?? null;
$message = '';
$messageType = '';
$patientInfo = null;

if ($token) {
    // Sanitize token
    $token = trim($token);
    
    // Check if token is valid
    $tokenRecord = Database::fetchOne(
        "SELECT t.*, u.first_name, u.last_name, u.email 
         FROM qr_tokens t 
         JOIN users u ON t.patient_id = u.id 
         WHERE t.token = ? AND t.status = 'active' AND t.expires_at > NOW()",
        [$token]
    );

    if ($tokenRecord) {
        $message = "Token validated successfully. Access granted.";
        $messageType = "success";
        $patientInfo = $tokenRecord;
        
        // Log access request granted
        // Assuming access_logs table exists, otherwise using audit_logs
        Database::execute(
            "INSERT INTO audit_logs (user_id, action, resource, details, ip_address) VALUES (?, 'read', 'patient_records', ?, ?)",
            [$user['id'], "Accessed records for patient ID: " . $tokenRecord['patient_id'] . " via QR token.", $_SERVER['REMOTE_ADDR']]
        );
        
        // Invalidate token after use? (Depends on business logic. Usually QR grants a temporary session, 
        // we'll keep it active but log the usage so it can be reused until it expires within the hour)
        
    } else {
        $message = "Invalid or expired token. Please ask the patient to generate a new one.";
        $messageType = "danger";
        
        Database::execute(
            "INSERT INTO audit_logs (user_id, action, resource, details, ip_address) VALUES (?, 'fail', 'qr_token', 'Failed access attempt with invalid token', ?)",
            [$user['id'], $_SERVER['REMOTE_ADDR']]
        );
    }
} else {
    header("Location: /qr/scan.php");
    exit;
}
?>
<main class="container">
    <div class="card card-centered" style="max-width: 600px; margin: 2rem auto; text-align: center; padding: 3rem 2rem;">
        
        <?php if ($messageType === 'success'): ?>
            <div style="font-size: 5rem; color: #166534; margin-bottom: 1rem;">✅</div>
            <h1 style="color: #166534; margin-bottom: 0.5rem;">Access Granted</h1>
            <p class="text-muted" style="margin-bottom: 2rem;"><?= htmlspecialchars($message) ?></p>
            
            <div class="patient-details" style="text-align: left; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
                <h3 style="margin-top: 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 0.5rem; margin-bottom: 1rem;">Patient Identity Verified</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($patientInfo['first_name'] . ' ' . $patientInfo['last_name']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($patientInfo['email']) ?></p>
                <p><strong>Patient ID:</strong> #<?= htmlspecialchars($patientInfo['patient_id']) ?></p>
                <p><strong>Access Expires:</strong> <?= htmlspecialchars(date('h:i A', strtotime($patientInfo['expires_at']))) ?></p>
            </div>
            
            <!-- Link to actual patient records using patient ID -->
            <a href="/medical/records.php?patient_id=<?= urlencode($patientInfo['patient_id']) ?>" class="btn btn-primary btn-lg" style="width: 100%;">Proceed to Medical Records</a>
            
        <?php else: ?>
            <div style="font-size: 5rem; color: #991b1b; margin-bottom: 1rem;">❌</div>
            <h1 style="color: #991b1b; margin-bottom: 0.5rem;">Access Denied</h1>
            <p class="alert alert-danger" style="margin-bottom: 2rem;"><?= htmlspecialchars($message) ?></p>
            
            <a href="/qr/scan.php" class="btn btn-outline btn-lg">Try Again</a>
        <?php endif; ?>
        
    </div>
</main>
<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
