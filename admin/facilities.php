<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

// Simple logic to add a new facility (optional extra feature for admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_facility'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $type = trim($_POST['type']);
    if ($name && $type) {
        Database::execute(
            "INSERT INTO facilities (name, address, type) VALUES (?, ?, ?)",
            [$name, $address, $type]
        );
    }
}

$facilities = Database::fetchAll("SELECT * FROM facilities ORDER BY name ASC");
?>
<main class="container">
    <div class="page-header d-flex justify-between align-items-center">
        <div>
            <h1>Health Facilities</h1>
            <p class="text-muted">Manage hospitals, clinics, and laboratories.</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('addFacilityForm').classList.toggle('d-none')">Add Facility</button>
    </div>

    <div id="addFacilityForm" class="card d-none mb-4" style="background: var(--surface-color-alt, #f8fafc);">
        <h3>Add New Facility</h3>
        <form method="POST" class="form-grid">
            <div class="form-group">
                <label>Facility Name</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g. Korle-Bu Teaching Hospital">
            </div>
            <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control" required>
                    <option value="hospital">Hospital</option>
                    <option value="clinic">Clinic</option>
                    <option value="laboratory">Laboratory</option>
                    <option value="pharmacy">Pharmacy</option>
                </select>
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label>Address / Location</label>
                <input type="text" name="address" class="form-control" placeholder="Accra, Ghana">
            </div>
            <div class="form-actions" style="grid-column: 1 / -1;">
                <button type="submit" name="add_facility" class="btn btn-primary">Save Facility</button>
            </div>
        </form>
    </div>

    <div class="card mt-4">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Address</th>
                        <th>Registered Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($facilities)): ?>
                        <tr><td colspan="5" class="text-center">No facilities found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($facilities as $f): ?>
                        <tr>
                            <td><?= htmlspecialchars($f['id']) ?></td>
                            <td><strong><?= htmlspecialchars($f['name']) ?></strong></td>
                            <td><span class="badge type-<?= htmlspecialchars(strtolower($f['type'])) ?>"><?= htmlspecialchars(ucfirst($f['type'])) ?></span></td>
                            <td><?= htmlspecialchars($f['address'] ?? 'N/A') ?></td>
                            <td><?= isset($f['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($f['created_at']))) : 'N/A' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
.d-none { display: none !important; }
.mb-4 { margin-bottom: 1.5rem; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem; }
.form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
.form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color, #cbd5e1); border-radius: 6px; }
.badge { padding: 0.25rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
.type-hospital { background: #e0e7ff; color: #4338ca; }
.type-clinic { background: #dcfce7; color: #15803d; }
.type-laboratory { background: #fae8ff; color: #a21caf; }
.type-pharmacy { background: #ffedd5; color: #c2410c; }
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
