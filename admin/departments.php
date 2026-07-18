<?php
require_once __DIR__ . '/../views/layouts/header.php';
$user = current_user();

if (!$user || $user['role'] !== 'admin') {
    echo "<main class='container'><div class='alert alert-danger'>Unauthorized access.</div></main>";
    require_once __DIR__ . '/../views/layouts/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    if ($name) {
        Database::execute(
            "INSERT INTO departments (name, description) VALUES (?, ?)",
            [$name, $description]
        );
    }
}

$departments = Database::fetchAll("SELECT * FROM departments ORDER BY name ASC");
?>
<main class="container">
    <div class="page-header d-flex justify-between align-items-center">
        <div>
            <h1>Departments</h1>
            <p class="text-muted">Manage medical and administrative departments.</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('addDeptForm').classList.toggle('d-none')">Add Department</button>
    </div>

    <div id="addDeptForm" class="card d-none mb-4" style="background: var(--surface-color-alt, #f8fafc);">
        <h3>Add New Department</h3>
        <form method="POST" style="margin-top: 1rem;">
            <div class="form-group mb-2">
                <label>Department Name</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g. Cardiology">
            </div>
            <div class="form-group mb-2">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Brief description of the department..."></textarea>
            </div>
            <button type="submit" name="add_department" class="btn btn-primary mt-2">Save Department</button>
        </form>
    </div>

    <div class="card mt-4">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr><td colspan="4" class="text-center">No departments found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($departments as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['id']) ?></td>
                            <td><strong><?= htmlspecialchars($d['name']) ?></strong></td>
                            <td><?= htmlspecialchars($d['description'] ?? 'N/A') ?></td>
                            <td><?= isset($d['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($d['created_at']))) : 'N/A' ?></td>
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
.mb-2 { margin-bottom: 0.5rem; }
.mb-4 { margin-bottom: 1.5rem; }
.mt-2 { margin-top: 0.5rem; }
.form-group label { display: block; margin-bottom: 0.25rem; font-weight: 500; }
.form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color, #cbd5e1); border-radius: 6px; }
</style>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
