<?php
require_once '../includes/db.php';
$pdo = getDB();

function generateExamSchedule($year, $semester, $start_date, $room_id, $exam_type, $exclude_date = null) {
    global $pdo;

    // Accept the gap days parameter from the form (days between consecutive exams)
    $gap_days = isset($_POST['gap_days']) ? (int)$_POST['gap_days'] : 0;

    // 1. Fetch all courses in the exact order they were registered (Chronological Order)
    $stmt = $pdo->prepare("
        SELECT c.*, d.dept_code 
        FROM courses c 
        JOIN departments d ON c.dept_id = d.id 
        WHERE c.year = ? AND c.semester = ?
        ORDER BY c.id ASC
    ");
    $stmt->execute([$year, $semester]);
    $courses = $stmt->fetchAll();

    if (empty($courses)) {
        return "No courses found for the selected Year and Semester.";
    }

    // Ethiopia Time slots (09:00 for 3:00 LT, 14:00 for 8:00 LT)
    $exam_slots = ['09:00:00', '14:00:00']; 
    
    // --- ROOM COLLISION CHECK ---
    // NOTE: This validation only checks for collisions with rooms used by other departments
    $check_date = new DateTime($start_date);
    $temp_slot_index = 0; 
    
    foreach ($courses as $index => $course) {
        if ($index > 0) {
            $check_date->modify('+' . ($gap_days + 1) . ' days');
        }

        while (true) {
            $day_of_week = (int)$check_date->format('N'); 
            if ($day_of_week >= 6) { 
                $check_date->modify('next monday');
                $day_of_week = (int)$check_date->format('N'); 
            }
            if ($exclude_date && $check_date->format('Y-m-d') === $exclude_date) {
                $check_date->modify("+1 day");
                continue;
            }
            break;
        }

        $current_time = $exam_slots[$temp_slot_index];
        $checkGlobalRoom = $pdo->prepare("
            SELECT d.dept_name FROM exam_schedules es
            JOIN departments d ON es.dept_id = d.id
            WHERE es.room_id = ? AND es.exam_date = ? AND es.exam_time = ? AND es.dept_id != ? LIMIT 1
        ");
        $checkGlobalRoom->execute([$room_id, $check_date->format('Y-m-d'), $current_time, $course['dept_id']]);
        $collision = $checkGlobalRoom->fetch();

        if ($collision) {
            return "Error: Room occupied by " . $collision['dept_name'] . " on " . $check_date->format('D, d M Y') . " at " . ($current_time == '09:00:00' ? '3:00 LT' : '8:00 LT') . ".";
        }
        $temp_slot_index = ($temp_slot_index == 0) ? 1 : 0;
    }

    // IMPORTANT FIX: Delete old exam schedule data for this department before inserting new records
    // This ensures a fresh start and allows rescheduling from the selected start date
    $clear = $pdo->prepare("DELETE FROM exam_schedules WHERE year = ? AND semester = ? AND exam_type = ? AND dept_id IN (SELECT dept_id FROM courses WHERE year = ? AND semester = ?)");
    $clear->execute([$year, $semester, $exam_type, $year, $semester]);
    
    $current_date = new DateTime($start_date);
    $slot_index = 0; 
    $courses_scheduled = 0;

    foreach ($courses as $index => $course) {
        // Only increment the date after the first course (when index > 0)
        if ($index > 0) {
            $current_date->modify('+' . ($gap_days + 1) . ' days');
        }

        $scheduled = false;
        while (!$scheduled) {
            $day_of_week = (int)$current_date->format('N'); 
            if ($day_of_week >= 6) { 
                $current_date->modify('next monday');
                continue;
            }
            if ($exclude_date && $current_date->format('Y-m-d') === $exclude_date) {
                $current_date->modify("+1 day");
                continue;
            }

            $final_date = $current_date->format('Y-m-d');
            $final_time = $exam_slots[$slot_index];
            $scheduled = true;
        }

        // Assign an invigilator (instructor) to supervise this exam
        $instStmt = $pdo->prepare("SELECT id FROM instructors WHERE dept_id = ?");
        $instStmt->execute([$course['dept_id']]);
        $instructors = $instStmt->fetchAll(PDO::FETCH_COLUMN);
        $instructor_id = !empty($instructors) ? $instructors[array_rand($instructors)] : null;

        // Insert the exam schedule record into the database
        $insert = $pdo->prepare("
            INSERT INTO exam_schedules (course_id, dept_id, year, semester, instructor_id, exam_date, exam_time, room_id, status, exam_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)
        ");
        $insert->execute([
            $course['id'], $course['dept_id'], $course['year'], $course['semester'],
            $instructor_id, $final_date, $final_time, $room_id, $exam_type
        ]);

        // Alternate time slots for the next exam (rotate between 3:00 LT and 8:00 LT)
        $slot_index = ($slot_index == 0) ? 1 : 0;
        $courses_scheduled++;
    }
  
    return "Exam Schedule Successfully generated. First exam starts on " . $start_date;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = (int)$_POST['year'];
    $semester = (int)$_POST['semester'];
    $start_date = $_POST['start_date'];
    $exam_type = $_POST['exam_type']; 
    $exclude_date = !empty($_POST['exclude_date']) ? $_POST['exclude_date'] : null;
    $room_id = isset($_POST['room_id']) && $_POST['room_id'] !== '' ? (int)$_POST['room_id'] : null;

    if (!$room_id) {
        header("Location: view_exams.php?msg=" . urlencode("Error: Please select a room."));
        exit;
    }

    $message = generateExamSchedule($year, $semester, $start_date, $room_id, $exam_type, $exclude_date);
    header("Location: view_exams.php?msg=" . urlencode($message));
    exit;
}
?>
