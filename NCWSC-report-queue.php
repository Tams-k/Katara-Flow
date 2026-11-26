<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('staff');
$pdo  = db();

$allowedTypes = ['Blocked Drain', 'Flooding', 'Overflowing Manhole', 'Collapsed Culvert', 'Other'];

// Filters (all optional). By default a staff member sees the reports assigned to them.
$scope  = (($_GET['scope'] ?? 'mine') === 'all') ? 'all' : 'mine';
$status = $_GET['status'] ?? '';
if (!in_array($status, ['Reported', 'In Progress', 'Resolved'], true)) {
    $status = '';
}
$areaId = (int) ($_GET['area'] ?? 0);
$type   = $_GET['type'] ?? '';
if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}
$search = trim($_GET['q'] ?? '');

// Counters follow the scope only (mine / all)
$scopeWhere  = $scope === 'mine' ? ' WHERE r.staff_id = ?' : '';
$scopeParams = $scope === 'mine' ? [$user['id']] : [];
$stmt = $pdo->prepare('SELECT r.status, COUNT(*) AS n FROM reports r' . $scopeWhere . ' GROUP BY r.status');
$stmt->execute($scopeParams);
$counts = ['All' => 0, 'Reported' => 0, 'In Progress' => 0, 'Resolved' => 0];
foreach ($stmt->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['n'];
    $counts['All'] += (int) $row['n'];
}

// The list follows every filter
$where  = $scope === 'mine' ? ['r.staff_id = ?'] : [];
$params = $scopeParams;
if ($status !== '') {
    $where[] = 'r.status = ?';
    $params[] = $status;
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
     . ' ORDER BY r.date_reported DESC, r.report_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$locations = $pdo->query('SELECT * FROM locations ORDER BY area_name')->fetchAll();

$pageTitle  = 'Katara Flow - NCWSC Reports Queue';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['staff']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h5 class="mb-0">NCWSC Reports Queue</h5>
        <small class="text-muted">Reports are assigned to you by the office administrator</small>
      </div>
      <a class="btn btn-outline-kf btn-sm" href="summary-recurrence.php">Summary &amp; Recurrence</a>
    </div>

    <div class="row g-2 mb-4">
      <div class="col-3"><div class="card stat-card p-3"><div class="small text-muted">All</div><div class="fs-4 fw-bold"><?php echo $counts['All']; ?></div></div></div>
      <div class="col-3"><div class="card p-3 border-warning"><div class="small text-muted">Reported</div><div class="fs-4 fw-bold text-warning"><?php echo $counts['Reported']; ?></div></div></div>
      <div class="col-3"><div class="card p-3 border-primary"><div class="small text-muted">In Progress</div><div class="fs-4 fw-bold text-primary"><?php echo $counts['In Progress']; ?></div></div></div>
      <div class="col-3"><div class="card p-3 border-success"><div class="small text-muted">Resolved</div><div class="fs-4 fw-bold text-success"><?php echo $counts['Resolved']; ?></div></div></div>
    </div>

    <form class="card border-0 shadow-sm p-3 mb-3" method="get" action="NCWSC-report-queue.php">
      <div class="row g-2 align-items-end">
        <div class="col-md-2">
          <label class="form-label" for="scope">Show</label>
          <select class="form-select form-select-sm" id="scope" name="scope">
            <option value="mine"<?php echo $scope === 'mine' ? ' selected' : ''; ?>>Assigned to me</option>
            <option value="all"<?php echo $scope === 'all' ? ' selected' : ''; ?>>All reports</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="status">Status</label>
          <select class="form-select form-select-sm" id="status" name="status">
            <option value="">Any status</option>
            <?php foreach (['Reported', 'In Progress', 'Resolved'] as $s): ?>
            <option<?php echo $status === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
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
        <div class="col-md-3">
          <label class="form-label" for="q">Report number</label>
          <div class="d-flex gap-1">
            <input class="form-control form-control-sm" id="q" name="q" value="<?php echo e($search); ?>" placeholder="KF-...">
            <button class="btn btn-sm btn-kf" type="submit">Filter</button>
            <a class="btn btn-sm btn-outline-secondary" href="NCWSC-report-queue.php">Clear</a>
          </div>
        </div>
      </div>
    </form>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead>
            <tr>
              <th>Report #</th><th>Area</th><th>Type</th><th>Reporter</th><th>Assigned to</th><th>Status</th><th>Submitted</th><th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reports as $r): ?>
            <?php $mine = ((int) ($r['staff_id'] ?? 0)) === $user['id']; ?>
            <tr>
              <td><code><?php echo e($r['report_number']); ?></code></td>
              <td><?php echo e($r['area_name']); ?><?php if ($r['landmark'] !== ''): ?><br><small class="text-muted"><?php echo e($r['landmark']); ?></small><?php endif; ?></td>
              <td><?php echo e($r['problem_type']); ?></td>
              <td><?php echo e($r['reporter']); ?></td>
              <td><?php echo $r['officer'] !== null ? e($r['officer']) : '<span class="text-muted">Not assigned</span>'; ?></td>
              <td><span class="status-badge status-<?php echo e(status_class($r['status'])); ?>"><?php echo e($r['status']); ?></span></td>
              <td class="small text-muted"><?php echo e(substr($r['date_reported'], 0, 10)); ?></td>
              <td>
                <?php if ($mine && $r['status'] !== 'Resolved'): ?>
                <a class="btn btn-sm btn-kf" href="report-update.php?id=<?php echo (int) $r['report_id']; ?>">Update</a>
                <?php else: ?>
                <a class="btn btn-sm btn-outline-kf" href="report-update.php?id=<?php echo (int) $r['report_id']; ?>">View</a>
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
