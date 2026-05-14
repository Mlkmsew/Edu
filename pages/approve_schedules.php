<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

// Check if user is logged in and has the correct role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'college_dean') {
    die("Access denied.");
}

// 1. Fetch all departments for the Dean's selection filter
$all_depts = $pdo->query("SELECT * FROM departments ORDER BY dept_name ASC")->fetchAll();

// 2. Accept filters from GET request (Defaults to 'all')
$sel_dept = isset($_GET['view_dept']) ? $_GET['view_dept'] : 'all';
$sel_year = isset($_GET['view_year']) ? $_GET['view_year'] : 'all';
$sel_sem  = isset($_GET['view_sem'])  ? $_GET['view_sem']  : 'all';

// --- 3. Prepare Query for Pending Class Timetables ---
$sql_time = "SELECT DISTINCT t.dept_id, t.year, t.semester, d.dept_name, d.dept_code
             FROM timetables t
             JOIN departments d ON t.dept_id = d.id
             WHERE t.status = 'Pending'";
$params_time = [];

if ($sel_dept !== 'all') {
    $sql_time .= " AND t.dept_id = ?";
    $params_time[] = $sel_dept;
}
if ($sel_year !== 'all') {
    $sql_time .= " AND t.year = ?";
    $params_time[] = $sel_year;
}
if ($sel_sem !== 'all') {
    $sql_time .= " AND t.semester = ?";
    $params_time[] = $sel_sem;
}
$sql_time .= " ORDER BY d.dept_name ASC, t.year ASC";
$stmt_time = $pdo->prepare($sql_time);
$stmt_time->execute($params_time);
$pending_timetables = $stmt_time->fetchAll();

// --- 4. Prepare Query for Pending Exam Schedules ---
$sql_exam = "SELECT DISTINCT e.dept_id, e.year, e.semester, d.dept_name, d.dept_code
             FROM exam_schedules e
             JOIN departments d ON e.dept_id = d.id
             WHERE e.status = 'Pending'";
$params_exam = [];

if ($sel_dept !== 'all') {
    $sql_exam .= " AND e.dept_id = ?";
    $params_exam[] = $sel_dept;
}
if ($sel_year !== 'all') {
    $sql_exam .= " AND e.year = ?";
    $params_exam[] = $sel_year;
}
if ($sel_sem !== 'all') {
    $sql_exam .= " AND e.semester = ?";
    $params_exam[] = $sel_sem;
}
$sql_exam .= " ORDER BY d.dept_name ASC, e.year ASC";
$stmt_exam = $pdo->prepare($sql_exam);
$stmt_exam->execute($params_exam);
$pending_exams = $stmt_exam->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approvals - EduFlow DB</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 min-h-screen p-6 text-slate-800 antialiased">
    <div class="max-w-5xl mx-auto space-y-6">
        
        <header class="flex justify-between items-center bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">College Dean Approval Panel</h1>
                <p class="text-sm text-slate-500 mt-1">Select filters to approve or reject pending schedules</p>
            </div>
            <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline">← Back to Dashboard</a>
        </header>

        <!-- Filter Form -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-2">Select Department</label>
                    <select name="view_dept" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all" <?= $sel_dept == 'all' ? 'selected' : '' ?>>All Departments</option>
                        <?php foreach ($all_depts as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= $sel_dept == $d['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['dept_name'] ?? $d['dept_code']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-2">Year</label>
                    <select name="view_year" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm bg-white focus:outline-none">
                        <option value="all" <?= $sel_year == 'all' ? 'selected' : '' ?>>All Years</option>
                        <option value="1" <?= $sel_year == "1" ? 'selected' : '' ?>>Year 1</option>
                        <option value="2" <?= $sel_year == "2" ? 'selected' : '' ?>>Year 2</option>
                        <option value="3" <?= $sel_year == "3" ? 'selected' : '' ?>>Year 3</option>
                        <option value="4" <?= $sel_year == "4" ? 'selected' : '' ?>>Year 4</option>
                        <option value="5" <?= $sel_year == "5" ? 'selected' : '' ?>>Year 5</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-2">Semester</label>
                    <select name="view_sem" class="w-full border border-slate-300 rounded-lg p-2.5 text-sm bg-white focus:outline-none">
                        <option value="all" <?= $sel_sem == 'all' ? 'selected' : '' ?>>All Semesters</option>
                        <option value="1" <?= $sel_sem == "1" ? 'selected' : '' ?>>Semester I</option>
                        <option value="2" <?= $sel_sem == "2" ? 'selected' : '' ?>>Semester II</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium p-2.5 rounded-lg transition cursor-pointer">
                        Filter Schedules
                    </button>
                </div>
            </form>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Pending Class Timetables Section -->
            <section class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">Pending Class Timetables</h2>
                <?php if (empty($pending_timetables)): ?>
                    <p class="text-slate-400 italic text-sm py-2">No pending class timetables found for the selected filter.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($pending_timetables as $t): ?>
                            <div class="flex justify-between items-center bg-slate-50 border border-slate-200 p-3 rounded-lg">
                                <div>
                                    <p class="text-sm font-bold text-slate-900"><?= htmlspecialchars($t['dept_name']) ?></p>
                                    <p class="text-xs text-slate-500 mt-0.5">Year <?= $t['year'] ?> - Sem <?= $t['semester'] ?></p>
                                    <a href="index.php?view_dept=<?= $t['dept_id'] ?>&view_year=<?= $t['year'] ?>&view_sem=<?= $t['semester'] ?>" 
                                       target="_blank" class="text-blue-600 hover:underline text-xs font-medium mt-1 inline-block">
                                       🔍 View Preview
                                    </a>
                                </div>
                                <!-- የፎርም አድራሻው ወደ approve_action.php መሆኑን አረጋግጥ -->
                                <form action="approve_action.php" method="POST" class="flex gap-2">
                                    <input type="hidden" name="dept_id" value="<?= $t['dept_id'] ?>">
                                    <input type="hidden" name="year" value="<?= $t['year'] ?>">
                                    <input type="hidden" name="semester" value="<?= $t['semester'] ?>">
                                    <input type="hidden" name="type" value="timetable">
                                    <button type="submit" name="action" value="approve" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-3 py-1.5 rounded cursor-pointer transition shadow-sm">Approve</button>
                                    <button type="submit" name="action" value="reject" class="bg-red-600 hover:bg-red-700 text-white font-medium text-xs px-3 py-1.5 rounded cursor-pointer transition shadow-sm">Reject</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Pending Exam Schedules Section -->
            <section class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">Pending Exam Schedules</h2>
                <?php if (empty($pending_exams)): ?>
                    <p class="text-slate-400 italic text-sm py-2">No pending exam schedules found for the selected filter.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($pending_exams as $e): ?>
                            <div class="flex justify-between items-center bg-slate-50 border border-slate-200 p-3 rounded-lg">
                                <div>
                                    <p class="text-sm font-bold text-slate-900"><?= htmlspecialchars($e['dept_name']) ?></p>
                                    <p class="text-xs text-slate-500 mt-0.5">Year <?= $e['year'] ?> - Sem <?= $e['semester'] ?></p>
                                    <a href="view_exams.php?view_dept=<?= $e['dept_id'] ?>&view_year=<?= $e['year'] ?>&view_sem=<?= $e['semester'] ?>" 
                                       target="_blank" class="text-blue-600 hover:underline text-xs font-medium mt-1 inline-block">
                                       🔍 View Preview
                                    </a>
                                </div>
                                <form action="approve_action.php" method="POST" class="flex gap-2">
                                    <input type="hidden" name="dept_id" value="<?= $e['dept_id'] ?>">
                                    <input type="hidden" name="year" value="<?= $e['year'] ?>">
                                    <input type="hidden" name="semester" value="<?= $e['semester'] ?>">
                                    <input type="hidden" name="type" value="exam">
                                    <button type="submit" name="action" value="approve" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-3 py-1.5 rounded cursor-pointer transition shadow-sm">Approve</button>
                                    <button type="submit" name="action" value="reject" class="bg-red-600 hover:bg-red-700 text-white font-medium text-xs px-3 py-1.5 rounded cursor-pointer transition shadow-sm">Reject</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>
