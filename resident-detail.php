<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('resident');
$pdo  = db();

$reportId = (int) ($_GET['id'] ?? 0);

// "AND r.resident_id = ?" means a resident can only open their OWN reports.
$stmt = $pdo->prepare(
    'SELECT r.*, l.area_name, u.full_name, st.full_name AS officer_name FROM reports r
     JOIN locations l ON l.location_id = r.location_id
     JOIN resident u ON u.resident_id = r.resident_id
     LEFT JOIN ncwsc_staff st ON st.staff_id = r.staff_id
     WHERE r.report_id = ? AND r.resident_id = ?');
$stmt->execute([$reportId, $user['id']]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    die('<p>Report not found. <a href="resident-dashboard.php">Back to your dashboard</a></p>');
}

$stmt = $pdo->prepare(
    'SELECT s.*, COALESCE(st.full_name, rs.full_name) AS changed_by_name
     FROM status_logs s
     JOIN reports r ON r.report_id = s.report_id
     JOIN resident rs ON rs.resident_id = r.resident_id
     LEFT JOIN ncwsc_staff st ON st.staff_id = s.staff_id
     WHERE s.report_id = ?
     ORDER BY s.changed_at DESC, s.log_id DESC');
$stmt->execute([$reportId]);
$history = $stmt->fetchAll();
$lastUpdated = $history ? $history[0]['changed_at'] : $report['date_reported'];

$pageTitle  = 'Katara Flow - Report Detail';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['resident']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <nav class="small text-muted mb-3"><a href="resident-dashboard.php">Dashboard</a> &rsaquo; <strong><?php echo e($report['report_number']); ?></strong></nav>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white d-flex justify-content-between">
            <span class="fw-semibold">Report Details</span>
            <span class="status-badge status-<?php echo e(status_class($report['status'])); ?>"><?php echo e($report['status']); ?></span>
          </div>
          <div class="card-body">
            <dl class="row mb-0 small">
              <dt class="col-sm-4 text-muted">Report Number</dt><dd class="col-sm-8"><code><?php echo e($report['report_number']); ?></code></dd>
              <dt class="col-sm-4 text-muted">Reported By</dt><dd class="col-sm-8"><?php echo e($report['full_name']); ?></dd>
              <dt class="col-sm-4 text-muted">Area</dt><dd class="col-sm-8"><?php echo e($report['area_name']); ?></dd>
              <dt class="col-sm-4 text-muted">Landmark</dt><dd class="col-sm-8"><?php echo e($report['landmark'] !== '' ? $report['landmark'] : '—'); ?></dd>
              <dt class="col-sm-4 text-muted">Problem Type</dt><dd class="col-sm-8"><?php echo e($report['problem_type']); ?></dd>
              <dt class="col-sm-4 text-muted">Description</dt><dd class="col-sm-8"><?php echo e($report['description']); ?></dd>
              <dt class="col-sm-4 text-muted">Assigned To</dt><dd class="col-sm-8"><?php echo $report['officer_name'] !== null ? e($report['officer_name']) : 'Not assigned yet'; ?></dd>
              <dt class="col-sm-4 text-muted">Submitted</dt><dd class="col-sm-8"><?php echo e($report['date_reported']); ?></dd>
              <dt class="col-sm-4 text-muted">Last Updated</dt><dd class="col-sm-8"><?php echo e($lastUpdated); ?></dd>
            </dl>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Status History</div>
          <div class="card-body">
            <div class="timeline">
              <?php foreach ($history as $h): ?>
              <div class="timeline-item">
                <div class="fw-semibold"><?php echo e($h['new_status']); ?></div>
                <div class="small text-muted"><?php echo e($h['changed_at']); ?> &middot; <?php echo e($h['changed_by_name']); ?></div>
                <?php if ($h['notes'] !== ''): ?><div class="small"><?php echo e($h['notes']); ?></div><?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
