<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$user_dept = $_SESSION['dept_id'];

// 1. Select departments
if ($role === 'dept_head') {
    $d_stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $d_stmt->execute([$user_dept]);
    $depts = $d_stmt->fetchAll();
    $sel_dept = $user_dept;
} else {
    $depts = $pdo->query("SELECT * FROM departments ORDER BY dept_name ASC")->fetchAll();
    $sel_dept = isset($_GET['view_dept']) ? (int)$_GET['view_dept'] : 1;
}

$current_dept_stmt = $pdo->prepare("SELECT dept_code FROM departments WHERE id = ?");
$current_dept_stmt->execute([$sel_dept]);
$current_dept_code = $current_dept_stmt->fetchColumn();

$sel_year = isset($_GET['view_year']) ? $_GET['view_year'] : 'all';
$sel_sem  = isset($_GET['view_sem'])  ? $_GET['view_sem']  : 'all';

$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY room_number ASC")->fetchAll();

// 2. Build Query - Order by Year, Semester and Exam Type to ensure separation
$sql = "
    SELECT e.*, c.course_title, c.course_code, d.dept_name, d.dept_code, i.full_name, r.room_number
    FROM exam_schedules e
    JOIN courses c ON e.course_id = c.id
    JOIN departments d ON e.dept_id = d.id
    JOIN instructors i ON e.instructor_id = i.id
    LEFT JOIN classrooms r ON e.room_id = r.id
    WHERE e.dept_id = ?
";
$params = [$sel_dept];

if ($sel_year !== 'all') {
    $sql .= " AND e.year = ?";
    $params[] = (int)$sel_year;
}
if ($sel_sem !== 'all') {
    $sql .= " AND e.semester = ?";
    $params[] = (int)$sel_sem;
}

// Order by Year, Semester, AND Exam Type first, then Date
$sql .= " ORDER BY e.year ASC, e.semester ASC, e.exam_type ASC, e.exam_date ASC, e.exam_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exams = $stmt->fetchAll();

// Check if exam schedule is already submitted for this year/semester (prevent double submission)
$is_exam_submitted = false;
if ($sel_year !== 'all' && $sel_sem !== 'all') {
    $check_exam_status = $pdo->prepare("SELECT status FROM exam_schedules WHERE dept_id = ? AND year = ? AND semester = ? LIMIT 1");
    $check_exam_status->execute([$sel_dept, (int)$sel_year, (int)$sel_sem]);
    $exam_current_status = $check_exam_status->fetchColumn();
    if ($exam_current_status && in_array($exam_current_status, ['Pending', 'Approved'], true)) {
        $is_exam_submitted = true;
    }
}

// 3. Group exams by Year, Semester AND Exam Type for separate tables
$grouped_exams = [];
foreach ($exams as $exam) {
    // Unique key including Exam Type to force separate tables
    $group_key = "Year " . $exam['year'] . " - Semester " . $exam['semester'] . " (" . $exam['exam_type'] . ")";
    $grouped_exams[$group_key][] = $exam;
}

// Get tomorrow's date for date picker min attribute
$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Timetable - EduFlow DB</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen p-6 text-slate-800 antialiased overflow-hidden flex flex-col">
    <div class="max-w-full mx-auto space-y-6 w-full flex flex-col h-[calc(100vh-3rem)]">
        
        <header class="flex justify-between items-center bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex-shrink-0">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Debre Berhan University</h1>
                <p class="text-sm text-slate-500 mt-1">College of Computing - Exam Schedule Management</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="exportToPDF()" class="bg-black hover:bg-rose-700 text-white text-xs font-bold px-4 py-2 rounded-lg transition shadow-sm cursor-pointer">📄 Export PDF</button>
                <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline">← Back to Dashboard</a>
            </div>
        </header>

        <?php if (isset($_GET['msg'])): ?>
            <div id="success-msg" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex-shrink-0 transition-opacity duration-500">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 <?= $role === 'dept_head' ? 'lg:grid-cols-3' : 'grid-cols-1' ?> gap-6 flex-grow overflow-hidden">
            
            <?php if ($role === 'dept_head'): ?>
<section class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col overflow-hidden h-full max-h-full">

    <!-- Title -->
    <h2 class="text-lg font-semibold mb-4 text-slate-900 flex-shrink-0">
        Generate Exam Schedule
    </h2>

    <!-- SCROLLABLE FORM AREA -->
    <div class="flex-grow overflow-y-auto custom-scroll pr-2">

        <form action="generate_exam.php" method="POST" class="space-y-4 pb-4">

            <input type="hidden" name="dept_id" value="<?= $user_dept ?>">

            <!-- Department -->
            <div>

                <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                    Department
                </label>

                <input
                    type="text"
                    readonly
                    value="<?= htmlspecialchars($depts[0]['dept_name'] ?? '') ?>"
                    class="w-full border border-slate-200 rounded-xl p-3 bg-slate-50 text-slate-500 font-medium cursor-not-allowed"
                >

            </div>

            <!-- Year & Semester -->
            <div class="grid grid-cols-2 gap-4">

                <div>

                    <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                        Year
                    </label>

                    <select
                        name="year"
                        class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >

                        <option value="2">Year 2</option>
                        <option value="3">Year 3</option>
                        <option value="4">Year 4</option>

                        <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>

                            <option value="5">Year 5</option>

                        <?php endif; ?>

                    </select>

                </div>

                <div>

                    <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                        Semester
                    </label>

                    <select
                        name="semester"
                        class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >

                        <option value="1">Semester I</option>
                        <option value="2">Semester II</option>

                    </select>

                </div>

            </div>

            <!-- Exam Type & Room -->
            <div class="grid grid-cols-2 gap-4">

                <div>

                    <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                        Exam Type
                    </label>

                    <select
                        name="exam_type"
                        required
                        class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >

                        <option value="Mid Exam">Mid Exam</option>
                        <option value="Final Exam">Final Exam</option>

                    </select>

                </div>

                <div>

                    <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                        Select Room
                    </label>

                    <select
                        name="room_id"
                        required
                        class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                    >

                        <option value="">
                            Select Room
                        </option>

                        <?php foreach ($classrooms as $room): ?>

                            <option value="<?= $room['id'] ?>">
                                Room <?= htmlspecialchars($room['room_number']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <!-- Start Date -->
            <div>

                <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                    Exam Start Date
                </label>

                <input
                    type="date"
                    name="start_date"
                    min="<?= $tomorrow ?>"
                    required
                    class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                >

            </div>

            <!-- Exclude Date -->
            <div>

                <label class="block text-xs font-bold uppercase text-red-600 mb-2 tracking-wider">
                    Exclude Specific Date
                </label>

                <input
                    type="date"
                    name="exclude_date"
                    min="<?= $tomorrow ?>"
                    class="w-full border border-red-200 rounded-xl p-3 bg-red-50/40 focus:ring-2 focus:ring-red-400 outline-none"
                >

            </div>

            <!-- Gap -->
            <div>

                <label class="block text-xs font-medium uppercase text-slate-700 mb-2 tracking-wider">
                    Gap Between Exams
                </label>

                <select
                    name="gap_days"
                    class="w-full border border-slate-300 rounded-xl p-3 bg-white focus:ring-2 focus:ring-blue-500 outline-none"
                >

                    <option value="0">0 Days</option>
                    <option value="1">1 Day</option>
                    <option value="2">2 Days</option>

                </select>

            </div>

            <!-- Submit -->
            <button
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl shadow transition-all duration-300 cursor-pointer uppercase tracking-wider text-xs"
            >
                Generate Exam Schedule
            </button>

        </form>

    </div>

    <!-- Fixed Bottom Message Area -->
    <div id="exam-status-msg" class="mt-4 pt-4 border-t border-slate-100 flex-shrink-0"></div>

    <!-- Fixed Bottom Button -->
    <form id="submit-exam-form" class="mt-4 pt-4 border-t border-slate-100 flex-shrink-0">

        <input type="hidden" name="type" value="exam">
        <input type="hidden" name="year" value="<?= $sel_year ?>">
        <input type="hidden" name="semester" value="<?= $sel_sem ?>">
        <input type="hidden" name="ajax" value="1">

        <button
            type="submit"
            id="submit-exam-btn"
            <?= $is_exam_submitted ? 'disabled' : '' ?>
            class="w-full <?= $is_exam_submitted ? 'bg-slate-400 cursor-not-allowed' : 'bg-amber-600 hover:bg-amber-700 cursor-pointer' ?> text-white font-medium py-3 rounded-xl shadow transition"
        >
            <?= $is_exam_submitted ? '✓ Already Submitted' : 'Send Exams to College Dean' ?>
        </button>

    </form>

    <script>
    document.getElementById('submit-exam-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('submit-exam-btn');
        const statusMsg = document.getElementById('exam-status-msg');
        
        btn.disabled = true;
        btn.classList.add('opacity-50');
        statusMsg.innerHTML = '<div class="p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-sm">Submitting...</div>';
        
        const formData = new FormData(this);
        
        fetch('submit_for_approval.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusMsg.innerHTML = '<div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">✓ ' + data.message + '</div>';
                btn.disabled = true;
                btn.textContent = '✓ Already Submitted';
                btn.classList.remove('bg-amber-600', 'hover:bg-amber-700', 'cursor-pointer');
                btn.classList.add('bg-slate-400', 'cursor-not-allowed');
            } else {
                statusMsg.innerHTML = '<div class="p-3 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">✗ ' + data.message + '</div>';
                btn.disabled = false;
                btn.classList.remove('opacity-50');
            }
        })
        .catch(error => {
            statusMsg.innerHTML = '<div class="p-3 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">✗ Error: ' + error.message + '</div>';
            btn.disabled = false;
            btn.classList.remove('opacity-50');
        });
    });
    </script>

</section>
            <?php endif; ?>

            <section class="<?= $role === 'dept_head' ? 'lg:col-span-2' : 'w-full' ?> bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col overflow-hidden">
                <div class="flex justify-between items-center mb-6 flex-shrink-0">
                    <h2 class="text-lg font-bold text-slate-900">Exam Schedule Viewer</h2>
                    <form method="GET" class="flex gap-2">
                        <?php if ($role === 'college_dean'): ?>
                            <select name="view_dept" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer">
                                <?php foreach ($depts as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $sel_dept == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['dept_code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        
                        <select name="view_year" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer">
                            <option value="all" <?= $sel_year === 'all' ? 'selected' : '' ?>>All Years</option>
                            <option value="2" <?= $sel_year === '2' ? 'selected' : '' ?>>Yr 2</option>
                            <option value="3" <?= $sel_year === '3' ? 'selected' : '' ?>>Yr 3</option>
                            <option value="4" <?= $sel_year === '4' ? 'selected' : '' ?>>Yr 4</option>
                            <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>
                                <option value="5" <?= $sel_year === '5' ? 'selected' : '' ?>>Yr 5</option>
                            <?php endif; ?>
                        </select>
                        
                        <select name="view_sem" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer">
                            <option value="all" <?= $sel_sem === 'all' ? 'selected' : '' ?>>All Semesters</option>
                            <option value="1" <?= $sel_sem === '1' ? 'selected' : '' ?>>Sem I</option>
                            <option value="2" <?= $sel_sem === '2' ? 'selected' : '' ?>>Sem II</option>
                        </select>
                        
                        <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium px-4 py-1.5 rounded-lg cursor-pointer transition">Filter</button>
                    </form>
                </div>

                <div id="export-container" class="flex-grow overflow-y-auto custom-scroll pr-2 space-y-8">
                    <?php if (empty($grouped_exams)): ?>
                        <div class="p-8 text-center text-slate-400 italic bg-slate-50 rounded-lg border border-slate-200">
                            No exams scheduled yet for the selected filters.
                        </div>
                    <?php else: ?>
                        <?php foreach ($grouped_exams as $label => $exam_list): ?>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <h3 class="inline-block px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded shadow-sm">
                                            <?= htmlspecialchars($label) ?>
                                        </h3>
                                        <span class="px-4 py-2 bg-indigo-50 text-indigo-700 text-[11px] font-bold rounded border border-indigo-100 italic whitespace-nowrap">Room: <?= htmlspecialchars($exam_list[0]['room_number'] ?? 'N/A') ?></span>
                                    </div>
                                    <span class="px-3 py-1 text-[10px] rounded font-black uppercase tracking-wider border <?= $exam_list[0]['status'] === 'Approved' ? 'bg-emerald-500 text-white border-emerald-600' : 'bg-amber-400 text-white border-amber-500' ?>">
                                        <?= $exam_list[0]['status'] ?>
                                    </span>
                                </div>
                                <div class="overflow-x-auto border border-slate-200 rounded-lg shadow-sm">
                                    <table class="export-table w-full border-collapse text-left text-sm">
                                        <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-widest border-b border-slate-200">
                                            <tr>
                                                <th class="p-4">Course Details</th>
                                                <th class="p-4">Invigilator (Instructor)</th>
                                                <th class="p-4 text-center">Date</th>
                                                <th class="p-4 text-center">Time Slot</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 bg-white">
                                            <?php foreach ($exam_list as $exam): ?>
                                                <tr class="hover:bg-slate-50 transition-colors">
                                                    <td class="p-4">
                                                        <div class="font-bold text-slate-900 leading-tight"><?= htmlspecialchars($exam['course_title']) ?></div>
                                                        <div class="text-[10px] text-slate-500 mt-0.5 font-medium uppercase tracking-tighter italic"><?= htmlspecialchars($exam['course_code']) ?></div>
                                                    </td>
                                                    <td class="p-4">
                                                        <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded text-xs font-semibold border border-slate-200 shadow-sm">
                                                            👤 <?= htmlspecialchars($exam['full_name']) ?>
                                                        </span>
                                                    </td>
                                                    <td class="p-4 text-center text-slate-600 font-medium whitespace-nowrap"><?= date('D, d M Y', strtotime($exam['exam_date'])) ?></td>
                                                    <td class="p-4 text-center">
                                                        <span class="px-3 py-1 bg-blue-50 text-blue-700 border border-blue-100 rounded-full text-[11px] font-black whitespace-nowrap">
                                                            <?= ($exam['exam_time'] == '09:00:00') ? '03:00 LT' : '08:00 LT' ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        const successMsg = document.getElementById('success-msg');
        if (successMsg) {
            setTimeout(() => {
                successMsg.style.opacity = '0';
                setTimeout(() => successMsg.remove(), 500);
            }, 2000);
        }
    });
    function exportToPDF() {
        const element = document.getElementById('export-container');
        const options = {
            margin: [10, 5, 10, 5],
            filename: 'DBU_Exam_Schedule.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, letterRendering: true },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(options).from(element).save();
    }
</script>
</body>
</html>
