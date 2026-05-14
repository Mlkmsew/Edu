<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

// Check if user is a department dean
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['dept_dean', 'dept_head'], true)) {
    header("Location: login.php");
    exit;
}

$dept_id = $_SESSION['dept_id'];
$msg = '';
$err = ''; // Error message container

// Fetch the department code to check if it is Software Engineering (SE)
$dept_stmt = $pdo->prepare("SELECT dept_code FROM departments WHERE id = ?");
$dept_stmt->execute([$dept_id]);
$current_dept_code = $dept_stmt->fetchColumn();

// Edit mode initialization
$is_edit = false;
$edit_id = '';
$e_course_code = '';
$e_course_title = '';
$e_credit_hour = 3;
$e_lec_hours = 2; // Default
$e_lab_hours = 0; // Default
$e_year = 1;
$e_semester = 1;
$e_is_lab_required = 0;

// Catch Edit Request from URL
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND dept_id = ?");
    $stmt->execute([$edit_id, $dept_id]);
    $course_to_edit = $stmt->fetch();

    if ($course_to_edit) {
        $is_edit = true;
        $e_course_code = $course_to_edit['course_code'];
        $e_course_title = $course_to_edit['course_title'];
        $e_credit_hour = (int)$course_to_edit['credit_hour'];
        $e_lec_hours = (int)$course_to_edit['lec_hours'];
        $e_lab_hours = (int)$course_to_edit['lab_hours'];
        $e_year = (int)$course_to_edit['year'];
        $e_semester = (int)$course_to_edit['semester'];
        $e_is_lab_required = (int)$course_to_edit['is_lab_required'];
    }
}

// Add or Update course (Form Submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_course']) || isset($_POST['update_course']))) {
    $course_code = trim($_POST['course_code']);
    $course_title = trim($_POST['course_title']);
    $credit_hour = (int)$_POST['credit_hour'];
    $lec_hours = (int)$_POST['lec_hours'];
    $is_lab_required = isset($_POST['is_lab_required']) ? 1 : 0;
    $lab_hours = $is_lab_required ? (int)$_POST['lab_hours'] : 0; // Only set lab hours if lab is required
    $year = (int)$_POST['year'];
    $semester = (int)$_POST['semester'];

    // --- NEW: UNIQUE COURSE CODE CHECK ---
    $check_sql = "SELECT COUNT(*) FROM courses WHERE course_code = ?";
    $check_params = [$course_code];
    if (isset($_POST['update_course'])) {
        $check_sql .= " AND id != ?";
        $check_params[] = (int)$_POST['course_db_id'];
    }
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute($check_params);
    $is_duplicate = $check_stmt->fetchColumn() > 0;

    if ($is_duplicate) {
        $err = "Error: This Course Code is already registered.";
    } elseif (!empty($course_code) && !empty($course_title)) {
        if (isset($_POST['update_course'])) {
            // Update existing course
            $id_to_update = (int)$_POST['course_db_id'];
            $stmt = $pdo->prepare("UPDATE courses SET course_title = ?, course_code = ?, credit_hour = ?, lec_hours = ?, lab_hours = ?, year = ?, semester = ?, is_lab_required = ? WHERE id = ? AND dept_id = ?");
            $stmt->execute([$course_title, $course_code, $credit_hour, $lec_hours, $lab_hours, $year, $semester, $is_lab_required, $id_to_update, $dept_id]);
            
            header("Location: manage_courses.php?msg=Course updated successfully!");
            exit;
        } else {
            // Add new course
            $stmt = $pdo->prepare("INSERT INTO courses (dept_id, course_title, course_code, credit_hour, lec_hours, lab_hours, year, semester, is_lab_required) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$dept_id, $course_title, $course_code, $credit_hour, $lec_hours, $lab_hours, $year, $semester, $is_lab_required]);
            
            header("Location: manage_courses.php?msg=Course registered successfully!");
            exit;
        }
    }

    // Preserve user input on validation error so the form stays filled
    if (!empty($err)) {
        $is_edit = isset($_POST['update_course']);
        $e_course_code = htmlspecialchars($course_code, ENT_QUOTES | ENT_SUBSTITUTE);
        $e_course_title = htmlspecialchars($course_title, ENT_QUOTES | ENT_SUBSTITUTE);
        $e_credit_hour = $credit_hour;
        $e_lec_hours = $lec_hours;
        $e_lab_hours = $lab_hours;
        $e_year = $year;
        $e_semester = $semester;
        $e_is_lab_required = $is_lab_required;
    }
}

// To accept a redirect message if available
if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

// --- Filter Logic ---
$filter_year = isset($_GET['filter_year']) ? $_GET['filter_year'] : 'all';
$filter_sem = isset($_GET['filter_sem']) ? $_GET['filter_sem'] : 'all';

$query = "SELECT * FROM courses WHERE dept_id = ?";
$params = [$dept_id];

if ($filter_year !== 'all') {
    $query .= " AND year = ?";
    $params[] = (int)$filter_year;
}
if ($filter_sem !== 'all') {
    $query .= " AND semester = ?";
    $params[] = (int)$filter_sem;
}

$query .= " ORDER BY year ASC, semester ASC, course_title ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - EduFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
    </style>
</head>
<body class="bg-slate-50 h-screen p-4 text-slate-800 antialiased flex flex-col font-sans">
    <div class="max-w-full mx-auto space-y-4 w-full flex flex-col h-full">
        
        <header class="flex justify-between items-center bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex-shrink-0">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Course Management</h1>
                <p class="text-sm text-slate-500">Department: <span class="font-medium text-blue-600"><?= $current_dept_code ?></span></p>
            </div>
            <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline flex items-center gap-1">
                <span>←</span> Back to Dashboard
            </a>
        </header>

        <div id="alerts" class="flex-shrink-0">
            <?php if (!empty($msg)): ?><div id="success-msg" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm transition-opacity duration-500">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if (!empty($err)): ?><div id="error-msg" class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm transition-opacity duration-500">❌ <?= htmlspecialchars($err) ?></div><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 flex-grow overflow-hidden">
            <section class="lg:col-span-1 bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-full flex flex-col overflow-hidden text-black">
                <div class="flex justify-between items-center mb-4 flex-shrink-0">
                    <h2 class="text-lg font-medium text-slate-900"><?= $is_edit ? "Update Course" : "Add New Course" ?></h2>
                    <?php if ($is_edit): ?><a href="manage_courses.php" class="text-xs font-medium text-slate-500 hover:text-red-500 uppercase tracking-wider transition">Cancel</a><?php endif; ?>
                </div>
                <form action="manage_courses.php" method="POST" class="space-y-4 flex-grow overflow-y-auto custom-scroll pr-2">
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="course_db_id" value="<?= htmlspecialchars($edit_id) ?>">
                    <?php endif; ?>
                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Course Code</label>
                        <input type="text" name="course_code" required value="<?= htmlspecialchars($is_edit ? $e_course_code : '') ?>" class="w-full border border-slate-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm bg-white font-normal">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Course Title</label>
                        <input type="text" name="course_title" required value="<?= htmlspecialchars($is_edit ? $e_course_title : '') ?>" class="w-full border border-slate-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm bg-white font-normal">
                    </div>
                    
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Cr. H</label>
                            <input type="number" name="credit_hour" min="1" max="7" required value="<?= htmlspecialchars($is_edit ? $e_credit_hour : '3') ?>" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm font-normal">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Lec</label>
                            <input type="number" name="lec_hours" min="1" max="10" required value="<?= htmlspecialchars($is_edit ? $e_lec_hours : '2') ?>" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm font-normal">
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Lab</label>
                            <input type="number" id="lab_hours_input" name="lab_hours" min="0" max="10" value="<?= htmlspecialchars($is_edit ? $e_lab_hours : '0') ?>" <?= (!$is_edit || $e_is_lab_required === 0) ? 'disabled' : '' ?> class="w-full border border-slate-300 rounded-lg p-2.5 bg-slate-50 text-sm disabled:opacity-50 font-normal">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Year</label>
                            <select name="year" class="w-full border border-slate-300 rounded-lg p-2.5 bg-white text-sm font-normal outline-none">
                                <option value="2" <?= ($is_edit && $e_year === 2) ? 'selected' : '' ?>>Year 2</option>
                                <option value="3" <?= ($is_edit && $e_year === 3) ? 'selected' : '' ?>>Year 3</option>
                                <option value="4" <?= ($is_edit && $e_year === 4) ? 'selected' : '' ?>>Year 4</option>
                                <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>
                                    <option value="5" <?= ($is_edit && $e_year === 5) ? 'selected' : '' ?>>Year 5</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-500 mb-1">Semester</label>
                            <select name="semester" class="w-full border border-slate-300 rounded-lg p-2.5 bg-white text-sm font-normal outline-none">
                                <option value="1" <?= ($is_edit && $e_semester === 1) ? 'selected' : '' ?>>Semester I</option>
                                <option value="2" <?= ($is_edit && $e_semester === 2) ? 'selected' : '' ?>>Semester II</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 py-1">
                        <input type="checkbox" id="is_lab_required" name="is_lab_required" value="1" onchange="toggleLabInput()" <?= ($is_edit && $e_is_lab_required === 1) ? 'checked' : '' ?> class="w-4 h-4 text-blue-600 border-slate-300 rounded">
                        <label for="is_lab_required" class="text-xs font-medium text-slate-700 cursor-pointer">Require Lab?</label>
                    </div>
                    <button type="submit" name="<?= $is_edit ? 'update_course' : 'add_course' ?>" class="w-full bg-slate-800 hover:bg-blue-700 text-white font-medium py-3 rounded-lg shadow transition cursor-pointer uppercase text-xs tracking-wider">
                        <?= $is_edit ? "Update Database" : "Save Course" ?>
                    </button>
                </form>
            </section>

            <section class="lg:col-span-3 space-y-4 flex flex-col overflow-hidden text-black bg-white rounded-xl border border-slate-200 shadow-sm">
                <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row justify-between items-center gap-4 flex-shrink-0">
                    <form method="GET" action="manage_courses.php" class="flex items-center gap-2">
                        <select name="filter_year" class="border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium outline-none bg-slate-50">
                            <option value="all" <?= $filter_year === 'all' ? 'selected' : '' ?>>All Years</option>
                            <option value="2" <?= $filter_year == '2' ? 'selected' : '' ?>>Yr 2</option>
                            <option value="3" <?= $filter_year == '3' ? 'selected' : '' ?>>Yr 3</option>
                            <option value="4" <?= $filter_year == '4' ? 'selected' : '' ?>>Yr 4</option>
                            <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>
                                <option value="5" <?= $filter_year == '5' ? 'selected' : '' ?>>Yr 5</option>
                            <?php endif; ?>
                        </select>
                        <select name="filter_sem" class="border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium outline-none bg-slate-50">
                            <option value="all" <?= $filter_sem === 'all' ? 'selected' : '' ?>>All Semesters</option>
                            <option value="1" <?= $filter_sem == '1' ? 'selected' : '' ?>>Semester I</option>
                            <option value="2" <?= $filter_sem == '2' ? 'selected' : '' ?>>Semester II</option>
                        </select>
                        <button type="submit" class="bg-blue-600 text-white px-5 py-2 rounded-lg text-xs font-medium uppercase tracking-wider hover:bg-blue-700 transition">Filter</button>
                    </form>
                    <button id="edit-btn" onclick="goToEditPage()" disabled class="bg-slate-100 text-slate-500 font-medium px-6 py-2 rounded-lg border border-slate-200 text-xs transition-all cursor-not-allowed uppercase tracking-wider">
                        Edit Selected
                    </button>
                </div>
                <div class="overflow-x-auto overflow-y-auto flex-grow custom-scroll">
                    <table class="w-full border-collapse text-left text-sm select-none">
                        <thead class="bg-slate-50 text-slate-500 font-medium uppercase text-[10px] tracking-widest sticky top-0 z-10 shadow-sm">
                            <tr>
                                <th class="p-4 border-b border-slate-200">Course Code</th>
                                <th class="p-4 border-b border-slate-200">Title</th>
                                <th class="p-4 border-b border-slate-200 text-center">Cr.H | Lec | Lab</th>
                                <th class="p-4 border-b border-slate-200">Year / Sem</th>
                                <th class="p-4 border-b border-slate-200">Lab?</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php if (empty($courses)): ?>
                                <tr><td colspan="5" class="p-10 text-center text-slate-400 italic font-normal text-xs">No records found</td></tr>
                            <?php else: ?>
                                <?php foreach ($courses as $course): ?>
                                    <tr onclick="selectCourse(this, <?= $course['id'] ?>)" class="course-row hover:bg-blue-50/50 cursor-pointer transition">
                                        <td class="p-4 font-medium text-blue-600 font-mono"><?= htmlspecialchars($course['course_code']) ?></td>
                                        <td class="p-4 font-normal text-slate-800"><?= htmlspecialchars($course['course_title']) ?></td>
                                        <td class="p-4 text-center font-normal text-slate-500">
                                            <?= htmlspecialchars($course['credit_hour']) ?> | <?= htmlspecialchars($course['lec_hours']) ?> | <?= htmlspecialchars($course['lab_hours']) ?>
                                        </td>
                                        <td class="p-4 text-xs font-normal text-slate-500">Year <?= $course['year'] ?> • Sem <?= $course['semester'] ?></td>
                                        <td class="p-4">
                                            <?php if ($course['is_lab_required'] == 1): ?>
                                                <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full text-[9px] font-medium uppercase">Yes</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 bg-slate-100 text-slate-400 rounded-full text-[9px] font-medium uppercase">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

<script>
    let selectedCourseId = null;

    function toggleLabInput() {
        const checkbox = document.getElementById('is_lab_required');
        const labInput = document.getElementById('lab_hours_input');
        if (checkbox.checked) {
            labInput.disabled = false;
            labInput.classList.remove('bg-slate-50');
            labInput.classList.add('bg-white');
            if(labInput.value == 0) labInput.value = 3;
        } else {
            labInput.disabled = true;
            labInput.value = 0;
            labInput.classList.add('bg-slate-50');
            labInput.classList.remove('bg-white');
        }
    }

    function selectCourse(rowElement, courseId) {
        document.querySelectorAll('.course-row').forEach(row => {
            row.classList.remove('bg-blue-50', 'ring-1', 'ring-blue-100');
        });
        rowElement.classList.add('bg-blue-50', 'ring-1', 'ring-blue-100');
        selectedCourseId = courseId;
        const editBtn = document.getElementById('edit-btn');
        editBtn.disabled = false;
        editBtn.className = "bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2 rounded-lg shadow-md border border-blue-700 text-xs transition cursor-pointer opacity-100 uppercase tracking-wider";
    }

    function goToEditPage() {
        if (selectedCourseId) {
            window.location.href = `manage_courses.php?edit=${selectedCourseId}`;
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const successMsg = document.getElementById('success-msg') || document.getElementById('error-msg');
        if (successMsg) {
            setTimeout(() => {
                successMsg.style.opacity = '0';
                setTimeout(() => successMsg.remove(), 500);
            }, 3000);
        }
    });
</script>
</body>
</html>
