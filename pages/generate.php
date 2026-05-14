<?php
require_once '../includes/db.php';
$pdo = getDB();

function generateTimetable($dept_id, $year, $semester) {
    global $pdo;

    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    // Better ordered slots
    $slots = [
        '02:30 - 03:20',
        '03:25 - 04:15',
        '04:20 - 05:10',
        '05:15 - 06:05',

        '07:30 - 08:20',
        '08:25 - 09:15',
        '09:20 - 10:10',
        '10:15 - 11:05'
    ];

    /*
    ============================================
    FETCH COURSES
    ============================================
    */

    $stmt = $pdo->prepare("
        SELECT *
        FROM courses
        WHERE dept_id = ?
        AND year = ?
        AND semester = ?
        ORDER BY credit_hour DESC
    ");

    $stmt->execute([$dept_id, $year, $semester]);

    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($courses)) {
        return "No courses found for this batch.";
    }

    /*
    ============================================
    FETCH INSTRUCTORS
    ============================================
    */

    $instStmt = $pdo->prepare("
        SELECT id
        FROM instructors
        WHERE dept_id = ?
    ");

    $instStmt->execute([$dept_id]);

    $instructors = $instStmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($instructors)) {
        return "No instructors registered.";
    }

    /*
    ============================================
    FETCH CLASSROOMS
    ============================================
    */

    $roomStmt = $pdo->query("
        SELECT id, room_number
        FROM classrooms
        ORDER BY room_number ASC
    ");

    $rooms = $roomStmt->fetchAll(PDO::FETCH_ASSOC);

    $lecture_rooms = [];
    $lab_rooms = [];

    foreach ($rooms as $room) {

        $name = strtoupper($room['room_number']);

        // LAB ROOMS
        if (
            strpos($name, 'LAB') !== false ||
            strpos($name, 'LA') !== false ||
            strpos($name, 'CL') !== false
        ) {
            $lab_rooms[] = $room['id'];
        } else {
            $lecture_rooms[] = $room['id'];
        }
    }

    /*
    ============================================
    CLEAR OLD TIMETABLE
    ============================================
    */

    $clear = $pdo->prepare("
        DELETE FROM timetables
        WHERE dept_id = ?
        AND year = ?
        AND semester = ?
    ");

    $clear->execute([$dept_id, $year, $semester]);

    /*
    ============================================
    CREATE WEEK UTILIZATION TRACKER
    Helps avoid too many free spaces
    ============================================
    */

    $batch_usage = [];

    foreach ($days as $d) {
        foreach ($slots as $s) {
            $batch_usage[$d][$s] = false;
        }
    }

    /*
    ============================================
    PRIORITY:
    LARGE COURSES FIRST
    ============================================
    */

    usort($courses, function($a, $b) {
        $a_total = $a['lec_hours'] + $a['lab_hours'] + $a['tut_hours'];
        $b_total = $b['lec_hours'] + $b['lab_hours'] + $b['tut_hours'];

        return $b_total - $a_total;
    });

    /*
    ============================================
    MAIN SCHEDULING
    ============================================
    */

    foreach ($courses as $course) {

        $sessions = [];

        /*
        -----------------------
        CREATE SESSION TYPES
        -----------------------
        */

        if ($course['lec_hours'] > 0) {
            $sessions[] = [
                'type' => 'Lecture',
                'hours' => (int)$course['lec_hours'],
                'rooms' => $lecture_rooms,
                'label' => ''
            ];
        }

        if ($course['lab_hours'] > 0) {
            $sessions[] = [
                'type' => 'Lab',
                'hours' => (int)$course['lab_hours'],
                'rooms' => $lab_rooms,
                'label' => ' (Lab)'
            ];
        }

        if ($course['tut_hours'] > 0) {
            $sessions[] = [
                'type' => 'Tutorial',
                'hours' => (int)$course['tut_hours'],
                'rooms' => $lecture_rooms,
                'label' => ' (Tu)'
            ];
        }

        /*
        ======================================
        SCHEDULE EACH SESSION
        ======================================
        */

        foreach ($sessions as $session) {

            $scheduled = false;

            $needed = $session['hours'];

            /*
            -----------------------
            INSTRUCTOR
            -----------------------
            */

            $instructor_id = $course['instructor_id'];

            if (!$instructor_id) {
                $instructor_id = $instructors[array_rand($instructors)];
            }

            /*
            =====================================
            SMART DAY ORDERING
            Less empty spaces
            =====================================
            */

            $dayPriority = [];

            foreach ($days as $day) {

                $count = 0;

                foreach ($slots as $slot) {
                    if ($batch_usage[$day][$slot]) {
                        $count++;
                    }
                }

                $dayPriority[$day] = $count;
            }

            // MOST USED DAYS FIRST
            arsort($dayPriority);

            $sortedDays = array_keys($dayPriority);

            /*
            =====================================
            TRY TO PLACE SESSION
            =====================================
            */

            foreach ($sortedDays as $day) {

                /*
                Prefer continuous packed timetable
                */

                for ($start = 0; $start <= count($slots) - $needed; $start++) {

                    /*
                    ---------------------------------
                    DON'T CROSS BREAK
                    ---------------------------------
                    */

                    if ($start < 4 && ($start + $needed) > 4) {
                        continue;
                    }

                    /*
                    ---------------------------------
                    PREFER FILLED AREAS
                    ---------------------------------
                    */

                    $adjacent_bonus = 0;

                    if ($start > 0 && $batch_usage[$day][$slots[$start - 1]]) {
                        $adjacent_bonus++;
                    }

                    if (
                        ($start + $needed) < count($slots)
                        &&
                        $batch_usage[$day][$slots[$start + $needed]]
                    ) {
                        $adjacent_bonus++;
                    }

                    /*
                    ---------------------------------
                    TRY ROOMS
                    ---------------------------------
                    */

                    shuffle($session['rooms']);

                    foreach ($session['rooms'] as $room_id) {

                        $canFit = true;

                        $tempSlots = [];

                        for ($i = 0; $i < $needed; $i++) {

                            $slot = $slots[$start + $i];

                            /*
                            ---------------------------------
                            CONFLICT CHECK
                            ---------------------------------
                            */

                            $check = $pdo->prepare("
                                SELECT COUNT(*)
                                FROM timetables
                                WHERE
                                (
                                    room_id = ?
                                    AND day_of_week = ?
                                    AND time_slot = ?
                                )
                                OR
                                (
                                    instructor_id = ?
                                    AND day_of_week = ?
                                    AND time_slot = ?
                                )
                                OR
                                (
                                    dept_id = ?
                                    AND year = ?
                                    AND semester = ?
                                    AND day_of_week = ?
                                    AND time_slot = ?
                                )
                            ");

                            $check->execute([
                                $room_id,
                                $day,
                                $slot,

                                $instructor_id,
                                $day,
                                $slot,

                                $dept_id,
                                $year,
                                $semester,
                                $day,
                                $slot
                            ]);

                            if ($check->fetchColumn() > 0) {
                                $canFit = false;
                                break;
                            }

                            $tempSlots[] = $slot;
                        }

                        /*
                        =====================================
                        INSERT IF VALID
                        =====================================
                        */

                        if ($canFit) {

                            foreach ($tempSlots as $slot) {

                                $insert = $pdo->prepare("
                                    INSERT INTO timetables
                                    (
                                        dept_id,
                                        year,
                                        semester,
                                        course_id,
                                        instructor_id,
                                        room_id,
                                        day_of_week,
                                        time_slot,
                                        status,
                                        session_label
                                    )
                                    VALUES
                                    (
                                        ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?
                                    )
                                ");

                                $insert->execute([
                                    $dept_id,
                                    $year,
                                    $semester,
                                    $course['id'],
                                    $instructor_id,
                                    $room_id,
                                    $day,
                                    $slot,
                                    $session['label']
                                ]);

                                // MARK SLOT USED
                                $batch_usage[$day][$slot] = true;
                            }

                            $scheduled = true;

                            break 2;
                        }
                    }
                }

                if ($scheduled) {
                    break;
                }
            }

            /*
            =====================================
            FAIL SAFE
            =====================================
            */

            if (!$scheduled) {

                return "Some courses could not fit into timetable. Try adding more rooms or reducing load.";
            }
        }
    }

    return "Timetable generated successfully.";
}

/*
==================================================
POST REQUEST
==================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $dept_id = (int)$_POST['dept_id'];
    $year = (int)$_POST['year'];
    $semester = (int)$_POST['semester'];

    $message = generateTimetable(
        $dept_id,
        $year,
        $semester
    );

    header("Location: index.php?msg=" . urlencode($message));
    exit;
}
?>