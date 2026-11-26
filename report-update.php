<?php
require __DIR__ . '/includes/auth.php';
$user = require_login('staff');
$pdo  = db();

$reportId = (int) ($_GET['id'] ?? $_POST['report_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, l.area_name, u.full_name AS reporter, u.phone AS reporter_phone, st.full_name AS officer_name FROM reports r
     JOIN locations l ON l.location_id = r.location_id
     JOIN resident u ON u.resident_id = r.resident_id
     LEFT JOIN ncwsc_staff st ON st.staff_id = r.staff_id
     WHERE r.report_id = ?');
$stmt->execute([$reportId]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    die('<p>Report not found. <a href="NCWSC-report-queue.php">Back to the queue</a></p>');
}

// Only the officer the report is assigned to may change its status.
$isMine = ((int) ($report['staff_id'] ?? 0)) === $user['id'];

// The statuses a report may move to from each current status (forward only, never back).
$allowedNext = [
    'Reported'    => ['In Progress', 'Resolved'],
    'In Progress' => ['Resolved'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $newStatus = $_POST['new_status'] ?? '';
    $notes     = trim($_POST['notes'] ?? '');
    $oldStatus = $report['status'];

    if (!$isMine) {
        flash('danger', 'This report is not assigned to you. Only the assigned officer can update it.');
        redirect('report-update.php?id=' . $reportId);
    }
    if (!in_array($newStatus, $allowedNext[$oldStatus] ?? [], true)) {
        flash('danger', 'That status change is not allowed.');
        redirect('report-update.php?id=' . $reportId);
    }

    // New status + log entry + resident notification: saved together or not at all.
    $pdo->beginTransaction();
    try {
        $sql = ($newStatus === 'Resolved')
            ? 'UPDATE reports SET status = ?, date_resolved = NOW() WHERE report_id = ? AND status = ? AND staff_id = ?'
            : 'UPDATE reports SET status = ? WHERE report_id = ? AND status = ? AND staff_id = ?';
        $upd = $pdo->prepare($sql);
        $upd->execute([$newStatus, $reportId, $oldStatus, $user['id']]);
        if ($upd->rowCount() !== 1) {
            throw new RuntimeException('The report was changed by someone else.');
        }

        $pdo->prepare(
            'INSERT INTO status_logs (report_id, staff_id, old_status, new_status, notes)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$reportId, $user['id'], $oldStatus, $newStatus, $notes]);

        $message = 'Report ' . $report['report_number'] . ': status changed to ' . $newStatus . '.';
        if ($notes !== '') {
            $message .= ' ' . $notes;
        }
        $pdo->prepare('INSERT INTO notifications (recipient_id, report_id, message) VALUES (?, ?, ?)')
            ->execute([$report['resident_id'], $reportId, $message]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', 'Could not save the update. Please try again.');
        redirect('report-update.php?id=' . $reportId);
    }

    flash('success', 'Status updated to ' . $newStatus . '. The resident has been notified.');
    redirect('NCWSC-report-queue.php');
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
$options = $allowedNext[$report['status']] ?? [];

$pageTitle  = 'Katara Flow - Report Update';
$headerName = $user['name'];
$headerRole = ROLE_TABLES['staff']['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>

    <nav class="small text-muted mb-3"><a href="NCWSC-report-queue.php">Queue</a> &rsaquo; <strong><?php echo e($report['report_number']); ?></strong></nav>
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3">
          <div class="card-header bg-white fw-semibold">Report Information</div>
          <div class="card-body small">
            <dl class="row mb-0">
              <dt class="col-4 text-muted">Report #</dt><dd class="col-8"><code><?php echo e($report['report_number']); ?></code></dd>
              <dt class="col-4 text-muted">Current Status</dt><dd class="col-8"><span class="status-badge status-<?php echo e(status_class($report['status'])); ?>"><?php echo e($report['status']); ?></span></dd>
              <dt class="col-4 text-muted">Area</dt><dd class="col-8"><?php echo e($report['area_name']); ?><?php if ($report['landmark'] !== ''): ?> (<?php echo e($report['landmark']); ?>)<?php endif; ?></dd>
              <dt class="col-4 text-muted">Type</dt><dd class="col-8"><?php echo e($report['problem_type']); ?></dd>
              <dt class="col-4 text-muted">Description</dt><dd class="col-8"><?php echo e($report['description']); ?></dd>
              <dt class="col-4 text-muted">Reporter</dt><dd class="col-8"><?php echo e($report['reporter']); ?><br><span class="text-muted"><?php echo e($report['reporter_phone']); ?></span></dd>
              <dt class="col-4 text-muted">Assigned To</dt><dd class="col-8"><?php echo $report['officer_name'] !== null ? e($report['officer_name']) : '<span class="text-muted">Not assigned yet</span>'; ?></dd>
            </dl>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Update Status</div>
          <div class="card-body">
            <?php if ($isMine && $options): ?>
            <form action="report-update.php?id=<?php echo (int) $reportId; ?>" method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="report_id" value="<?php echo (int) $reportId; ?>">
              <div class="mb-3">
                <label class="form-label" for="new_status">New Status</label>
                <select class="form-select" id="new_status" name="new_status" required>
                  <?php foreach ($options as $opt): ?>
                  <option value="<?php echo e($opt); ?>"><?php echo e($opt); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label" for="notes">Notes (visible to resident)</label>
                <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
              </div>
              <button class="btn btn-kf" type="submit"><i class="bi bi-check2-circle"></i> Save Status Update</button>
            </form>
            <?php elseif (!$isMine): ?>
            <p class="mb-0 text-muted"><?php echo $report['officer_name'] !== null
                ? 'This report is assigned to ' . e($report['officer_name']) . '. Only the assigned officer can update it.'
                : 'This report has not been assigned yet. The office administrator assigns reports to NCWSC officers.'; ?></p>
            <?php else: ?>
            <p class="mb-0 text-muted">This report is resolved. No further updates are needed.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Status History</div>
          <div class="card-body">
            <div class="timeline">
              <?php foreach ($history as $h): ?>
              <div class="timeline-item">
                <div class="fw-semibold"><?php echo e($h['old_status'] ?? '—'); ?> &rarr; <?php echo e($h['new_status']); ?></div>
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
