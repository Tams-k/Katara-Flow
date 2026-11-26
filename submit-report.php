<?php
// Receives the "Submit Drainage Report" form. It shows no page: it saves and redirects.
require __DIR__ . '/includes/auth.php';
$user = require_login('resident');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('resident-dashboard.php');
}
csrf_check();

$allowedTypes = ['Blocked Drain', 'Flooding', 'Overflowing Manhole', 'Collapsed Culvert', 'Other'];

$locationId  = (int) ($_POST['location_id'] ?? 0);
$landmark    = trim($_POST['landmark'] ?? '');
$problemType = $_POST['type'] ?? '';
$description = trim($_POST['description'] ?? '');

$pdo = db();

$check = $pdo->prepare('SELECT COUNT(*) FROM locations WHERE location_id = ?');
$check->execute([$locationId]);

if ((int) $check->fetchColumn() === 0) {
    flash('danger', 'Please choose a valid area.');
    redirect('resident-dashboard.php');
}
if (!in_array($problemType, $allowedTypes, true)) {
    flash('danger', 'Please choose a problem type.');
    redirect('resident-dashboard.php');
}
if ($description === '') {
    flash('danger', 'Please describe the problem.');
    redirect('resident-dashboard.php');
}

$reportNumber = 'KF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

// The report, its first status-log entry and the notification are saved together or not at all.
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'INSERT INTO reports (report_number, resident_id, location_id, landmark, problem_type, description)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$reportNumber, $user['id'], $locationId, $landmark, $problemType, $description]);
    $reportId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO status_logs (report_id, staff_id, old_status, new_status, notes)
         VALUES (?, NULL, NULL, 'Reported', 'Report submitted by resident')"
    )->execute([$reportId]);

    $pdo->prepare('INSERT INTO notifications (recipient_id, report_id, message) VALUES (?, ?, ?)')
        ->execute([$user['id'], $reportId, 'Report ' . $reportNumber . ' received. Status: Reported.']);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('danger', 'Could not save your report. Please try again.');
    redirect('resident-dashboard.php');
}

flash('success', 'Report submitted. Your report number is ' . $reportNumber . '.');
redirect('resident-dashboard.php');
