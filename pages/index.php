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
    $sel_dept = isset($_GET['view_dept']) ? $_GET['view_dept'] : 'all';
}

// NEW: Fetch and identify the selected department code to enable 5th year option for Software Engineering
$current_dept_code = '';
if ($sel_dept !== 'all') {
    $current_dept_stmt = $pdo->prepare("SELECT dept_code FROM departments WHERE id = ?");
    $current_dept_stmt->execute([(int)$sel_dept]);
    $current_dept_code = $current_dept_stmt->fetchColumn();
}

$sel_year = isset($_GET['view_year']) ? $_GET['view_year'] : 'all';
$sel_sem  = isset($_GET['view_sem'])  ? $_GET['view_sem']  : 'all';

// 2. Fetch the timetable - Pulling instructor strictly from the courses link
$sql = "
    SELECT t.*, 
            c.course_title, c.course_code, c.credit_hour, c.lab_hours as course_lab_hours, 
            i.full_name, i.phone_number, 
            r.room_number, d.dept_name
    FROM timetables t
    JOIN courses c ON t.course_id = c.id
    LEFT JOIN instructors i ON c.instructor_id = i.id 
    JOIN classrooms r ON t.room_id = r.id
    JOIN departments d ON t.dept_id = d.id
    WHERE 1=1
";
$params = [];

if ($sel_dept !== 'all') {
    $sql .= " AND t.dept_id = ?";
    $params[] = (int)$sel_dept;
}

if ($sel_year !== 'all') {
    $sql .= " AND t.year = ?";
    $params[] = (int)$sel_year;
}

if ($sel_sem !== 'all') {
    $sql .= " AND t.semester = ?";
    $params[] = (int)$sel_sem;
}

$sql .= " ORDER BY d.dept_name ASC, t.year ASC, t.semester ASC, FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$schedule_entries = $stmt->fetchAll();

// Check if timetable is already submitted for this year/semester (prevent double submission)
$is_submitted = false;
if ($sel_year !== 'all' && $sel_sem !== 'all' && $sel_dept !== 'all') {
    $check_status = $pdo->prepare("SELECT status FROM timetables WHERE dept_id = ? AND year = ? AND semester = ? LIMIT 1");
    $check_status->execute([(int)$sel_dept, (int)$sel_year, (int)$sel_sem]);
    $current_status = $check_status->fetchColumn();
    if ($current_status && in_array($current_status, ['Pending', 'Approved'], true)) {
        $is_submitted = true;
    }
}

// --- Conflict Detection ---
$all_slots_usage = [];
foreach ($schedule_entries as $entry) {
    $key = $entry['day_of_week'] . '|' . $entry['time_slot'] . '|' . $entry['room_id'];
    if (!isset($all_slots_usage[$key])) {
        $all_slots_usage[$key] = 0;
    }
    $all_slots_usage[$key]++;
}

// 3. Multi-level Grouping (Dept -> Year/Sem Group -> Day -> Slot)
$timetable_grid = [];
$course_details_per_group = []; 

foreach ($schedule_entries as $entry) {
    $dept_name = $entry['dept_name'];
    $yr = $entry['year'];
    $sm = $entry['semester'];
    $day = $entry['day_of_week'];
    $slot = $entry['time_slot'];
    
    // FIX: Added 'Year' label to clarify the timetable grouping
    $group_key = "Year $yr - Semester $sm"; 
    $timetable_grid[$dept_name][$group_key][$day][$slot][] = $entry;

    // Use instructor from the JOIN (which is based on the course table instructor_id)
    $instructor_display = !empty($entry['full_name']) ? $entry['full_name'] : "Not Assigned";
    $phone_display = !empty($entry['phone_number']) ? $entry['phone_number'] : "N/A";

    $course_details_per_group[$dept_name][$group_key][$entry['course_id']] = [
        'code' => $entry['course_code'],
        'title' => $entry['course_title'],
        'credit' => $entry['credit_hour'],
        'lab' => $entry['course_lab_hours'],
        'instructor' => $instructor_display,
        'phone' => $phone_display,
        'dept_id' => $entry['dept_id'], 
        'year' => $yr,
        'semester' => $sm
    ];
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

$slots = [
    '02:30 - 03:20', '03:25 - 04:15', '04:20 - 05:10', '05:15 - 06:05',
    '07:30 - 08:20', '08:25 - 09:15', '09:20 - 10:10', '10:15 - 11:05'
];

/**
 * --- DYNAMIC COLOR LOGIC ---
 */
function getCourseColor($course_code) {
    $colors = [
        'bg-blue-100 border-blue-400 text-blue-900 shadow-sm hover:shadow-md',
        'bg-cyan-100 border-cyan-400 text-cyan-900 shadow-sm hover:shadow-md',
        'bg-teal-100 border-teal-400 text-teal-900 shadow-sm hover:shadow-md',
        'bg-emerald-100 border-emerald-400 text-emerald-900 shadow-sm hover:shadow-md',
        'bg-lime-100 border-lime-400 text-lime-900 shadow-sm hover:shadow-md',
        'bg-indigo-100 border-indigo-400 text-indigo-900 shadow-sm hover:shadow-md',
        'bg-violet-100 border-violet-400 text-violet-900 shadow-sm hover:shadow-md',
        'bg-purple-100 border-purple-400 text-purple-900 shadow-sm hover:shadow-md',
        'bg-sky-100 border-sky-400 text-sky-900 shadow-sm hover:shadow-md',
        'bg-slate-100 border-slate-400 text-slate-900 shadow-sm hover:shadow-md',
        'bg-fuchsia-100 border-fuchsia-400 text-fuchsia-900 shadow-sm hover:shadow-md',
        'bg-green-100 border-green-400 text-green-900 shadow-sm hover:shadow-md',
        'bg-blue-200 border-blue-500 text-blue-900 shadow-sm hover:shadow-md',
        'bg-cyan-200 border-cyan-500 text-cyan-900 shadow-sm hover:shadow-md',
        'bg-teal-200 border-teal-500 text-teal-900 shadow-sm hover:shadow-md',
        'bg-emerald-200 border-emerald-500 text-emerald-900 shadow-sm hover:shadow-md'
    ];
    $hash = crc32($course_code);
    return $colors[abs($hash) % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Timetable - EduFlow DBU</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .timetable-cell { min-width: 140px; }
        .pdf-page { page-break-after: always; page-break-inside: avoid; }
        .pdf-page:last-child { page-break-after: auto; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen p-6 text-slate-800 antialiased overflow-hidden flex flex-col">
    <div class="max-w-full mx-auto space-y-6 w-full flex flex-col h-[calc(100vh-3rem)]">
        
        <header class="flex justify-between items-center bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex-shrink-0">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Debre Berhan University</h1>
                <p class="text-sm text-slate-500 mt-1">College of Computing - Class Timetable Management</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="exportTimetablePDF()" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2 rounded-lg transition shadow-sm cursor-pointer">📄 Export PDF</button>
                <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline">← Back to Dashboard</a>
            </div>
        </header>

        <?php if (isset($_GET['msg'])): ?>
            <div id="status-alert" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex-shrink-0 transition-opacity duration-500">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
            <script>setTimeout(() => { const el = document.getElementById('status-alert'); if(el) { el.style.opacity = '0'; setTimeout(() => el.remove(), 500); } }, 2000);</script>
        <?php endif; ?>

        <div class="grid grid-cols-1 <?= $role === 'dept_head' ? 'lg:grid-cols-4' : 'grid-cols-1' ?> gap-6 flex-grow overflow-hidden">
            
            <?php if ($role === 'dept_head'): ?>
                <section class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-fit flex-shrink-0">
                    <h2 class="text-lg font-semibold mb-4 text-slate-900 font-bold">Generate Timetable</h2>
                    <form action="generate.php" method="POST" class="space-y-4">
                        <input type="hidden" name="dept_id" value="<?= $user_dept ?>">
                        <div>
                            <label class="block text-xs font-medium uppercase text-slate-700 mb-2">Department</label>
                            <input type="text" readonly value="<?= htmlspecialchars($depts[0]['dept_name'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg p-2.5 bg-slate-50 text-slate-500 font-medium cursor-not-allowed">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium uppercase text-slate-700 mb-2">Year</label>
                                <select name="year" class="w-full border border-slate-300 rounded-lg p-2.5 bg-white outline-none">
                                    <option value="2">Year 2</option>
                                    <option value="3">Year 3</option>
                                    <option value="4">Year 4</option>
                                    <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>
                                        <option value="5">Year 5</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium uppercase text-slate-700 mb-2">Semester</label>
                                <select name="semester" class="w-full border border-slate-300 rounded-lg p-2.5 bg-white outline-none">
                                    <option value="1">Semester I</option>
                                    <option value="2">Semester II</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow transition cursor-pointer">
                            Generate & Draft
                        </button>
                    </form>

                    <div id="timetable-status-msg" class="mt-4 pt-4 border-t border-slate-100"></div>
                    <form id="submit-approval-form" class="mt-4 pt-4 border-t border-slate-100">
                        <input type="hidden" name="type" value="timetable">
                        <input type="hidden" name="year" value="<?= $sel_year ?>">
                        <input type="hidden" name="semester" value="<?= $sel_sem ?>">
                        <input type="hidden" name="ajax" value="1">
                        <button type="submit" id="submit-approval-btn" <?= $is_submitted ? 'disabled' : '' ?> class="w-full <?= $is_submitted ? 'bg-slate-400 cursor-not-allowed' : 'bg-amber-600 hover:bg-amber-700 cursor-pointer' ?> text-white font-bold py-3 rounded-lg shadow transition">
                            <?= $is_submitted ? '✓ Already Submitted' : 'Submit for Approval' ?>
                        </button>
                    </form>

                    <script>
                    document.getElementById('submit-approval-form').addEventListener('submit', function(e) {
                        e.preventDefault();
                        const btn = document.getElementById('submit-approval-btn');
                        const statusMsg = document.getElementById('timetable-status-msg');
                        
                        btn.disabled = true;
                        btn.classList.add('opacity-50');
                        statusMsg.innerHTML = '<div class="p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-sm">Submitting...</div>';
                        
                        const formData = new FormData(this);
                        
                        fetch('../submit_for_approval.php', {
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
                                statusMsg.innerHTML = '';
                                btn.disabled = false;
                                btn.classList.remove('opacity-50');
                            }
                        })
                        .catch(error => {
                            statusMsg.innerHTML = '';
                            btn.disabled = false;
                            btn.classList.remove('opacity-50');
                        });
                    });
                    </script>
                </section>
            <?php endif; ?>

            <section class="<?= $role === 'dept_head' ? 'lg:col-span-3' : 'w-full' ?> bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col overflow-hidden">
                <div class="flex justify-between items-center mb-6 flex-shrink-0">
                    <h2 class="text-lg font-bold text-slate-900">Timetable Viewer</h2>
                    <form method="GET" action="index.php" class="flex gap-2">
                        <?php if ($role === 'college_dean'): ?>
                            <select name="view_dept" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer outline-none">
                                <option value="all" <?= $sel_dept === 'all' ? 'selected' : '' ?>>All Departments</option>
                                <?php foreach ($depts as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $sel_dept == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['dept_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        <select name="view_year" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer outline-none">
                            <option value="all" <?= $sel_year === 'all' ? 'selected' : '' ?>>All Years</option>
                            <option value="2" <?= $sel_year == '2' ? 'selected' : '' ?>>Yr 2</option>
                            <option value="3" <?= $sel_year == '3' ? 'selected' : '' ?>>Yr 3</option>
                            <option value="4" <?= $sel_year == '4' ? 'selected' : '' ?>>Yr 4</option>
                            <?php if($current_dept_code === 'SE' || $current_dept_code === 'Software Engineering'): ?>
                                <option value="5" <?= $sel_year == '5' ? 'selected' : '' ?>>Yr 5</option>
                            <?php endif; ?>
                        </select>
                        <select name="view_sem" class="border border-slate-300 rounded-lg px-2 py-1 text-sm bg-white cursor-pointer outline-none">
                            <option value="all" <?= $sel_sem === 'all' ? 'selected' : '' ?>>All Semesters</option>
                            <option value="1" <?= $sel_sem === '1' ? 'selected' : '' ?>>Sem I</option>
                            <option value="2" <?= $sel_sem === '2' ? 'selected' : '' ?>>Sem II</option>
                        </select>
                        <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold px-4 py-1.5 rounded-lg transition cursor-pointer">Filter</button>
                    </form>
                </div>

                <div id="export-container" class="overflow-y-auto flex-grow custom-scroll pr-2 space-y-12">
                    <?php if (empty($timetable_grid)): ?>
                        <div class="p-8 text-center text-slate-400 italic bg-slate-50 rounded-lg border border-slate-200 font-medium">
                            No timetables found for the selected filter.
                        </div>
                    <?php else: ?>
                        <?php foreach ($timetable_grid as $dept_name => $groups): ?>
                            <?php foreach ($groups as $label => $days_data): ?>
                                <div class="space-y-4 bg-slate-50/50 p-4 rounded-2xl border border-slate-100 pdf-page">
                                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                        <div class="flex items-center gap-3">
                                            <span class="px-3 py-1 bg-blue-600 text-white text-[10px] font-black rounded uppercase tracking-tighter shadow-sm"><?= htmlspecialchars($dept_name) ?></span>
                                            <span class="px-3 py-1 bg-slate-800 text-white text-[10px] font-black rounded uppercase tracking-tighter shadow-sm"><?= htmlspecialchars($label) ?></span>
                                            
                                            <?php 
                                                preg_match('/Year (\d+) - Semester (\d+)/', $label, $matches);
                                                $curr_yr = $matches[1] ?? 0;
                                                $curr_sm = $matches[2] ?? 0;

                                                $p_stmt = $pdo->prepare("
                                                    SELECT r1.room_number as lec_room, r2.room_number as lab_room 
                                                    FROM room_preferences rp
                                                    LEFT JOIN classrooms r1 ON rp.lecture_room_id = r1.id
                                                    LEFT JOIN classrooms r2 ON rp.lab_room_id = r2.id
                                                    WHERE rp.dept_id = (SELECT id FROM departments WHERE dept_name = ? LIMIT 1)
                                                      AND rp.year = ? AND rp.semester = ?
                                                ");
                                                $p_stmt->execute([$dept_name, $curr_yr, $curr_sm]);
                                                $prefs = $p_stmt->fetch(PDO::FETCH_ASSOC);
                                                
                                                $lec_display = $prefs['lec_room'] ?? "Not Set";
                                                $lab_display = $prefs['lab_room'] ?? "Not Set";
                                                
                                                $group_status = "Pending";
                                                $g_dept_id = 0; $g_year = 0; $g_sem = 0;
                                                foreach($days_data as $ds) foreach($ds as $se) foreach($se as $entry) {
                                                    $group_status = $entry['status'];
                                                    $g_dept_id = $entry['dept_id'];
                                                    $g_year = $entry['year'];
                                                    $g_sem = $entry['semester'];
                                                }
                                            ?>
                                            <span class="px-2 py-1 bg-indigo-50 text-indigo-700 text-[9px] font-bold rounded border border-indigo-100 italic">Lecture Room: <?= htmlspecialchars($lec_display) ?></span>
                                            <span class="px-2 py-1 bg-rose-50 text-rose-700 text-[9px] font-bold rounded border border-rose-100 italic">Lab Room: <?= htmlspecialchars($lab_display) ?></span>
                                        </div>
                                        <span class="text-[9px] font-black px-3 py-1 rounded shadow-sm border <?= $group_status === 'Approved' ? 'bg-emerald-500 text-white' : ($group_status === 'Rejected' ? 'bg-rose-600 text-white' : 'bg-amber-400 text-white') ?>">
                                            <?= strtoupper($group_status) ?>
                                        </span>
                                    </div>

                                    <div class="overflow-x-auto border border-slate-200 rounded-xl shadow-sm bg-white custom-scroll">
                                        <table class="export-table w-full border-collapse text-left text-[11px]">
                                            <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-widest border-b border-slate-200">
                                                <tr>
                                                    <th class="border-r border-slate-200 p-3 w-24 bg-slate-50 text-center">Day</th>
                                                    <?php foreach ($slots as $slot): ?>
                                                        <th class="border-r border-slate-200 p-3 text-center timetable-cell"><?= $slot ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-200">
                                                <?php foreach ($days as $day): ?>
                                                    <tr>
                                                        <td class="border-r border-slate-200 p-3 font-bold bg-slate-50 text-center uppercase tracking-tighter text-slate-500"><?= $day ?></td>
                                                        <?php foreach ($slots as $slot): ?>
                                                            <td class="border-r border-slate-200 p-1 h-28 align-top timetable-cell">
                                                                <?php if (isset($days_data[$day][$slot])): ?>
                                                                    <?php foreach ($days_data[$day][$slot] as $item): 
                                                                        $usage_key = $item['day_of_week'] . '|' . $item['time_slot'] . '|' . $item['room_id'];
                                                                        $has_conflict = ($all_slots_usage[$usage_key] > 1);
                                                                        $color_class = $has_conflict ? 'bg-red-100 border-red-300' : getCourseColor($item['course_code']);
                                                                    ?>
                                                                        <div class="p-2 border rounded-lg h-full shadow-sm transition-all flex flex-col justify-center items-center text-center <?= $color_class ?>">
                                                                            <div class="font-black text-slate-900 leading-tight">
                                                                                <?= htmlspecialchars($item['course_code'] . $item['session_label']) ?>
                                                                            </div>
                                                                            <div class="text-[9px] text-slate-600 font-medium truncate mt-1 italic"><?= !empty($item['full_name']) ? htmlspecialchars($item['full_name']) : "Not Assigned" ?></div>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                <?php else: ?>
                                                                    <div class="flex items-center justify-center h-full opacity-20">
                                                                        <span class="text-[8px] font-black italic uppercase tracking-widest text-slate-400">FREE</span>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <?php if ($role === 'college_dean' && $group_status !== 'Approved'): ?>
                                    <div class="flex gap-3 mt-4 justify-end p-2 bg-slate-100/50 rounded-lg border border-dashed border-slate-300">
                                        <form action="approve_action.php" method="POST" onsubmit="return confirm('Approve this timetable?');">
                                            <input type="hidden" name="dept_id" value="<?= $g_dept_id ?>">
                                            <input type="hidden" name="year" value="<?= $g_year ?>">
                                            <input type="hidden" name="semester" value="<?= $g_sem ?>">
                                            <input type="hidden" name="action" value="Approved">
                                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold px-4 py-2 rounded shadow-sm transition cursor-pointer flex items-center gap-2">
                                                ✅ APPROVE SCHEDULE
                                            </button>
                                        </form>

                                        <form action="approve_action.php" method="POST" onsubmit="return confirm('Reject this timetable?');">
                                            <input type="hidden" name="dept_id" value="<?= $g_dept_id ?>">
                                            <input type="hidden" name="year" value="<?= $g_year ?>">
                                            <input type="hidden" name="semester" value="<?= $g_sem ?>">
                                            <input type="hidden" name="action" value="Rejected">
                                            <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-bold px-4 py-2 rounded shadow-sm transition cursor-pointer flex items-center gap-2">
                                                ❌ REJECT & RE-DRAFT
                                            </button>
                                        </form>
                                    </div>
                                    <?php endif; ?>

                                    <div class="mt-4 overflow-hidden border border-slate-200 rounded-lg">
                                        <table class="export-table w-full text-[10px] text-left border-collapse">
                                            <thead>
                                                <tr class="bg-slate-800 text-white uppercase tracking-wider font-bold">
                                                    <th class="px-4 py-2 border-r border-slate-700">Code</th>
                                                    <th class="px-4 py-2 border-r border-slate-700">Course Title</th>
                                                    <th class="px-3 py-2 text-center border-r border-slate-700">Cr.Hr</th>
                                                    <th class="px-3 py-2 text-center border-r border-slate-700">Lab Hr</th>
                                                    <th class="px-4 py-2 border-r border-slate-700">Instructor Name</th>
                                                    <th class="px-4 py-2">Phone Number</th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-slate-100">
                                                <?php foreach ($course_details_per_group[$dept_name][$label] as $c_id => $detail): ?>
                                                    <tr class="hover:bg-slate-50 transition-colors">
                                                        <td class="px-4 py-2 font-bold text-slate-900 border-r border-slate-100"><?= htmlspecialchars($detail['code']) ?></td>
                                                        <td class="px-4 py-2 text-slate-700 border-r border-slate-100 uppercase font-medium"><?= htmlspecialchars($detail['title']) ?></td>
                                                        <td class="px-3 py-2 text-center text-slate-600 border-r border-slate-100"><?= htmlspecialchars($detail['credit']) ?></td>
                                                        <td class="px-3 py-2 text-center text-slate-600 border-r border-slate-100"><?= htmlspecialchars($detail['lab']) ?></td>
                                                        <td class="px-4 py-2 border-r border-slate-100">
                                                            <?php if ($detail['instructor'] === "Not Assigned"): ?>
                                                                <span class="text-red-600 font-bold italic">Not Assigned</span>
                                                            <?php else: ?>
                                                                <span class="text-slate-800 font-semibold"><?= htmlspecialchars($detail['instructor']) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="px-4 py-2 text-blue-600 font-medium tabular-nums"><?= htmlspecialchars($detail['phone']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <script>
        document.getElementById('submit-approval-form').addEventListener('submit', function(event) {
            event.preventDefault();
            const form = event.currentTarget;
            const button = document.getElementById('submit-approval-btn');
            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.textContent = 'Submitted';
                    button.disabled = true;
                    button.classList.add('opacity-50', 'cursor-not-allowed');
                }
            })
            .catch(() => {
                const button = document.getElementById('submit-approval-btn');

                button.disabled = false;
                button.classList.remove('opacity-50');
            });
        });

        function exportTimetablePDF() {
            const element = document.getElementById('export-container');
            if (!element) return;

            const scrollables = element.querySelectorAll('.custom-scroll');
            const savedStyles = [];
            scrollables.forEach(el => {
                savedStyles.push({ el, overflow: el.style.overflow, maxHeight: el.style.maxHeight });
                el.style.overflow = 'visible';
                el.style.maxHeight = 'none';
            });
            const prevOverflow = element.style.overflow;
            element.style.overflow = 'visible';
            element.scrollTop = 0;

            const options = {
                margin: [10, 5, 10, 5],
                filename: 'DBU_Academic_Timetable.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: {
                    scale: 3, 
                    useCORS: true,
                    letterRendering: true,
                    scrollX: 0,
                    scrollY: 0,
                    x: 0, // Start at x=0 to prevent clipping the left side of the table
                    windowWidth: 1600, // Use wide window width to capture the entire table
                    width: 1600 
                },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape', compress: true },
                pagebreak: { mode: ['css', 'legacy'], after: '.pdf-page' }
            };

            html2pdf().set(options).from(element).save().then(() => {
                element.style.overflow = prevOverflow;
                savedStyles.forEach(item => {
                    item.el.style.overflow = item.overflow;
                    item.el.style.maxHeight = item.maxHeight;
                });
            }).catch(() => {
                element.style.overflow = prevOverflow;
                savedStyles.forEach(item => {
                    item.el.style.overflow = item.overflow;
                    item.el.style.maxHeight = item.maxHeight;
                });
            });
        }
    </script>
</body>
</html>