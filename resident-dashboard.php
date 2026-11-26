<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('resident');
$pdo  = db();

$stmt = $pdo->prepare(
    'SELECT r.*, l.area_name FROM reports r
     JOIN locations l ON l.location_id = r.location_id
     WHERE r.resident_id = ?
     ORDER BY r.date_reported DESC, r.report_id DESC');
$stmt->execute([$user['id']]);
$reports = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT n.*, rep.report_number FROM notifications n
     JOIN reports rep ON rep.report_id = n.report_id
     WHERE n.recipient_id = ?
     ORDER BY n.created_at DESC, n.notification_id DESC');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$locations = $pdo->query('SELECT * FROM locations ORDER BY area_name')->fetchAll();

// Count the unread ones for the "new" badge, then mark them as read for next time.
$unread = 0;
foreach ($notifications as $n) {
    if ((int) $n['is_read'] === 0) {
        $unread++;
    }
}
if ($unread > 0) {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_id = ?')->execute([$user['id']]);
}

$pageTitle  = 'Katara Flow - Resident Dashboard';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['resident']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h5 class="mb-0">My Reports</h5>
        <small class="text-muted">Track the status of your drainage reports</small>
      </div>
      <button class="btn btn-kf btn-sm" id="toggle-report-form" type="button" aria-expanded="false" aria-controls="report-form-panel"><i class="bi bi-plus-lg"></i> Submit New Report</button>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-none" id="report-form-panel">
      <div class="card-header bg-white fw-semibold">
        <i class="bi bi-geo-alt"></i> Submit Drainage Report
      </div>
      <div class="card-body">
        <p class="text-muted small mb-4">Provide the location and details of the drainage problem.</p>
        <form id="report-form" action="submit-report.php" method="post">
          <?php echo csrf_field(); ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="report-area">Area / Neighbourhood *</label>
              <select class="form-select" id="report-area" name="location_id" required>
                <option value="">Select your area</option>
                <?php foreach ($locations as $loc): ?>
                <option value="<?php echo e($loc['location_id']); ?>"><?php echo e($loc['area_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="report-landmark">Nearest Landmark</label>
              <input class="form-control" id="report-landmark" name="landmark" maxlength="255">
            </div>
            <div class="col-12">
              <label class="form-label" for="report-type">Problem Type *</label>
              <select class="form-select" id="report-type" name="type" required>
                <option value="">Select a problem type</option>
                <option>Blocked Drain</option>
                <option>Flooding</option>
                <option>Overflowing Manhole</option>
                <option>Collapsed Culvert</option>
                <option>Other</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="report-description">Description *</label>
              <textarea class="form-control" id="report-description" name="description" rows="3" required></textarea>
            </div>
          </div>
          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-kf" type="submit">Submit Report</button>
            <button class="btn btn-outline-secondary" id="cancel-report" type="button">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Your Drainage Reports <span class="badge bg-secondary float-end"><?php echo count($reports); ?></span></div>
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
              <thead>
                <tr><th>Report #</th><th>Area</th><th>Type</th><th>Status</th><th>Submitted</th><th></th></tr>
              </thead>
              <tbody>
                <?php foreach ($reports as $r): ?>
                <tr>
                  <td><code><?php echo e($r['report_number']); ?></code></td>
                  <td><?php echo e($r['area_name']); ?><?php if ($r['landmark'] !== ''): ?><br><small class="text-muted"><?php echo e($r['landmark']); ?></small><?php endif; ?></td>
                  <td><?php echo e($r['problem_type']); ?></td>
                  <td><span class="status-badge status-<?php echo e(status_class($r['status'])); ?>"><?php echo e($r['status']); ?></span></td>
                  <td class="small text-muted"><?php echo e(substr($r['date_reported'], 0, 10)); ?></td>
                  <td><a class="btn btn-sm btn-outline-kf" href="resident-detail.php?id=<?php echo (int) $r['report_id']; ?>">View</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">You have not submitted any reports yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-bell"></i> Notifications
            <?php if ($unread > 0): ?><span class="badge bg-danger"><?php echo $unread; ?> new</span><?php endif; ?>
          </div>
          <ul class="list-group list-group-flush">
            <?php foreach ($notifications as $i => $n): ?>
            <li class="list-group-item<?php echo $i < $unread ? ' bg-light' : ''; ?>">
              <div class="small text-muted"><?php echo e(substr($n['created_at'], 0, 10)); ?> &middot; <?php echo e($n['report_number']); ?></div>
              <div class="small"><?php echo e($n['message']); ?></div>
            </li>
            <?php endforeach; ?>
            <?php if (!$notifications): ?>
            <li class="list-group-item small text-muted">No notifications yet.</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
<?php
$pageScripts = ['js/main.js'];
require __DIR__ . '/includes/footer.php';
?>
