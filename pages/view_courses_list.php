<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();
$stmt = $pdo->query("SELECT c.*, d.dept_code FROM courses c JOIN departments d ON c.dept_id = d.id ORDER BY c.course_title ASC");
$courses = $stmt->fetchAll();

// Fetch department codes list to enable filtering by department
$depts_stmt = $pdo->query("SELECT dept_code FROM departments ORDER BY dept_code ASC");
$departments_list = $depts_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Courses - EduFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 6px; }
        .custom-scroll::-webkit-scrollbar-track { background: transparent; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        
    
        .indent-text { padding-left: 5rem !important; }
        .indent-title { padding-left: 2rem !important; }
    </style>
</head>
<body class="bg-white flex flex-col h-screen w-screen font-sans text-slate-900">

    <header class="bg-white border-b border-slate-200 px-10 py-5 flex-shrink-0 z-20 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black uppercase tracking-tighter text-slate-900 flex items-center gap-2">
                 Available Courses
                </h1>
                        </div>
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="mt-4 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-grow">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" id="courseSearch" placeholder="Search by course name or code..." 
                    class="w-full pl-10 pr-4 py-2.5 bg-slate-100 border-none rounded-xl text-sm focus:ring-2 focus:ring-blue-500/20 focus:bg-white transition-all outline-none">
            </div>
            <select id="deptFilter" class="sm:w-48 px-4 py-2.5 bg-slate-100 border-none rounded-xl text-sm font-bold text-slate-600 focus:ring-2 focus:ring-blue-500/20 outline-none cursor-pointer">
                <option value="all">All Departments</option>
                <?php foreach($departments_list as $code): ?>
                    <option value="<?= $code ?>"><?= $code ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </header>

    <main class="flex-grow overflow-hidden flex flex-col bg-slate-50">
        <div class="flex-grow overflow-y-auto custom-scroll relative">
            <table class="w-full text-left border-separate border-spacing-0" id="coursesTable">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-white border-b border-slate-200">
                        <th class="indent-text py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Course Code</th>
                        <th class="indent-title py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Course Title</th>
                        <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100 text-center">Cr. Hr</th>
                        <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Department</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php foreach($courses as $c): ?>
                    <tr class="course-row hover:bg-blue-50/40 transition-colors group" data-dept="<?= $c['dept_code'] ?>">
                        <td class="indent-text py-5 text-sm font-mono font-bold text-blue-600"><?= htmlspecialchars($c['course_code'] ?? '') ?></td>
                        <td class="indent-title py-5 text-sm font-extrabold text-slate-800 course-title"><?= htmlspecialchars($c['course_title'] ?? '') ?></td>
                        <td class="px-6 py-5 text-sm text-center font-bold text-slate-500"><?= $c['credit_hour'] ?? '-' ?></td>
                        <td class="px-6 py-5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-emerald-100 text-emerald-700 border border-emerald-200">
                                <?= $c['dept_code'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div id="noResults" class="hidden absolute inset-0 bg-slate-50 flex flex-col items-center justify-center text-center p-10">
                <div class="w-16 h-16 bg-slate-200 rounded-full flex items-center justify-center text-2xl mb-4">🔍</div>
                <h3 class="text-slate-900 font-bold">No matching courses</h3>
                <button onclick="resetFilters()" class="mt-4 text-xs font-black text-blue-600 uppercase tracking-widest hover:underline">Clear Filters</button>
            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 px-10 py-3 flex-shrink-0 z-20 flex justify-between items-center shadow-[0_-1px_3px_rgba(0,0,0,0.05)]">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            Showing <span class="text-slate-900 font-black"><?= count($courses) ?></span> Courses
        </div>
        <div class="flex items-center gap-2">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Database Linked</span>
        </div>
    </footer>

    <script>
        const searchInput = document.getElementById('courseSearch');
        const deptFilter = document.getElementById('deptFilter');
        const tableRows = document.querySelectorAll('.course-row');
        const noResults = document.getElementById('noResults');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const filterValue = deptFilter.value;
            let visibleCount = 0;

            tableRows.forEach(row => {
                const title = row.querySelector('.course-title').textContent.toLowerCase();
                const code = row.cells[0].textContent.toLowerCase();
                const dept = row.getAttribute('data-dept');

                const matchesSearch = title.includes(searchTerm) || code.includes(searchTerm);
                const matchesDept = filterValue === 'all' || dept === filterValue;

                if (matchesSearch && matchesDept) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            noResults.classList.toggle('hidden', visibleCount > 0);
        }

        function resetFilters() {
            searchInput.value = '';
            deptFilter.value = 'all';
            filterTable();
        }

        searchInput.addEventListener('input', filterTable);
        deptFilter.addEventListener('change', filterTable);
    </script>
</body>
</html>
