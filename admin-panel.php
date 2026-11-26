<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('admin');
$pdo  = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // ---- Create an NCWSC staff account or an office administrator account ----
    if ($action === 'create_account') {
        $type     = $_POST['account_type'] ?? '';
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $problems = password_problems($password, [$fullName, $username, $email]);

        if (!in_array($type, ['staff', 'office'], true)) {
            flash('danger', 'Please choose the type of account.');
        } elseif ($fullName === '' || $username === '') {
            flash('danger', 'Full name and username are required.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please enter a valid email address.');
        } elseif ($problems) {
            flash('danger', 'Choose a stronger temporary password. ' . implode(' ', $problems));
        } elseif (username_exists($username)) {
            flash('danger', 'That username is already taken.');
        } else {
            $table = ROLE_TABLES[$type]['table'];
            try {
                // the new person must replace the temporary password at their first sign-in
                $pdo->prepare(
                    'INSERT INTO ' . $table . ' (admin_id, full_name, username, email, phone, password_hash, must_change_password)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                )->execute([$user['id'], $fullName, $username, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                flash('success', ucfirst(ROLE_TABLES[$type]['label']) . " account '" . $username . "' created.");
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {            // duplicate email
                    flash('danger', 'That username or email already exists.');
                } else {
                    throw $e;
                }
            }
        }
        redirect('admin-panel.php');
    }

    // ---- Reset a forgotten password ----
    if ($action === 'reset_password') {
        $username = trim($_POST['reset_username'] ?? '');
        $account  = $username !== '' ? find_account($username) : null;

        if (!$account) {
            flash('danger', 'No account was found with that username.');
        } elseif ($account['role'] === 'admin') {
            flash('danger', 'Administrator passwords are changed from the Change password page.');
        } else {
            $temp = generate_temp_password();
            $src  = ROLE_TABLES[$account['role']];
            $pdo->prepare(
                'UPDATE ' . $src['table'] . ' SET password_hash = ?, must_change_password = 1 WHERE ' . $src['id'] . ' = ?'
            )->execute([password_hash($temp, PASSWORD_DEFAULT), $account['id']]);
            flash('warning', "Temporary password for '" . $account['username'] . "': " . $temp
                . ' - give it to the person now. It is shown only once, and they must choose their own password when they next sign in.');
        }
        redirect('admin-panel.php');
    }

    redirect('admin-panel.php');
}

$stats = [
    'users'      => (int) $pdo->query(
        'SELECT (SELECT COUNT(*) FROM resident) + (SELECT COUNT(*) FROM ncwsc_staff) + (SELECT COUNT(*) FROM office_administrator)'
    )->fetchColumn(),
    'reports'    => (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn(),
    'unassigned' => (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE staff_id IS NULL AND status <> 'Resolved'")->fetchColumn(),
    'resolved'   => (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Resolved'")->fetchColumn(),
];

// Staff and office administrator accounts created by the administrator
$accounts = $pdo->query(
    "SELECT 'NCWSC staff' AS account_type, full_name, username, email, phone, created_at FROM ncwsc_staff
     UNION ALL
     SELECT 'Office administrator', full_name, username, email, phone, created_at FROM office_administrator
     ORDER BY created_at DESC")->fetchAll();

// Audit trail = every status change and every assignment: who made it and when (newest first).
$audit = $pdo->query(
    "SELECT s.changed_at AS happened_at, r.report_number,
            COALESCE(st.full_name, rs.full_name) AS actor_name,
            CASE WHEN s.staff_id IS NULL THEN 'resident' ELSE 'staff' END AS actor_role,
            'Status' AS kind, s.old_status AS from_value, s.new_status AS to_value, s.notes AS notes
     FROM status_logs s
     JOIN reports r ON r.report_id = s.report_id
     JOIN resident rs ON rs.resident_id = r.resident_id
     LEFT JOIN ncwsc_staff st ON st.staff_id = s.staff_id
     UNION ALL
     SELECT a.assigned_at, r.report_number, oa.full_name, 'office administrator',
            'Assignment', NULL, st.full_name, a.note
     FROM assignments a
     JOIN reports r ON r.report_id = a.report_id
     JOIN office_administrator oa ON oa.office_admin_id = a.office_admin_id
     JOIN ncwsc_staff st ON st.staff_id = a.staff_id
     ORDER BY happened_at DESC
     LIMIT 50")->fetchAll();

$pageTitle  = 'Katara Flow - Administrator Panel';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['admin']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>

    <div class="d-flex justify-content-between mb-3">
      <div>
        <h5 class="mb-0">Administrator Panel</h5>
        <small class="text-muted">Manage accounts and passwords, and review the system overview</small>
      </div>
      <a class="btn btn-kf btn-sm align-self-start" href="#create-account"><i class="bi bi-person-plus"></i> Create Account</a>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-md-3"><div class="card stat-card p-3"><div class="small text-muted">Total Users</div><div class="fs-3 fw-bold"><?php echo $stats['users']; ?></div></div></div>
      <div class="col-md-3"><div class="card stat-card p-3"><div class="small text-muted">Total Reports</div><div class="fs-3 fw-bold"><?php echo $stats['reports']; ?></div></div></div>
      <div class="col-md-3"><div class="card stat-card p-3"><div class="small text-muted">Unassigned</div><div class="fs-3 fw-bold text-warning"><?php echo $stats['unassigned']; ?></div></div></div>
      <div class="col-md-3"><div class="card stat-card p-3"><div class="small text-muted">Resolved</div><div class="fs-3 fw-bold text-success"><?php echo $stats['resolved']; ?></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white d-flex justify-content-between">
        <span class="fw-semibold">NCWSC Staff and Office Administrator Accounts</span>
        <a class="btn btn-sm btn-outline-kf" href="#audit-trail">View Audit Trail</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Type</th><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Created</th></tr></thead>
          <tbody>
            <?php foreach ($accounts as $a): ?>
            <tr>
              <td><span class="badge bg-light text-dark"><?php echo e($a['account_type']); ?></span></td>
              <td><?php echo e($a['full_name']); ?></td>
              <td><code><?php echo e($a['username']); ?></code></td>
              <td><?php echo e($a['email']); ?></td>
              <td><?php echo e($a['phone']); ?></td>
              <td class="small text-muted"><?php echo e(substr($a['created_at'], 0, 10)); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$accounts): ?>
            <tr><td colspan="6" class="text-center text-muted py-3">No accounts yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="row g-4 mb-4">
      <div class="col-lg-7" id="create-account">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-semibold"><i class="bi bi-person-plus"></i> Create Account</div>
          <div class="card-body">
            <form action="admin-panel.php" method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="create_account">
              <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="account_type">Account type</label>
                  <select class="form-select" id="account_type" name="account_type" required>
                    <option value="">Choose a type</option>
                    <option value="staff">NCWSC staff</option>
                    <option value="office">Office administrator</option>
                  </select></div>
                <div class="col-md-6"><label class="form-label" for="full_name">Full name</label>
                  <input class="form-control" id="full_name" name="full_name" required></div>
                <div class="col-md-6"><label class="form-label" for="username">Username</label>
                  <input class="form-control" id="username" name="username" required></div>
                <div class="col-md-6"><label class="form-label" for="email">Email</label>
                  <input class="form-control" id="email" name="email" type="email" required></div>
                <div class="col-md-6"><label class="form-label" for="phone">Phone</label>
                  <input class="form-control" id="phone" name="phone" type="tel"></div>
                <div class="col-md-6"><label class="form-label" for="password">Temporary password</label>
                  <input class="form-control" id="password" name="password" type="password" data-password-check required></div>
              </div>
              <p class="small text-muted mt-2 mb-0">The person must replace the temporary password when they first sign in.</p>
              <button class="btn btn-kf mt-3" type="submit">Create Account</button>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white fw-semibold"><i class="bi bi-key"></i> Reset a Password</div>
          <div class="card-body">
            <p class="small text-muted">For a resident, staff member or office administrator who has forgotten their password. A temporary password is generated and shown once.</p>
            <form action="admin-panel.php" method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="reset_password">
              <label class="form-label" for="reset_username">Username</label>
              <input class="form-control" id="reset_username" name="reset_username" required>
              <button class="btn btn-kf mt-3" type="submit">Reset Password</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm" id="audit-trail">
      <div class="card-header bg-white fw-semibold">Audit Trail <span class="text-muted small fw-normal">(latest 50 status changes and assignments)</span></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead><tr><th>When</th><th>Report #</th><th>Done by</th><th>Action</th><th>Notes</th></tr></thead>
          <tbody>
            <?php foreach ($audit as $a): ?>
            <tr>
              <td class="small text-muted"><?php echo e($a['happened_at']); ?></td>
              <td><code><?php echo e($a['report_number']); ?></code></td>
              <td><?php echo e($a['actor_name']); ?> <span class="badge bg-light text-dark"><?php echo e($a['actor_role']); ?></span></td>
              <td><?php if ($a['kind'] === 'Assignment'): ?>Assigned to <?php echo e($a['to_value']); ?><?php else: ?><?php echo e($a['from_value'] ?? '—'); ?> &rarr; <?php echo e($a['to_value']); ?><?php endif; ?></td>
              <td class="small"><?php echo e($a['notes']); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$audit): ?>
            <tr><td colspan="5" class="text-center text-muted py-3">No activity yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php
$pageScripts = ['js/password.js'];
require __DIR__ . '/includes/footer.php';
?>
