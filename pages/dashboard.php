<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$dept_id = $_SESSION['dept_id'];

$error = "";
$success = "";

/* =========================
   EDIT LOGIC
========================= */

$edit_data = null;
$edit_index = "";

if (isset($_GET['edit_index'])) {

    $idx = $_GET['edit_index'];

    $stmt = $pdo->prepare("
        SELECT * 
        FROM room_preferences 
        WHERE id = ? AND dept_id = ?
    ");

    $stmt->execute([$idx, $dept_id]);

    $db_edit_data = $stmt->fetch();

    if ($db_edit_data) {

        $edit_data = [
            'year' => $db_edit_data['year'],
            'sem' => $db_edit_data['semester'],
            'lecture_id' => $db_edit_data['lecture_room_id'],
            'lab_id' => $db_edit_data['lab_room_id']
        ];

        $edit_index = $idx;
    }
}

/* =========================
   SAVE / UPDATE
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rooms'])) {

    $lecture_room_id = !empty($_POST['lecture_room_id'])
        ? $_POST['lecture_room_id']
        : null;

    $lab_room_id = !empty($_POST['lab_room_id'])
        ? $_POST['lab_room_id']
        : null;

    $selected_year = $_POST['pref_year'];
    $selected_sem = $_POST['pref_semester'];
    $target_index = $_POST['target_index'];

    // Robust conflict checks per-room to avoid placeholder mismatches
    $conflict_messages = [];

    // Check a single room id across room_preferences, timetables and exam_schedules
    $checkRoomUsage = function($roomId, $label) use ($pdo, $dept_id, $selected_year, $selected_sem, &$conflict_messages) {
        if (empty($roomId)) return;

        // check room_preferences
        $rp = $pdo->prepare("SELECT COUNT(*) FROM room_preferences WHERE (lecture_room_id = ? OR lab_room_id = ?) AND dept_id != ? AND year = ? AND semester = ?");
        $rp->execute([$roomId, $roomId, $dept_id, $selected_year, $selected_sem]);
        if ($rp->fetchColumn() > 0) {
            $conflict_messages[] = "$label is already preferred by another department for the selected year/semester.";
        }

        // check timetables
        $tt = $pdo->prepare("SELECT COUNT(*) FROM timetables WHERE room_id = ? AND dept_id != ? AND year = ? AND semester = ?");
        $tt->execute([$roomId, $dept_id, $selected_year, $selected_sem]);
        if ($tt->fetchColumn() > 0) {
            $conflict_messages[] = "$label is used in another department's timetable for the selected year/semester.";
        }

        // check exam schedules
        $es = $pdo->prepare("SELECT COUNT(*) FROM exam_schedules WHERE room_id = ? AND dept_id != ? AND year = ? AND semester = ?");
        $es->execute([$roomId, $dept_id, $selected_year, $selected_sem]);
        if ($es->fetchColumn() > 0) {
            $conflict_messages[] = "$label is used by another department for exams in the selected year/semester.";
        }
    };

    $checkRoomUsage($lecture_room_id, 'Lecture room');
    $checkRoomUsage($lab_room_id, 'Lab room');

    if (!empty($conflict_messages)) {
        $error = implode(' ', array_unique($conflict_messages));

        // Preserve the user's selected values so the form stays populated for correction
        $edit_data = [
            'year' => $selected_year,
            'sem' => $selected_sem,
            'lecture_id' => $lecture_room_id,
            'lab_id' => $lab_room_id
        ];
    } else {

        if ($target_index !== "") {

            $stmt = $pdo->prepare("
                UPDATE room_preferences
                SET
                    year = ?,
                    semester = ?,
                    lecture_room_id = ?,
                    lab_room_id = ?
                WHERE id = ? AND dept_id = ?
            ");

            $stmt->execute([
                $selected_year,
                $selected_sem,
                $lecture_room_id,
                $lab_room_id,
                $target_index,
                $dept_id
            ]);

            $success = "Preference updated successfully.";

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO room_preferences
                (
                    dept_id,
                    year,
                    semester,
                    lecture_room_id,
                    lab_room_id
                )
                VALUES (?, ?, ?, ?, ?)

                ON DUPLICATE KEY UPDATE
                    lecture_room_id = VALUES(lecture_room_id),
                    lab_room_id = VALUES(lab_room_id)
            ");

            $stmt->execute([
                $dept_id,
                $selected_year,
                $selected_sem,
                $lecture_room_id,
                $lab_room_id
            ]);

            $success = "Room preference saved successfully.";
        }

        $update_dept = $pdo->prepare("
            UPDATE departments
            SET
                lecture_room_id = ?,
                lab_room_id = ?
            WHERE id = ?
        ");

        $update_dept->execute([
            $lecture_room_id,
            $lab_room_id,
            $dept_id
        ]);
    }
}

/* =========================
   DASHBOARD COUNTS
========================= */

$current_dept_code = "";

if ($role === 'dept_dean' || $role === 'dept_head') {

    $dept_count = 1;

    $course_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM courses
        WHERE dept_id = ?
    ");

    $course_stmt->execute([$dept_id]);
    $course_count = $course_stmt->fetchColumn();

    $inst_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM instructors
        WHERE dept_id = ?
    ");

    $inst_stmt->execute([$dept_id]);
    $instructor_count = $inst_stmt->fetchColumn();

    $room_count = $pdo
        ->query("SELECT COUNT(*) FROM classrooms")
        ->fetchColumn();

    $code_stmt = $pdo->prepare("
        SELECT dept_code
        FROM departments
        WHERE id = ?
    ");

    $code_stmt->execute([$dept_id]);

    $current_dept_code = $code_stmt->fetchColumn();

    $history_stmt = $pdo->prepare("
        SELECT
            p.*,
            c1.room_number AS lecture_name,
            c2.room_number AS lab_name
        FROM room_preferences p

        LEFT JOIN classrooms c1
            ON p.lecture_room_id = c1.id

        LEFT JOIN classrooms c2
            ON p.lab_room_id = c2.id

        WHERE p.dept_id = ?

        ORDER BY p.year ASC, p.semester ASC
    ");

    $history_stmt->execute([$dept_id]);

    $preferences_history = $history_stmt->fetchAll();

} else {

    $dept_count = $pdo
        ->query("SELECT COUNT(*) FROM departments")
        ->fetchColumn();

    $course_count = $pdo
        ->query("SELECT COUNT(*) FROM courses")
        ->fetchColumn();

    $instructor_count = $pdo
        ->query("SELECT COUNT(*) FROM instructors")
        ->fetchColumn();

    $room_count = $pdo
        ->query("SELECT COUNT(*) FROM classrooms")
        ->fetchColumn();
}

/* =========================
   AVAILABLE ROOMS
========================= */

$available_rooms = $pdo->query("
    SELECT *
    FROM classrooms
    WHERE id NOT IN (
        SELECT COALESCE(lecture_room_id, 0)
        FROM departments
        WHERE id != '$dept_id'
    )
    AND id NOT IN (
        SELECT COALESCE(lab_room_id, 0)
        FROM departments
        WHERE id != '$dept_id'
    )
    ORDER BY room_number ASC
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        EduFlow DBU | Dashboard
    </title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/dbuicon.png">

    <style>

        :root{
            --dbu-primary:#0f172a;
            --dbu-secondary:#1e293b;
            --dbu-accent:#2563eb;
            --dbu-border:#e2e8f0;
            --dbu-bg:#f1f5f9;
        }

        *{
            font-family:'Inter',sans-serif;
        }

        body{
            background:var(--dbu-bg);
            overflow-x:hidden;
        }

        .topbar{
            background:white;
            border-bottom:1px solid var(--dbu-border);
            padding:20px 35px;
            position:sticky;
            top:0;
            z-index:1000;
        }

        .brand{
            display:flex;
            align-items:center;
            gap:15px;
        }

        .brand-logo{
            width:55px;
            height:55px;
            border-radius:18px;
            background:#eff6ff;
            display:flex;
            align-items:center;
            justify-content:center;
        }

        .brand-logo img{
            width:38px;
        }

        .brand-title{
            font-size:24px;
            font-weight:800;
            color:var(--dbu-primary);
            margin:0;
        }

        .brand-sub{
            font-size:12px;
            color:#64748b;
        }

        .logout-btn{
            background:#fee2e2;
            color:#dc2626;
            border:none;
            border-radius:14px;
            padding:12px 18px;
            font-size:13px;
            font-weight:700;
            text-decoration:none;
            transition:.3s;
        }

        .logout-btn:hover{
            background:#dc2626;
            color:white;
        }

        .dashboard-container{
            padding:35px;
        }

        .stat-card{
            background:white;
            border:1px solid var(--dbu-border);
            border-radius:24px;
            padding:28px;
            transition:.3s;
            text-decoration:none;
            display:block;
            color:inherit;
            height:100%;
        }

        .stat-card:hover{
            transform:translateY(-4px);
            box-shadow:0 10px 25px rgba(0,0,0,0.05);
            border-color:#bfdbfe;
        }

        .stat-label{
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:1px;
            font-weight:800;
            color:#94a3b8;
        }

        .stat-number{
            font-size:40px;
            font-weight:900;
            color:var(--dbu-primary);
            margin-top:12px;
        }

        .stat-icon{
            width:65px;
            height:65px;
            border-radius:20px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:25px;
        }

        .section-card{
            background:white;
            border-radius:24px;
            border:1px solid var(--dbu-border);
            padding:30px;
            height:100%;
        }

        .section-title{
            font-size:18px;
            font-weight:800;
            margin-bottom:25px;
            color:var(--dbu-primary);
        }

        .task-item{
            display:flex;
            align-items:center;
            gap:18px;
            background:#f8fafc;
            border-radius:18px;
            padding:18px;
            text-decoration:none;
            border:1px solid transparent;
            transition:.3s;
        }

        .task-item:hover{
            background:white;
            border-color:#bfdbfe;
            transform:translateY(-2px);
        }

        .task-icon{
            width:55px;
            height:55px;
            border-radius:16px;
            background:white;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:22px;
            color:#2563eb;
            box-shadow:0 4px 12px rgba(0,0,0,0.04);
        }

        .task-title{
            font-size:14px;
            font-weight:700;
            color:#0f172a;
        }

        .task-sub{
            font-size:11px;
            color:#94a3b8;
            text-transform:uppercase;
            font-weight:700;
            letter-spacing:1px;
        }

        .form-label{
            font-size:11px;
            text-transform:uppercase;
            font-weight:700;
            color:#64748b;
            letter-spacing:1px;
        }

        .form-select{
            border-radius:16px;
            padding:14px;
            border:1px solid #e2e8f0;
            box-shadow:none !important;
        }

        .form-select:focus{
            border-color:#93c5fd;
            box-shadow:0 0 0 4px rgba(37,99,235,.08) !important;
        }

        .primary-btn{
            border:none;
            border-radius:16px;
            background:linear-gradient(
                135deg,
                #0f172a,
                #1e293b
            );
            color:white;
            font-size:12px;
            font-weight:800;
            padding:15px;
            letter-spacing:1px;
            text-transform:uppercase;
            transition:.3s;
        }

        .primary-btn:hover{
            transform:translateY(-2px);
        }

        .secondary-btn{
            border:none;
            border-radius:16px;
            background:#f1f5f9;
            color:#475569;
            padding:15px 18px;
            font-size:12px;
            font-weight:700;
        }

        .history-card{
            background:#f8fafc;
            border:1px solid #e2e8f0;
            border-radius:18px;
            padding:18px;
            transition:.3s;
            cursor:pointer;
        }

        .history-card:hover{
            background:white;
            border-color:#bfdbfe;
        }

        .badge-status{
            background:#dcfce7;
            color:#166534;
            padding:5px 10px;
            border-radius:20px;
            font-size:10px;
            font-weight:800;
        }

        footer{
            background:white;
            border-top:1px solid var(--dbu-border);
            padding:18px 35px;
            margin-top:35px;
        }

        .footer-text{
            font-size:11px;
            color:#94a3b8;
            text-transform:uppercase;
            letter-spacing:1px;
            font-weight:700;
        }

        @media(max-width:991px){

            .dashboard-container{
                padding:20px;
            }

            .topbar{
                padding:20px;
            }

            .brand-title{
                font-size:20px;
            }
        }

    </style>

</head>

<body>

<!-- =========================
     HEADER
========================= -->

<header class="topbar">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div class="brand">

            <div class="brand-logo">
                <img src="../assets/dbuicon.png" alt="DBU Logo">
            </div>

            <div>

                <h1 class="brand-title">
                    EduFlow DBU
                </h1>

                <div class="brand-sub">
                    Debre Berhan University • Academic Management Dashboard
                </div>

            </div>

        </div>

        <div class="d-flex align-items-center gap-3">

            <div class="text-end">

                <div class="fw-bold small text-dark">
                    <?= htmlspecialchars($_SESSION['username']) ?>
                </div>

                <div class="text-secondary small">
                    <?= ucfirst(str_replace('_', ' ', $role)) ?>
                </div>

            </div>

            <a href="logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right me-1"></i>
                Logout
            </a>

        </div>

    </div>

</header>

<!-- =========================
     MAIN
========================= -->

<div class="dashboard-container">

    <!-- Alerts -->

    <?php if($success): ?>
        <div class="alert alert-success border-0 rounded-4 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger border-0 rounded-4 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->

    <div class="row g-4 mb-4">

        <?php if ($role !== 'dept_dean' && $role !== 'dept_head'): ?>

        <div class="col-lg-3 col-md-6">

            <a href="view_departments_list.php" class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="stat-label">
                            Departments
                        </div>

                        <div class="stat-number">
                            <?= $dept_count ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-building"></i>
                    </div>

                </div>

            </a>

        </div>

        <?php endif; ?>

        <div class="col-lg-3 col-md-6">

            <a href="view_courses_list.php" class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="stat-label">
                            Courses
                        </div>

                        <div class="stat-number">
                            <?= $course_count ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-book"></i>
                    </div>

                </div>

            </a>

        </div>

        <div class="col-lg-3 col-md-6">

            <a href="view_instructors_list.php" class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="stat-label">
                            Instructors
                        </div>

                        <div class="stat-number">
                            <?= $instructor_count ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-person-workspace"></i>
                    </div>

                </div>

            </a>

        </div>

        <div class="col-lg-3 col-md-6">

            <a href="view_classrooms_list.php" class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="stat-label">
                            Classrooms
                        </div>

                        <div class="stat-number">
                            <?= $room_count ?>
                        </div>
                    </div>

                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-door-open"></i>
                    </div>

                </div>

            </a>

        </div>

    </div>

    <!-- Main Sections -->

    <div class="row g-4">

        <!-- TASKS -->

        <div class="col-lg-6">

            <div class="section-card">

                <div class="section-title">
                    Quick Actions
                </div>

                <div class="d-grid gap-3">

                    <?php if ($role !== 'college_dean'): ?>

                    <a href="manage_courses.php" class="task-item">

                        <div class="task-icon">
                            <i class="bi bi-journal-text"></i>
                        </div>

                        <div>
                            <div class="task-title">
                                Manage Courses
                            </div>

                            <div class="task-sub">
                                Curriculum Management
                            </div>
                        </div>

                    </a>

                    <a href="manage_instructors.php" class="task-item">

                        <div class="task-icon">
                            <i class="bi bi-people"></i>
                        </div>

                        <div>
                            <div class="task-title">
                                Manage Instructors
                            </div>

                            <div class="task-sub">
                                Staff Administration
                            </div>
                        </div>

                    </a>

                    <?php endif; ?>

                    <?php if ($role === 'dept_dean' || $role === 'dept_head'): ?>

                    <a href="assign_instructors.php" class="task-item">

                        <div class="task-icon">
                            <i class="bi bi-diagram-3"></i>
                        </div>

                        <div>
                            <div class="task-title">
                                Assign Instructors
                            </div>

                            <div class="task-sub">
                                Course Allocation
                            </div>
                        </div>

                    </a>

                    <?php endif; ?>

                    <a href="index.php" class="task-item">

                        <div class="task-icon">
                            <i class="bi bi-calendar-week"></i>
                        </div>

                        <div>
                            <div class="task-title">
                                Timetable
                            </div>

                            <div class="task-sub">
                                Weekly Schedules
                            </div>
                        </div>

                    </a>

                    <a href="view_exams.php" class="task-item">

                        <div class="task-icon">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>

                        <div>
                            <div class="task-title">
                                Exam Schedule
                            </div>

                            <div class="task-sub">
                                Mid & Final Exams
                            </div>
                        </div>

                    </a>

                </div>

            </div>

        </div>

        <!-- ROOM PREFERENCES -->

        <?php if ($role === 'dept_dean' || $role === 'dept_head'): ?>

        <div class="col-lg-6">

            <div class="section-card">

                <div class="section-title">
                    Room Preferences
                </div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="target_index"
                        value="<?= $edit_index ?>"
                    >

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                Year
                            </label>

                            <select
                                name="pref_year"
                                class="form-select"
                            >

                                <?php
                                $max_year =
                                    ($current_dept_code === 'SE'
                                    || $current_dept_code === 'Software Engineering')
                                    ? 5
                                    : 4;

                                for($i=2;$i<=$max_year;$i++):
                                ?>

                                <option
                                    value="<?= $i ?>"
                                    <?= ($edit_data && $edit_data['year'] == $i) ? 'selected' : '' ?>
                                >
                                    Year <?= $i ?>
                                </option>

                                <?php endfor; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Semester
                            </label>

                            <select
                                name="pref_semester"
                                class="form-select"
                            >

                                <option
                                    value="1"
                                    <?= ($edit_data && $edit_data['sem'] == 1) ? 'selected' : '' ?>
                                >
                                    Semester I
                                </option>

                                <option
                                    value="2"
                                    <?= ($edit_data && $edit_data['sem'] == 2) ? 'selected' : '' ?>
                                >
                                    Semester II
                                </option>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Lecture Room
                            </label>

                            <select
                                name="lecture_room_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select Room
                                </option>

                                <?php foreach($available_rooms as $r): ?>

                                    <option
                                        value="<?= $r['id'] ?>"
                                        <?= ($edit_data && $edit_data['lecture_id'] == $r['id']) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($r['room_number']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Lab Room
                            </label>

                            <select
                                name="lab_room_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select Lab
                                </option>

                                <?php foreach($available_rooms as $r): ?>

                                    <option
                                        value="<?= $r['id'] ?>"
                                        <?= ($edit_data && $edit_data['lab_id'] == $r['id']) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($r['room_number']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                    <div class="d-flex gap-3 mt-4">

                        <button
                            type="submit"
                            name="update_rooms"
                            class="primary-btn flex-grow-1"
                        >
                            <i class="bi bi-check-circle me-1"></i>

                            <?= $edit_data ? "Update Preference" : "Save Preference" ?>
                        </button>

                        <?php if($edit_data): ?>

                        <button
                            type="button"
                            onclick="window.location.href='dashboard.php'"
                            class="secondary-btn"
                        >
                            Cancel
                        </button>

                        <?php endif; ?>

                    </div>

                </form>

                <!-- History -->

                <div class="mt-5">

                    <div class="section-title mb-3">
                        Preference History
                    </div>

                    <div class="d-grid gap-3">

                        <?php if (!empty($preferences_history)): ?>

                            <?php foreach ($preferences_history as $pref): ?>

                                <div
                                    class="history-card"
                                    onclick="window.location.href='?edit_index=<?= $pref['id'] ?>'"
                                >

                                    <div class="d-flex justify-content-between align-items-center mb-3">

                                        <div class="fw-bold text-primary small">
                                            Year <?= $pref['year'] ?> • Semester <?= $pref['semester'] ?>
                                        </div>

                                        <span class="badge-status">
                                            Stored
                                        </span>

                                    </div>

                                    <div class="small text-secondary">

                                        Lecture:
                                        <strong class="text-dark">
                                            <?= htmlspecialchars($pref['lecture_name'] ?? 'Not Set') ?>
                                        </strong>

                                    </div>

                                    <div class="small text-secondary mt-1">

                                        Lab:
                                        <strong class="text-dark">
                                            <?= htmlspecialchars($pref['lab_name'] ?? 'Not Set') ?>
                                        </strong>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="text-center text-secondary small py-5">
                                No preferences recorded yet.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

        <?php endif; ?>

    </div>

</div>

<!-- =========================
     FOOTER
========================= -->

<footer>

    <div class="footer-text text-center">
        &copy; <?= date('Y') ?> EduFlow DBU. All rights reserved.
    </div>
<script>

    window.onload = function(){

        const alerts = document.querySelectorAll('.alert');

        alerts.forEach(alert => {

            setTimeout(() => {

                alert.style.transition = '0.4s';
                alert.style.opacity = '0';

                setTimeout(() => {
                    alert.remove();
                }, 400);

            }, 3000);

        });

    };

</script>

</body>
</html>