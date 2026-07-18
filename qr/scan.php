<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

// Ensure doctor or hospital staff access
if (!$user || !in_array($user['role'], ['doctor', 'admin'])) {
    echo "<main class='container'><div class='alert alert-danger'>Access Denied. Only medical staff can scan patient QR codes.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

?>
<main class="container">
    <div class="page-header text-center">
        <h1>Scan Patient QR</h1>
        <p class="text-muted">Scan or manually enter the patient's temporary access token.</p>
    </div>

    <div class="card card-centered mt-4" style="max-width: 500px; margin: 0 auto;">
        
        <div id="scanner-container" style="background: #000; height: 300px; border-radius: 12px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
            <!-- Simulating a camera scanner UI -->
            <div style="position: absolute; width: 200px; height: 200px; border: 2px solid rgba(255,255,255,0.5); border-radius: 12px;">
                <div style="width: 20px; height: 20px; border-top: 4px solid #10b981; border-left: 4px solid #10b981; position: absolute; top: -2px; left: -2px;"></div>
                <div style="width: 20px; height: 20px; border-top: 4px solid #10b981; border-right: 4px solid #10b981; position: absolute; top: -2px; right: -2px;"></div>
                <div style="width: 20px; height: 20px; border-bottom: 4px solid #10b981; border-left: 4px solid #10b981; position: absolute; bottom: -2px; left: -2px;"></div>
                <div style="width: 20px; height: 20px; border-bottom: 4px solid #10b981; border-right: 4px solid #10b981; position: absolute; bottom: -2px; right: -2px;"></div>
                
                <div class="scanner-line" style="width: 100%; height: 2px; background: #10b981; position: absolute; top: 0; box-shadow: 0 0 10px #10b981;"></div>
            </div>
            <p style="color: white; z-index: 10; opacity: 0.7;">Camera Interface Simulator</p>
        </div>

        <div class="divider mt-4 mb-4" style="text-align: center; color: #64748b; font-weight: 500;">
            <span style="background: white; padding: 0 10px; position: relative; z-index: 1;">OR</span>
            <div style="border-top: 1px solid #e2e8f0; margin-top: -10px; position: relative; z-index: 0;"></div>
        </div>

        <form action="/qr/validate.php" method="POST" id="manualTokenForm">
            <div class="form-group">
                <label for="token">Enter Token Manually</label>
                <div style="display: flex; gap: 10px;">
                    <input type="text" name="token" id="token" class="form-control" placeholder="Paste 32-character token here" required style="flex: 1; font-family: monospace;">
                    <button type="submit" class="btn btn-primary">Validate</button>
                </div>
            </div>
        </form>
    </div>
</main>

<style>
@keyframes scan {
    0% { top: 0; }
    50% { top: 100%; }
    100% { top: 0; }
}
.scanner-line {
    animation: scan 2s infinite linear;
}
</style>

<script>
// Logic to handle simulated scanner reading a QR code
// In a real app, you would use a library like html5-qrcode here.
// When scanned, it would redirect or post to validate.php:
// window.location.href = '/qr/validate.php?token=' + scannedToken;
</script>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
