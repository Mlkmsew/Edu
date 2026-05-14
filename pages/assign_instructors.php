<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['dept_dean', 'dept_head'], true)) {
    header("Location: login.php");
    exit;
}

$dept_id = $_SESSION['dept_id'];
$message = "";

// 1. Instructor Assign Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $course_id = $_POST['course_id'];
    $instructor_id = $_POST['instructor_id'];

    $stmt = $pdo->prepare("UPDATE courses SET instructor_id = ? WHERE id = ? AND dept_id = ?");
    if ($stmt->execute([$instructor_id ?: null, $course_id, $dept_id])) {
        $message = "<div id='status-message' class='p-4 mb-4 bg-emerald-50 text-emerald-800 rounded-lg border border-emerald-200 transition-opacity duration-500 flex-shrink-0'>Assignment updated successfully!</div>";
    }
}

// 2. Year and Semester Filter Logic
$filter_year = $_GET['year'] ?? 'all';
$filter_semester = $_GET['semester'] ?? 'all';

$query = "SELECT c.*, i.full_name as instructor_name 
          FROM courses c 
          LEFT JOIN instructors i ON c.instructor_id = i.id 
          WHERE c.dept_id = ?";

$params = [$dept_id];

if ($filter_year !== 'all') {
    $query .= " AND c.year = ?";
    $params[] = $filter_year;
}

if ($filter_semester !== 'all') {
    $query .= " AND c.semester = ?";
    $params[] = $filter_semester;
}

$query .= " ORDER BY c.year ASC, c.semester ASC, c.course_title ASC";
$courses_stmt = $pdo->prepare($query);
$courses_stmt->execute($params);
$course_list = $courses_stmt->fetchAll();

function getApplicableInstructorsForCourse(PDO $pdo, int $dept_id, int $course_id, ?int $current_instructor_id): array {
    $stmt = $pdo->prepare("
        SELECT
            i.id,
            i.full_name,
            COALESCE(load_counts.assigned_courses, 0) AS assigned_courses
        FROM instructors i
        INNER JOIN instructor_course_assignments ica
            ON ica.instructor_id = i.id
        LEFT JOIN (
            SELECT instructor_id, COUNT(*) AS assigned_courses
            FROM courses
            WHERE dept_id = ?
            GROUP BY instructor_id
        ) load_counts ON load_counts.instructor_id = i.id
        WHERE i.dept_id = ?
          AND ica.course_id = ?
        ORDER BY i.full_name ASC
    ");
    $stmt->execute([$dept_id, $dept_id, $course_id]);
    $qualified_instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Keep current instructor visible even if qualification record is missing.
    if ($current_instructor_id !== null) {
        $exists = false;
        foreach ($qualified_instructors as $instructor) {
            if ((int)$instructor['id'] === $current_instructor_id) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $current_stmt = $pdo->prepare("\
                SELECT \
                    i.id, \
                    i.full_name, \
                    COALESCE(load_counts.assigned_courses, 0) AS assigned_courses\
                FROM instructors i\
                LEFT JOIN (\
                    SELECT instructor_id, COUNT(*) AS assigned_courses\
                    FROM courses\
                    WHERE dept_id = ?\
                    GROUP BY instructor_id\
                ) load_counts ON load_counts.instructor_id = i.id\
                WHERE i.id = ? AND i.dept_id = ?\
                LIMIT 1\
            ");
            $current_stmt->execute([$dept_id, $current_instructor_id, $dept_id]);
            $current_instructor = $current_stmt->fetch(PDO::FETCH_ASSOC);
            if ($current_instructor) {
                $qualified_instructors[] = $current_instructor;
            }
        }
    }

    return $qualified_instructors;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Instructor - EduFlow</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        /* Full screen with hidden root overflow */
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden flex flex-col">
    <div class="w-full flex flex-col h-full py-8 px-12 space-y-6">
        
        <div class="flex justify-between items-center flex-shrink-0">
            <h1 class="text-2xl font-bold text-slate-900">Instructor Assignment</h1>
            <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline">← Dashboard</a>
        </div>

        <?= $message ?>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex-shrink-0">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <select name="year" class="border border-slate-300 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="all" <?= $filter_year == 'all' ? 'selected' : '' ?>>All Years</option>
                    <option value="2" <?= $filter_year == '2' ? 'selected' : '' ?>>Year 2</option>
                    <option value="3" <?= $filter_year == '3' ? 'selected' : '' ?>>Year 3</option>
                    <option value="4" <?= $filter_year == '4' ? 'selected' : '' ?>>Year 4</option>
                    <option value="5" <?= $filter_year == '5' ? 'selected' : '' ?>>Year 5</option>
                </select>

                <select name="semester" class="border border-slate-300 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="all" <?= $filter_semester == 'all' ? 'selected' : '' ?>>All Semesters</option>
                    <option value="1" <?= $filter_semester == '1' ? 'selected' : '' ?>>Semester 1</option>
                    <option value="2" <?= $filter_semester == '2' ? 'selected' : '' ?>>Semester 2</option>
                </select>

                <button type="submit" class="bg-[#1e293b] text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-black transition cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 flex-shrink-0">
            <p class="text-sm text-blue-800">
                <strong>ℹ️ Course Matching:</strong> Each instructor can be registered with up to 3 teaching courses. The dropdown shows all instructors registered for that specific course.
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col flex-grow">
            <div class="overflow-y-auto flex-grow custom-scroll" style="max-height: 100%;">
                <table class="w-full text-left text-sm border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-semibold sticky top-0 z-10 shadow-sm">
                        <tr>
                            <th class="p-4 border-b">Course Info (Year/Sem)</th>
                            <th class="p-4 border-b">Current Instructor</th>
                            <th class="p-4 border-b">Assign New</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($course_list)): ?>
                            <tr><td colspan="3" class="p-8 text-center text-slate-400">No courses found for this filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($course_list as $course): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="p-4">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($course['course_title']) ?></div>
                                    <div class="text-xs text-slate-500 font-medium">
                                        Year <?= $course['year'] ?> | Semester <?= $course['semester'] ?> | <?= $course['course_code'] ?>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <?php if ($course['instructor_name']): ?>
                                        <span class="px-2 py-1 bg-emerald-50 text-emerald-700 rounded text-xs border border-emerald-100 whitespace-nowrap">
                                            👤 <?= htmlspecialchars($course['instructor_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-rose-50 text-rose-600 rounded text-xs border border-rose-100 italic whitespace-nowrap">
                                            Not Assigned
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <form method="POST" class="flex gap-2 items-center">
                                        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                        <select name="instructor_id" class="border border-slate-300 rounded p-1.5 text-xs bg-white w-40 outline-none focus:ring-1 focus:ring-blue-400">
                                            <option value="">Select Instructor</option>
                                            <option value="">Not Assigned</option>
                                            <?php $applicable_instructors = getApplicableInstructorsForCourse($pdo, (int)$dept_id, (int)$course['id'], $course['instructor_id'] ? (int)$course['instructor_id'] : null); ?>
                                            <?php if (empty($applicable_instructors)): ?>
                                                <option value="" disabled>No applicable instructors available</option>
                                            <?php else: ?>
                                                <?php foreach ($applicable_instructors as $inst): ?>
                                                <option value="<?= $inst['id'] ?>" <?= ($course['instructor_id'] == $inst['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($inst['full_name']) ?> (<?= (int)$inst['assigned_courses'] ?>/3 courses)
                                                </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <button type="submit" name="assign" class="bg-slate-800 text-white px-3 py-1.5 rounded text-xs font-bold hover:bg-black transition cursor-pointer">
                                            Update
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const messageBox = document.getElementById('status-message');
        if (messageBox) {
            setTimeout(() => {
                messageBox.style.opacity = '0';
                setTimeout(() => messageBox.remove(), 500); 
            }, 1000); 
        }
    </script>
</body>
</html>
