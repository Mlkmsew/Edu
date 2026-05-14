<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();
// Fetch all departments from the database, ordered by name
$stmt = $pdo->query("SELECT * FROM departments ORDER BY dept_name ASC");
$departments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments Directory - EduFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .custom-scroll::-webkit-scrollbar { width: 6px; }
        .custom-scroll::-webkit-scrollbar-track { background: transparent; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        
        /* Add left padding to center-align department ID text for better visual appearance */
        .indent-text { padding-left: 3rem !important; }
    </style>
</head>
<body class="bg-white flex flex-col h-screen w-screen font-sans text-slate-900">

    <header class="bg-white border-b border-slate-200 px-10 py-6 flex-shrink-0 z-20 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black uppercase tracking-tighter text-slate-900 flex items-center gap-2">
                    Departments List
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
    </header>

    <main class="flex-grow overflow-hidden flex flex-col bg-slate-50">
        <div class="flex-grow overflow-y-auto custom-scroll relative">
            <table class="w-full text-left border-separate border-spacing-0">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-white">
                        <th class="indent-text py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">ID</th>
                        <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Department Name</th>
                        <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Code</th>
                        <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 tracking-widest border-b border-slate-100">Department Head</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <?php foreach($departments as $d): ?>
                    <tr class="hover:bg-blue-50/40 transition-colors group">
                        <td class="indent-text py-5 text-sm font-mono text-slate-400"><?= $d['id'] ?></td>
                        <td class="px-8 py-5 text-sm font-extrabold text-slate-800"><?= htmlspecialchars($d['dept_name'] ?? '') ?></td>
                        <td class="px-8 py-5 text-sm text-blue-600 font-black tracking-wider uppercase"><?= htmlspecialchars($d['dept_code'] ?? '') ?></td>
                        <td class="px-8 py-5 text-sm italic font-medium text-slate-500">
                            <span class="inline-flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                <?= htmlspecialchars($d['dept_head'] ?? 'Not Assigned') ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 px-10 py-4 flex-shrink-0 z-20 flex justify-between items-center shadow-inner">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            Registered Departments: <span class="text-slate-900 font-black"><?= count($departments) ?></span>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">EduFlow Management System</span>
        </div>
    </footer>

</body>
</html>
