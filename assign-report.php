<?php
// Receives the assign form from the office queue. It shows no page: it saves and redirects.
require __DIR__ . '/includes/auth.php';
$user = require_login('office');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('office-queue.php');
}
csrf_check();

$reportId = (int) ($_POST['report_id'] ?? 0);
$staffId  = (int) ($_POST['staff_id'] ?? 0);
$note     = trim($_POST['note'] ?? '');
$pdo      = db();

$stmt = $pdo->prepare('SELECT report_id, report_number, resident_id, staff_id, status FROM reports WHERE report_id = ?');
$stmt->execute([$reportId]);
$report = $stmt->fetch();

$stmt = $pdo->prepare('SELECT staff_id, full_name FROM ncwsc_staff WHERE staff_id = ?');
$stmt->execute([$staffId]);
$officer = $stmt->fetch();

if (!$report || !$officer) {
    flash('danger', 'Please choose a report and an officer.');
    redirect('office-queue.php');
}
if ($report['status'] === 'Resolved') {
    flash('danger', 'A resolved report cannot be reassigned.');
    redirect('office-queue.php');
}
if ($report['staff_id'] !== null && (int) $report['staff_id'] === $staffId) {
    flash('warning', 'That report is already assigned to ' . $officer['full_name'] . '.');
    redirect('office-queue.php');
}

// The assignment, its history row and the resident's notification are saved together or not at all.
$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE reports SET staff_id = ? WHERE report_id = ?')->execute([$staffId, $reportId]);
    $pdo->prepare('INSERT INTO assignments (report_id, staff_id, office_admin_id, note) VALUES (?, ?, ?, ?)')
        ->execute([$reportId, $staffId, $user['id'], $note]);

    $message = 'Report ' . $report['report_number'] . ' has been assigned to NCWSC officer ' . $officer['full_name'] . '.';
    if ($note !== '') {
        $message .= ' ' . $note;
    }
    $pdo->prepare('INSERT INTO notifications (recipient_id, report_id, message) VALUES (?, ?, ?)')
        ->execute([$report['resident_id'], $reportId, $message]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('danger', 'Could not save the assignment. Please try again.');
    redirect('office-queue.php');
}

flash('success', 'Report ' . $report['report_number'] . ' assigned to ' . $officer['full_name'] . '. The resident has been notified.');
redirect('office-queue.php');
