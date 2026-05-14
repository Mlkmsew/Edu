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
$err = '';

// Edit mode initialization
$is_edit = false;
$edit_id = '';
$e_instructor_id = '';
$e_full_name = '';
$e_phone_number = '';
$e_edu_level = '';
$e_selected_courses = [];

function loadInstructorCourseIds(PDO $pdo, int $instructor_id): array {
    $stmt = $pdo->prepare("SELECT course_id FROM instructor_course_assignments WHERE instructor_id = ? ORDER BY course_id ASC");
    $stmt->execute([$instructor_id]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function instructorDuplicateExists(PDO $pdo, int $dept_id, string $instructor_id, string $phone_number, ?int $exclude_id = null): bool {
    $sql = "SELECT COUNT(*) FROM instructors WHERE dept_id = ? AND (instructor_id = ? OR phone_number = ?)";
    $params = [$dept_id, $instructor_id, $phone_number];

    if ($exclude_id !== null) {
        $sql .= " AND id != ?";
        $params[] = $exclude_id;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() > 0;
}

// Catch Edit Request from URL
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM instructors WHERE id = ? AND dept_id = ?");
    $stmt->execute([$edit_id, $dept_id]);
    $inst_to_edit = $stmt->fetch();

    if ($inst_to_edit) {
        $is_edit = true;
        $e_instructor_id = $inst_to_edit['instructor_id'];
        $e_full_name = $inst_to_edit['full_name'];
        $e_phone_number = $inst_to_edit['phone_number'];
        $e_edu_level = $inst_to_edit['edu_level'];
        $e_selected_courses = loadInstructorCourseIds($pdo, (int)$edit_id);
    }
}

// Add or Update Instructor (Form Submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_instructor']) || isset($_POST['update_instructor']))) {
    $instructor_id = trim($_POST['instructor_id']);
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $edu_level = trim($_POST['edu_level']);
    $is_update = isset($_POST['update_instructor']);
    $current_instructor_db_id = $is_update && isset($_POST['instructor_db_id']) ? (int)$_POST['instructor_db_id'] : null;
    
    $selected_courses = isset($_POST['instructor_courses']) ? array_values(array_unique(array_map('intval', $_POST['instructor_courses']))) : [];
    $e_instructor_id = $instructor_id;
    $e_full_name = $full_name;
    $e_phone_number = $phone_number;
    $e_edu_level = $edu_level;
    $e_selected_courses = $selected_courses;
    if ($is_update) {
        $is_edit = true;
        $edit_id = (string)$current_instructor_db_id;
    }

    $dept_courses_stmt = $pdo->prepare("SELECT id FROM courses WHERE dept_id = ?");
    $dept_courses_stmt->execute([$dept_id]);
    $dept_course_ids = array_map('intval', $dept_courses_stmt->fetchAll(PDO::FETCH_COLUMN));
    $invalid_courses = array_diff($selected_courses, $dept_course_ids);

    $isValidPhone = false;
    if (preg_match('/^(09|07)\d{8}$/', $phone_number)) { $isValidPhone = true; } 
    elseif (preg_match('/^\+251(9|7)\d{8}$/', $phone_number)) { $isValidPhone = true; }

    $should_check_duplicate = true;
    if ($is_update && $current_instructor_db_id !== null) {
        $current_stmt = $pdo->prepare("SELECT instructor_id, phone_number FROM instructors WHERE id = ? AND dept_id = ?");
        $current_stmt->execute([$current_instructor_db_id, $dept_id]);
        $current_record = $current_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$current_record) {
            $err = "Invalid instructor selected for update.";
            $should_check_duplicate = false;
        } else {
            $id_unchanged = trim((string)$current_record['instructor_id']) === $instructor_id;
            $phone_unchanged = trim((string)$current_record['phone_number']) === $phone_number;
            // Allow course-only updates even when legacy duplicate rows already exist.
            if ($id_unchanged && $phone_unchanged) {
                $should_check_duplicate = false;
            }
        }
    }

    $is_duplicate = $should_check_duplicate
        ? instructorDuplicateExists($pdo, $dept_id, $instructor_id, $phone_number, $current_instructor_db_id)
        : false;

    if (!empty($err)) {
        // Preserve earlier validation errors.
    } elseif (!$isValidPhone) {
        $err = "Invalid phone number.";
    } elseif ($is_duplicate) {
        $err = "Error: Instructor ID or Phone Number already exists in the system.";
    } elseif (count($selected_courses) > 3) {
        $err = "An instructor cannot be assigned to more than 3 courses.";
    } elseif (!empty($invalid_courses)) {
        $err = "One or more selected courses are not valid for this department.";
    } elseif (!empty($instructor_id) && !empty($full_name) && !empty($phone_number) && !empty($edu_level)) {
        try {
            $pdo->beginTransaction();

            if ($is_update) {
                $id_to_update = $current_instructor_db_id;
                $stmt = $pdo->prepare("UPDATE instructors SET instructor_id = ?, full_name = ?, phone_number = ?, edu_level = ? WHERE id = ? AND dept_id = ?");
                $stmt->execute([$instructor_id, $full_name, $phone_number, $edu_level, $id_to_update, $dept_id]);
                $instructor_db_id = $id_to_update;
            } else {
                $stmt = $pdo->prepare("INSERT INTO instructors (dept_id, instructor_id, full_name, phone_number, edu_level) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$dept_id, $instructor_id, $full_name, $phone_number, $edu_level]);
                $instructor_db_id = (int)$pdo->lastInsertId();
            }

            // Enforce global max assignments across all departments (max 3 courses)
            $other_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM instructor_course_assignments WHERE instructor_id = ? AND dept_id != ?");
            $other_count_stmt->execute([$instructor_db_id, $dept_id]);
            $other_count = (int)$other_count_stmt->fetchColumn();

            $new_total = $other_count + count($selected_courses);
            if ($new_total > 3) {
                throw new Exception("An instructor cannot be assigned to more than 3 courses in total across all departments. Currently assigned elsewhere: $other_count; attempted to assign: " . count($selected_courses));
            }

            // Remove assignments only for this department (preserve other-department assignments)
            $delete_stmt = $pdo->prepare("DELETE FROM instructor_course_assignments WHERE instructor_id = ? AND dept_id = ?");
            $delete_stmt->execute([$instructor_db_id, $dept_id]);

            if (!empty($selected_courses)) {
                $assign_stmt = $pdo->prepare("INSERT INTO instructor_course_assignments (instructor_id, course_id, dept_id) VALUES (?, ?, ?)");
                foreach ($selected_courses as $course_id) {
                    $assign_stmt->execute([$instructor_db_id, $course_id, $dept_id]);
                }
            }

            $pdo->commit();

            if (isset($_POST['update_instructor'])) {
                header("Location: manage_instructors.php?msg=Instructor updated successfully!");
            } else {
                header("Location: manage_instructors.php?msg=Instructor registered successfully!");
            }
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = "Unable to save instructor course assignments.";
        }
    }
}

if (isset($_GET['msg'])) { $msg = $_GET['msg']; }

$sql = "SELECT * FROM instructors WHERE dept_id = ? ORDER BY full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$dept_id]);
$instructors = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Instructors - EduFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 5px; }
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden flex flex-col font-sans">
    <div class="w-full flex flex-col h-full py-6 px-16 space-y-4">
        
        <header class="flex justify-between items-center bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex-shrink-0">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Instructor Management</h1>
                <p class="text-sm text-slate-500 mt-1">Register and manage departmental academic staff</p>
            </div>
            <a href="dashboard.php" class="text-sm font-medium text-blue-600 hover:underline">← Back to Dashboard</a>
        </header>

        <div id="alerts" class="flex-shrink-0">
            <?php if (!empty($msg)): ?><div id="success-msg" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm transition-opacity duration-500">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if (!empty($err)): ?><div id="error-msg" class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm transition-opacity duration-500">❌ <?= htmlspecialchars($err) ?></div><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 flex-grow overflow-hidden">
            <section class="lg:col-span-1 bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-full flex flex-col overflow-hidden text-black">
                <div class="flex justify-between items-center mb-4 flex-shrink-0">
                    <h2 class="text-lg font-medium text-slate-900"><?= $is_edit ? "Update Instructor" : "Add New Instructor" ?></h2>
                    <?php if ($is_edit): ?><a href="manage_instructors.php" class="text-xs font-medium text-slate-500 hover:text-red-500 uppercase tracking-wider transition">Cancel Edit</a><?php endif; ?>
                </div>
                <form id="instructorForm" action="manage_instructors.php" method="POST" class="space-y-4 flex-grow overflow-y-auto custom-scroll pr-2">
                    <?php if ($is_edit): ?><input type="hidden" name="instructor_db_id" value="<?= htmlspecialchars($edit_id) ?>"><?php endif; ?>
                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1 tracking-wider">Instructor ID</label>
                        <input type="text" name="instructor_id" required value="<?= htmlspecialchars($e_instructor_id) ?>" class="w-full border border-slate-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1 tracking-wider">Full Name</label>
                        <input type="text" name="full_name" required value="<?= htmlspecialchars($e_full_name) ?>" class="w-full border border-slate-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1 tracking-wider">Phone number</label>
                        <input type="tel" name="phone_number" required value="<?= htmlspecialchars($e_phone_number) ?>" class="w-full border border-slate-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1 tracking-wider">Educational Level</label>
                        <select name="edu_level" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none bg-white text-sm">
                            <option value="BSc" <?= ($e_edu_level === 'BSc') ? 'selected' : '' ?>>BSc</option>
                            <option value="MSc" <?= ($e_edu_level === 'MSc') ? 'selected' : '' ?>>MSc</option>
                            <option value="PhD" <?= ($e_edu_level === 'PhD') ? 'selected' : '' ?>>PhD</option>
                            <option value="AssocProf" <?= ($e_edu_level === 'AssocProf') ? 'selected' : '' ?>>Associative Professor</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium uppercase text-slate-500 mb-1 tracking-wider">Courses (Max 3)</label>
                        <input type="text" id="courseSearch" placeholder="Search course..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-xs mb-2 focus:border-blue-400 outline-none bg-slate-50">
                        <div id="courseList" class="space-y-1 max-h-40 overflow-y-auto border border-slate-200 rounded-lg p-2 bg-slate-50 custom-scroll">
                            <?php
                            $courses_stmt = $pdo->prepare("SELECT id, course_code, course_title FROM courses WHERE dept_id = ? ORDER BY course_title ASC");
                            $courses_stmt->execute([$dept_id]);
                            foreach ($courses_stmt->fetchAll() as $course): 
                            ?>
                            <label class="course-item flex items-center gap-2 p-1.5 hover:bg-white rounded border border-transparent hover:border-slate-200 cursor-pointer transition group" data-search="<?= strtolower($course['course_code'] . ' ' . $course['course_title']) ?>">
                                <input type="checkbox" name="instructor_courses[]" value="<?= $course['id'] ?>" class="course-checkbox w-3.5 h-3.5 text-blue-600 border-slate-300 rounded" <?= in_array((int)$course['id'], $e_selected_courses, true) ? 'checked' : '' ?>>
                                <div class="flex flex-col leading-tight">
                                    <span class="text-[11px] font-bold text-slate-700 group-hover:text-blue-600"><?= htmlspecialchars($course['course_code']) ?></span>
                                    <span class="text-[9px] text-slate-500 italic"><?= htmlspecialchars($course['course_title']) ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" name="<?= $is_edit ? 'update_instructor' : 'add_instructor' ?>" class="w-full bg-slate-800 hover:bg-blue-700 text-white font-medium py-3 rounded-lg shadow-sm transition-all cursor-pointer uppercase text-xs tracking-wider">
                        <?= $is_edit ? "Update Instructor" : "Register Instructor" ?>
                    </button>
                </form>
            </section>

            <section class="lg:col-span-3 space-y-4 flex flex-col overflow-hidden text-black bg-white rounded-xl border border-slate-200 shadow-sm">
                <div class="p-5 border-b border-slate-100 flex justify-between items-center flex-shrink-0">
                    <h2 class="text-lg font-medium text-slate-900">Department Instructors</h2>
                    <button id="edit-btn" onclick="goToEditPage()" disabled class="bg-blue-100 text-blue-400 font-medium px-6 py-2 rounded-lg border border-blue-200 text-xs shadow-sm transition-all opacity-60 cursor-not-allowed uppercase tracking-wider">
                        Edit Selected
                    </button>
                </div>
                <div class="overflow-x-auto overflow-y-auto flex-grow custom-scroll">
                    <table class="w-full border-collapse text-left text-sm select-none">
                        <thead class="bg-slate-50 text-slate-500 font-medium uppercase text-[10px] tracking-widest sticky top-0 z-10 shadow-sm">
                            <tr>
                                <th class="border-b border-slate-200 p-4">Instructor ID</th>
                                <th class="border-b border-slate-200 p-4">Full Name</th>
                                <th class="border-b border-slate-200 p-4">Phone Number</th>
                                <th class="border-b border-slate-200 p-4">Education Level</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <?php if (empty($instructors)): ?>
                                <tr><td colspan="4" class="p-10 text-center text-slate-400 italic">No instructors found in the database.</td></tr>
                            <?php else: ?>
                                <?php foreach ($instructors as $inst): ?>
                                    <tr onclick="selectInstructor(this, <?= $inst['id'] ?>)" class="instructor-row hover:bg-blue-50/50 cursor-pointer transition">
                                        <td class="p-4 text-slate-700 font-mono"><?= htmlspecialchars($inst['instructor_id']) ?></td>
                                        <td class="p-4 font-normal text-slate-900"><?= htmlspecialchars($inst['full_name']) ?></td>
                                        <td class="p-4 text-slate-600"><?= htmlspecialchars($inst['phone_number']) ?></td>
                                        <td class="p-4"><span class="px-3 py-1 bg-slate-100 rounded-full text-[10px] font-medium uppercase tracking-tighter text-slate-600 border border-slate-200"><?= $inst['edu_level'] ?></span></td>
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
    const checkboxes = document.querySelectorAll('.course-checkbox');
    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('.course-checkbox:checked').length;
            if (checkedCount > 3) {
                this.checked = false;
                alert("An instructor can be assigned to a maximum of 3 courses only.");
            }
        });
    });

    document.getElementById('courseSearch').addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.course-item').forEach(item => {
            const searchText = item.getAttribute('data-search');
            item.style.display = searchText.includes(term) ? 'flex' : 'none';
        });
    });

    let selectedInstructorId = null;
    function selectInstructor(rowElement, instructorId) {
        document.querySelectorAll('.instructor-row').forEach(row => row.classList.remove('bg-blue-50', 'ring-1', 'ring-blue-100'));
        rowElement.classList.add('bg-blue-50', 'ring-1', 'ring-blue-100');
        selectedInstructorId = instructorId;
        const editBtn = document.getElementById('edit-btn');
        editBtn.disabled = false;
        editBtn.className = "bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2 rounded-lg shadow-md text-xs transition-all opacity-100 cursor-pointer uppercase tracking-wider";
    }
    
    function goToEditPage() { if (selectedInstructorId) window.location.href = `manage_instructors.php?edit=${selectedInstructorId}`; }
    
    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => {
            const alerts = ['error-msg', 'success-msg'];
            alerts.forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.style.opacity = '0'; setTimeout(() => el.remove(), 500); }
            });
        }, 3000);
    });
</script>
</body>
</html>
