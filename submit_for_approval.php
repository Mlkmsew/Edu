<?php
require_once 'includes/db.php';
$pdo = getDB();
session_start();

// Detect AJAX early so all error paths can return JSON cleanly.
$is_ajax = isset($_POST['ajax']) && $_POST['ajax'] == '1';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['dept_dean', 'dept_head'], true)) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Please log in.']);
        exit;
    }

    die("Access denied.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dept_id = $_SESSION['dept_id'];
    $year = (int)$_POST['year'];
    $semester = (int)$_POST['semester'];
    $type = $_POST['type']; // 'timetable' or 'exam'

    try {
        if ($type === 'timetable') {
            $stmt = $pdo->prepare("UPDATE timetables SET status = 'Pending' WHERE dept_id = ? AND year = ? AND semester = ?");
            $stmt->execute([$dept_id, $year, $semester]);
            $message = 'Timetable successfully submitted to the College Dean!';
        } else {
            $stmt = $pdo->prepare("UPDATE exam_schedules SET status = 'Pending' WHERE dept_id = ? AND year = ? AND semester = ?");
            $stmt->execute([$dept_id, $year, $semester]);
            $message = 'Exam schedule successfully submitted to the College Dean!';
        }

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => $message]);
            exit;
        }

        header("Location: dashboard.php?msg=" . urlencode($message));
        exit;
    } catch (Throwable $e) {
        $error_msg = 'Error: Failed to submit schedule. ' . $e->getMessage();

        if ($is_ajax) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $error_msg]);
            exit;
        }

        header("Location: dashboard.php?msg=" . urlencode($error_msg));
        exit;
    }
}
?>