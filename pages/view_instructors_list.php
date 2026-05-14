<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();
$stmt = $pdo->query("SELECT i.*, d.dept_code FROM instructors i JOIN departments d ON i.dept_id = d.id ORDER BY i.full_name ASC");
$instructors = $stmt->fetchAll();

// Fetch department codes list to enable filtering by department
$depts_stmt = $pdo->query("SELECT dept_code FROM departments ORDER BY dept_code ASC");
$departments_list = $depts_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructors List - EduFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 6px; }
        .custom-scroll::-webkit-scrollbar-track { background: transparent; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
    </style>
</head>
<body class="bg-white flex flex-col h-screen w-screen font-sans text-slate-900">

    <header class="bg-white border-b border-slate-200 px-10 py-6 flex-shrink-0 z-20 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black uppercase tracking-tighter text-slate-900 flex items-center gap-2">
                    Instructors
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
                <input type="text" id="instructorSearch" placeholder="Search instructors by name..." 
                    class="w-full pl-10 pr-4 py-2.5 bg-slate-100 border-none rounded-xl text-sm focus:ring-2 focus:ring-amber-500/20 focus:bg-white transition-all outline-none">
            </div>
            <select id="deptFilter" class="sm:w-48 px-4 py-2.5 bg-slate-100 border-none rounded-xl text-sm font-bold text-slate-600 focus:ring-2 focus:ring-amber-500/20 outline-none cursor-pointer">
                <option value="all">All Departments</option>
                <?php foreach($departments_list as $code): ?>
                    <option value="<?= $code ?>"><?= $code ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </header>

    <main class="flex-grow overflow-hidden flex flex-col bg-slate-50">
        <div class="flex-grow overflow-y-auto custom-scroll p-10">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="instructorsGrid">
                <?php foreach($instructors as $inst): ?>
                <div class="instructor-card p-5 bg-white border border-slate-200 rounded-2xl flex items-center gap-4 hover:shadow-md transition-all group" data-dept="<?= $inst['dept_code'] ?>">
                    <div class="w-14 h-14 bg-amber-100 flex items-center justify-center rounded-2xl text-2xl group-hover:bg-amber-500 group-hover:text-white transition-colors duration-300">👤</div>
                    <div>
                        <h3 class="font-bold text-slate-800 instructor-name"><?= htmlspecialchars($inst['full_name'] ?? '') ?></h3>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">
                            <span class="text-amber-600 dept-label"><?= $inst['dept_code'] ?></span> Department
                        </p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div id="noResults" class="hidden flex flex-col items-center justify-center text-center py-20">
                <div class="w-16 h-16 bg-slate-200 rounded-full flex items-center justify-center text-2xl mb-4">🔍</div>
                <h3 class="text-slate-900 font-bold">No instructors found</h3>
                <p class="text-slate-400 text-sm mt-1">Try adjusting your search or department filter.</p>
            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 px-10 py-4 flex-shrink-0 z-20 flex justify-between items-center">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            Total Instructors: <span class="text-slate-900 font-black"><?= count($instructors) ?></span>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">EduFlow Management System</span>
        </div>
    </footer>

    <script>
        const searchInput = document.getElementById('instructorSearch');
        const deptFilter = document.getElementById('deptFilter');
        const cards = document.querySelectorAll('.instructor-card');
        const noResults = document.getElementById('noResults');

        function filterInstructors() {
            const searchTerm = searchInput.value.toLowerCase();
            const filterValue = deptFilter.value;
            let visibleCount = 0;

            cards.forEach(card => {
                const name = card.querySelector('.instructor-name').textContent.toLowerCase();
                const dept = card.getAttribute('data-dept');

                const matchesSearch = name.includes(searchTerm);
                const matchesDept = filterValue === 'all' || dept === filterValue;

                if (matchesSearch && matchesDept) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            noResults.classList.toggle('hidden', visibleCount > 0);
        }

        searchInput.addEventListener('input', filterInstructors);
        deptFilter.addEventListener('change', filterInstructors);
    </script>
</body>
</html>
