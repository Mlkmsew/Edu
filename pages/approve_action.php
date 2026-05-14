<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'college_dean') {
    die("Access denied.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dept_id = (int)$_POST['dept_id'];
    $year = (int)$_POST['year'];
    $semester = (int)$_POST['semester'];
    $type = $_POST['type'];
    $action = $_POST['action']; // 'approve' or 'reject'

    if ($action === 'approve') {
        $status = 'Approved';
    } else {
        $status = 'Draft'; // Reverting back to Draft status on rejection
    }

    if ($type === 'timetable') {
        $stmt = $pdo->prepare("UPDATE timetables SET status = ? WHERE dept_id = ? AND year = ? AND semester = ?");
        $stmt->execute([$status, $dept_id, $year, $semester]);
    } else {
        $stmt = $pdo->prepare("UPDATE exam_schedules SET status = ? WHERE dept_id = ? AND year = ? AND semester = ?");
        $stmt->execute([$status, $dept_id, $year, $semester]);
    }

header("Location: approve_schedules.php?msg=" . urlencode("Action successful!"));
exit;
}
?>
