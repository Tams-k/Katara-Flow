<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('office');
$pdo  = db();

$allowedTypes = ['Blocked Drain', 'Flooding', 'Overflowing Manhole', 'Collapsed Culvert', 'Other'];

// Filters (all optional)
$scope = $_GET['scope'] ?? 'unassigned';
if (!in_array($scope, ['unassigned', 'assigned', 'all'], true)) {
    $scope = 'unassigned';
}
$areaId = (int) ($_GET['area'] ?? 0);
$type   = $_GET['type'] ?? '';
if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}
$search = trim($_GET['q'] ?? '');

$where  = [];
$params = [];
if ($scope === 'unassigned') {
    $where[] = "r.staff_id IS NULL AND r.status <> 'Resolved'";
} elseif ($scope === 'assigned') {
    $where[] = "r.staff_id IS NOT NULL AND r.status <> 'Resolved'";
}
if ($areaId > 0) {
    $where[] = 'r.location_id = ?';
    $params[] = $areaId;
}
if ($type !== '') {
    $where[] = 'r.problem_type = ?';
    $params[] = $type;
}
if ($search !== '') {
    $where[] = 'r.report_number LIKE ?';
    $params[] = '%' . $search . '%';
}

$sql = 'SELECT r.*, l.area_name, u.full_name AS reporter, st.full_name AS officer
        FROM reports r
        JOIN locations l ON l.location_id = r.location_id
        JOIN resident u ON u.resident_id = r.resident_id
        LEFT JOIN ncwsc_staff st ON st.staff_id = r.staff_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY r.date_reported ASC, r.report_id ASC';        // oldest first, so nothing waits unseen
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$counts = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(staff_id IS NULL AND status <> 'Resolved'), 0)     AS unassigned,
            COALESCE(SUM(staff_id IS NOT NULL AND status <> 'Resolved'), 0) AS assigned,
            COALESCE(SUM(status = 'Resolved'), 0)                           AS resolved
     FROM reports")->fetch();

// Officers with the number of reports each one is still working on (to share the work fairly)
$officers = $pdo->query(
    "SELECT s.staff_id, s.full_name, COUNT(r.report_id) AS open_count
     FROM ncwsc_staff s
     LEFT JOIN reports r ON r.staff_id = s.staff_id AND r.status <> 'Resolved'
     GROUP BY s.staff_id, s.full_name
     ORDER BY open_count ASC, s.full_name ASC")->fetchAll();

$locations = $pdo->query('SELECT * FROM locations ORDER BY area_name')->fetchAll();

$pageTitle  = 'Katara Flow - Assign Reports';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['office']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h5 class="mb-0">Assign Reports</h5>
        <small class="text-muted">Give each report to an NCWSC officer. Only the assigned officer can update it.</small>
      </div>
      <a class="btn btn-outline-kf btn-sm" href="summary-recurrence.php">Summary &amp; Recurrence</a>
    </div>

    <div class="row g-2 mb-4">
      <div class="col-3"><div class="card p-3 border-warning"><div class="small text-muted">Unassigned</div><div class="fs-4 fw-bold text-warning"><?php echo (int) $counts['unassigned']; ?></div></div></div>
      <div class="col-3"><div class="card p-3 border-primary"><div class="small text-muted">Assigned (open)</div><div class="fs-4 fw-bold text-primary"><?php echo (int) $counts['assigned']; ?></div></div></div>
      <div class="col-3"><div class="card p-3 border-success"><div class="small text-muted">Resolved</div><div class="fs-4 fw-bold text-success"><?php echo (int) $counts['resolved']; ?></div></div></div>
      <div class="col-3"><div class="card stat-card p-3"><div class="small text-muted">All reports</div><div class="fs-4 fw-bold"><?php echo (int) $counts['total']; ?></div></div></div>
    </div>

    <?php if (!$officers): ?>
    <div class="alert alert-warning">There are no NCWSC staff accounts yet. Ask the system administrator to create them.</div>
    <?php endif; ?>

    <form class="card border-0 shadow-sm p-3 mb-3" method="get" action="office-queue.php">
      <div class="row g-2 align-items-end">
        <div class="col-md-2">
          <label class="form-label" for="scope">Show</label>
          <select class="form-select form-select-sm" id="scope" name="scope">
            <option value="unassigned"<?php echo $scope === 'unassigned' ? ' selected' : ''; ?>>Unassigned</option>
            <option value="assigned"<?php echo $scope === 'assigned' ? ' selected' : ''; ?>>Assigned (open)</option>
            <option value="all"<?php echo $scope === 'all' ? ' selected' : ''; ?>>All reports</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="area">Area</label>
          <select class="form-select form-select-sm" id="area" name="area">
            <option value="0">All areas</option>
            <?php foreach ($locations as $loc): ?>
            <option value="<?php echo (int) $loc['location_id']; ?>"<?php echo $areaId === (int) $loc['location_id'] ? ' selected' : ''; ?>><?php echo e($loc['area_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="type">Problem type</label>
          <select class="form-select form-select-sm" id="type" name="type">
            <option value="">All types</option>
            <?php foreach ($allowedTypes as $t): ?>
            <option<?php echo $type === $t ? ' selected' : ''; ?>><?php echo e($t); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="q">Report number</label>
          <input class="form-control form-control-sm" id="q" name="q" value="<?php echo e($search); ?>" placeholder="KF-...">
        </div>
        <div class="col-md-2 d-flex gap-1">
          <button class="btn btn-sm btn-kf" type="submit">Filter</button>
          <a class="btn btn-sm btn-outline-secondary" href="office-queue.php">Clear</a>
        </div>
      </div>
    </form>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead>
            <tr><th>Report #</th><th>Area</th><th>Type</th><th>Reporter</th><th>Submitted</th><th>Status</th><th>Assigned to</th><th>Assign</th></tr>
          </thead>
          <tbody>
            <?php foreach ($reports as $r): ?>
            <tr>
              <td><code><?php echo e($r['report_number']); ?></code></td>
              <td><?php echo e($r['area_name']); ?><?php if ($r['landmark'] !== ''): ?><br><small class="text-muted"><?php echo e($r['landmark']); ?></small><?php endif; ?></td>
              <td><?php echo e($r['problem_type']); ?></td>
              <td><?php echo e($r['reporter']); ?></td>
              <td class="small text-muted"><?php echo e(substr($r['date_reported'], 0, 10)); ?></td>
              <td><span class="status-badge status-<?php echo e(status_class($r['status'])); ?>"><?php echo e($r['status']); ?></span></td>
              <td><?php echo $r['officer'] !== null ? e($r['officer']) : '<span class="text-muted">Not assigned</span>'; ?></td>
              <td>
                <?php if ($r['status'] === 'Resolved'): ?>
                <span class="small text-muted">Closed</span>
                <?php elseif ($officers): ?>
                <form action="assign-report.php" method="post" class="d-flex gap-1 align-items-center">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="report_id" value="<?php echo (int) $r['report_id']; ?>">
                  <select class="form-select form-select-sm" name="staff_id" required>
                    <option value="">Choose officer</option>
                    <?php foreach ($officers as $o): ?>
                    <option value="<?php echo (int) $o['staff_id']; ?>"<?php echo ((int) $r['staff_id'] === (int) $o['staff_id']) ? ' selected' : ''; ?>><?php echo e($o['full_name']); ?> (<?php echo (int) $o['open_count']; ?> open)</option>
                    <?php endforeach; ?>
                  </select>
                  <input class="form-control form-control-sm" name="note" placeholder="Note (optional)" maxlength="200">
                  <button class="btn btn-sm btn-kf" type="submit"><?php echo $r['staff_id'] === null ? 'Assign' : 'Reassign'; ?></button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$reports): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">No reports match this view.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
