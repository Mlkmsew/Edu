<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();
$stmt = $pdo->query("SELECT * FROM classrooms ORDER BY room_number ASC");
$rooms = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classrooms List - EduFlow</title>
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
                    Classrooms
                </h1>
            </div>
            <div class="flex items-center gap-6">
                <input type="text" id="roomSearch" placeholder="Search room number..." 
                    class="hidden md:block bg-slate-100 border-none rounded-xl px-4 py-2 text-xs focus:ring-2 focus:ring-indigo-500/20 outline-none">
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
        <div class="flex-grow overflow-y-auto custom-scroll p-10">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-6" id="roomsGrid">
                <?php foreach($rooms as $r): ?>
                <div class="room-card p-8 bg-white border border-slate-200 rounded-[2rem] text-center shadow-sm hover:shadow-xl hover:border-indigo-400 hover:-translate-y-1 transition-all duration-300 group">
                    <div class="w-16 h-16 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4 group-hover:bg-indigo-600 group-hover:text-white transition-colors duration-300">
                        🏢
                    </div>
                    <span class="block text-lg font-black text-slate-800 room-number"><?= htmlspecialchars($r['room_number'] ?? '') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="noResults" class="hidden flex flex-col items-center justify-center text-center py-20">
                <div class="w-16 h-16 bg-slate-200 rounded-full flex items-center justify-center text-2xl mb-4">📍</div>
                <h3 class="text-slate-900 font-bold">Room not found</h3>
                <p class="text-slate-400 text-sm mt-1">Double check the room number and try again.</p>
            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 px-10 py-4 flex-shrink-0 z-20 flex justify-between items-center shadow-inner">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            Total Available Rooms: <span class="text-slate-900 font-black"><?= count($rooms) ?></span>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">EduFlow Campus Management</span>
        </div>
    </footer>

    <script>
        const searchInput = document.getElementById('roomSearch');
        const cards = document.querySelectorAll('.room-card');
        const noResults = document.getElementById('noResults');

        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase();
            let visibleCount = 0;

            cards.forEach(card => {
                const number = card.querySelector('.room-number').textContent.toLowerCase();
                if (number.includes(searchTerm)) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            noResults.classList.toggle('hidden', visibleCount > 0);
        });
    </script>
</body>
</html>
