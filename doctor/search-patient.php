<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(ROLE_DOCTOR);

$user = current_user();
$pageTitle = 'Search Patient';

$search = trim($_GET['q'] ?? '');
$results = [];

if ($search !== '') {
    $search_term = "%{$search}%";
    $results = Database::fetchAll(
        'SELECT p.id as patient_id, u.medipass_id, u.first_name, u.last_name, p.date_of_birth, p.gender 
         FROM patients p
         JOIN users u ON p.user_id = u.id
         WHERE u.medipass_id LIKE ? OR CONCAT(u.first_name, " ", u.last_name) LIKE ?',
        [$search_term, $search_term]
    );
    audit_log('PATIENT_SEARCH', $user['id'], null, 'search_query', null, 'info', ['query' => $search]);
}

require_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Find Patient</h1>
        <p class="page-subtitle">Search by MediPass ID or Name.</p>
    </div>
</div>

<div class="card" style="margin-bottom: var(--space-xl);">
    <div class="card-body">
        <form action="" method="GET" class="form-row cols-2" style="align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" for="q">Search Query</label>
                <div class="input-group">
                    <i data-lucide="search" class="input-icon"></i>
                    <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="e.g. MED-PT-000123 or John Doe" required>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <button type="submit" class="btn btn-primary btn-lg">Search</button>
            </div>
        </form>
    </div>
</div>

<?php if ($search !== ''): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Search Results (<?= count($results) ?>)</h2>
        </div>
        <div class="card-body">
            <?php if (empty($results)): ?>
                <p style="color: var(--text-muted)">No patients found matching "<?= e($search) ?>".</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>MediPass ID</th>
                                <th>Name</th>
                                <th>Date of Birth</th>
                                <th>Gender</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $res): ?>
                            <tr>
                                <td><?= e($res['medipass_id']) ?></td>
                                <td><strong><?= e($res['first_name'] . ' ' . $res['last_name']) ?></strong></td>
                                <td><?= e(format_date($res['date_of_birth'])) ?> (<?= calculate_age($res['date_of_birth']) ?> yrs)</td>
                                <td style="text-transform: capitalize;"><?= e($res['gender']) ?></td>
                                <td>
                                    <a href="patient-view.php?patient_id=<?= e($res['patient_id']) ?>" class="btn btn-sm btn-secondary">
                                        View File
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../views/layouts/footer.php'; ?>
