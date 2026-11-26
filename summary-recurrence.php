<?php
require __DIR__ . '/includes/auth.php';
$user = require_login(['staff', 'office']);
$pdo  = db();

// One row per area: total reports, resolved, and still open (the recurrence hotspots).
$areas = $pdo->query(
    "SELECT l.area_name,
            COUNT(r.report_id)           AS total,
            SUM(r.status = 'Resolved')   AS resolved,
            SUM(r.status <> 'Resolved')  AS open_count
     FROM locations l
     JOIN reports r ON r.location_id = l.location_id
     GROUP BY l.location_id, l.area_name
     ORDER BY total DESC, l.area_name")->fetchAll();

$recent = $pdo->query(
    'SELECT r.report_number, r.status, l.area_name, u.full_name AS reporter FROM reports r
     JOIN locations l ON l.location_id = r.location_id
     JOIN resident u ON u.resident_id = r.resident_id
     ORDER BY r.date_reported DESC, r.report_id DESC
     LIMIT 5')->fetchAll();

$pageTitle  = 'Katara Flow - Summary and Recurrence';
$headerName = $user['name'];
$headerRole = ROLE_TABLES[$user['role']]['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between mb-3">
      <div>
        <h5 class="mb-0">Summary &amp; Recurrence</h5>
        <small class="text-muted">Identify hotspot areas for proactive maintenance</small>
      </div>
      <a class="btn btn-outline-kf btn-sm" href="<?php echo e(home_for_role($user['role'])); ?>">Back to Queue</a>
    </div>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Reports by Area (Recurrence Hotspots)</div>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr><th>Area</th><th class="text-end">Total</th><th class="text-end">Resolved</th><th class="text-end">Open</th></tr>
              </thead>
              <tbody>
                <?php foreach ($areas as $a): ?>
                <tr>
                  <td><?php echo e($a['area_name']); ?></td>
                  <td class="text-end fw-semibold"><?php echo (int) $a['total']; ?></td>
                  <td class="text-end text-success"><?php echo (int) $a['resolved']; ?></td>
                  <td class="text-end text-warning"><?php echo (int) $a['open_count']; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$areas): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No reports yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Recent Reports</div>
          <ul class="list-group list-group-flush">
            <?php foreach ($recent as $r): ?>
            <li class="list-group-item d-flex justify-content-between">
              <div><div class="fw-semibold small"><?php echo e($r['report_number']); ?></div><div class="small text-muted"><?php echo e($r['area_name']); ?> &middot; <?php echo e($r['reporter']); ?></div></div>
              <span class="status-badge status-<?php echo e(status_class($r['status'])); ?>"><?php echo e($r['status']); ?></span>
            </li>
            <?php endforeach; ?>
            <?php if (!$recent): ?>
            <li class="list-group-item small text-muted">No reports yet.</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
