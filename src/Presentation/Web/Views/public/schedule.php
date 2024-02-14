<div class="bg-gray-950 min-h-screen">
    <!-- Hero / Header -->
    <header class="bg-gray-900 border-b border-gray-800">
        <div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 lg:px-8 flex justify-between items-center">
            <div>
                <h1
                    class="text-3xl font-bold bg-gradient-to-r from-violet-400 to-indigo-400 bg-clip-text text-transparent">
                    Class Schedules
                </h1>
                <p class="mt-1 text-sm text-gray-400">View real-time class schedules and teacher status.</p>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Filters -->
        <div class="bg-gray-900 rounded-xl border border-gray-800 p-6 mb-8 shadow-2xl">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- College -->
                <div>
                    <label for="college" class="block text-sm font-medium text-gray-400 mb-2">College</label>
                    <select id="college"
                        class="w-full bg-gray-950 border border-gray-800 rounded-lg px-4 py-2.5 text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all">
                        <option value="">Select College</option>
                        <?php foreach ($colleges as $college): ?>
                            <option value="<?= htmlspecialchars((string) $college->getId()) ?>">
                                <?= htmlspecialchars($college->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Department -->
                <div>
                    <label for="school" class="block text-sm font-medium text-gray-400 mb-2">Department</label>
                    <select id="school" disabled
                        class="w-full bg-gray-950 border border-gray-800 rounded-lg px-4 py-2.5 text-gray-500 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all">
                        <option value="">Select Department</option>
                    </select>
                </div>
                <!-- Year Level -->
                <div>
                    <label for="year_level" class="block text-sm font-medium text-gray-400 mb-2">Year Level</label>
                    <select id="year_level" disabled
                        class="w-full bg-gray-950 border border-gray-800 rounded-lg px-4 py-2.5 text-gray-500 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all">
                        <option value="">All Years</option>
                        <option value="1">1st Year</option>
                        <option value="2">2nd Year</option>
                        <option value="3">3rd Year</option>
                        <option value="4">4th Year</option>
                    </select>
                </div>
                <!-- Section -->
                <div>
                    <label for="section" class="block text-sm font-medium text-gray-400 mb-2">Section</label>
                    <select id="section" disabled
                        class="w-full bg-gray-950 border border-gray-800 rounded-lg px-4 py-2.5 text-gray-500 cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all">
                        <option value="">All Sections</option>
                    </select>
                </div>
                <!-- Search -->
                <div class="flex items-end">
                    <button id="searchBtn" disabled
                        class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium py-2.5 rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Find Schedule
                    </button>
                </div>
            </div>
        </div>

        <!-- Schedule Timetable -->
        <div id="scheduleContainer" class="hidden">
            <div class="bg-gray-900 rounded-xl border border-gray-800 overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border-collapse min-w-[700px]">
                        <thead>
                            <tr class="bg-gray-800 text-gray-300">
                                <th class="px-4 py-3 text-left font-semibold border-r border-gray-700 w-40">Period</th>
                                <th class="px-4 py-3 text-center font-semibold border-r border-gray-700">Mon</th>
                                <th class="px-4 py-3 text-center font-semibold border-r border-gray-700">Tue</th>
                                <th class="px-4 py-3 text-center font-semibold border-r border-gray-700">Wed</th>
                                <th class="px-4 py-3 text-center font-semibold border-r border-gray-700">Thu</th>
                                <th class="px-4 py-3 text-center font-semibold">Fri</th>
                            </tr>
                        </thead>
                        <tbody id="scheduleBody">
                            <!-- Period 1 -->
                            <tr class="border-t border-gray-800" data-period="1">
                                <td class="px-4 py-2 text-gray-400 border-r border-gray-700 align-top">
                                    <div class="font-semibold text-gray-200">Period 1</div>
                                    <div class="text-xs text-gray-500">08:30 – 10:00</div>
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="1" data-period="1">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="2" data-period="1">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="3" data-period="1">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="4" data-period="1">
                                </td>
                                <td class="px-2 py-2 align-top" data-day="5" data-period="1"></td>
                            </tr>
                            <!-- Period 2 -->
                            <tr class="border-t border-gray-800" data-period="2">
                                <td class="px-4 py-2 text-gray-400 border-r border-gray-700 align-top">
                                    <div class="font-semibold text-gray-200">Period 2</div>
                                    <div class="text-xs text-gray-500">10:30 – 12:00</div>
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="1" data-period="2">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="2" data-period="2">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="3" data-period="2">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="4" data-period="2">
                                </td>
                                <td class="px-2 py-2 align-top" data-day="5" data-period="2"></td>
                            </tr>
                            <!-- Lunch -->
                            <tr class="border-t border-gray-800 bg-gray-800/30">
                                <td class="px-4 py-3 text-gray-500 border-r border-gray-700">
                                    <div class="font-semibold">Lunch Break</div>
                                    <div class="text-xs">12:00 – 01:30</div>
                                </td>
                                <td colspan="5" class="px-4 py-3 text-center text-gray-600 italic">— Break —</td>
                            </tr>
                            <!-- Period 3 -->
                            <tr class="border-t border-gray-800" data-period="3">
                                <td class="px-4 py-2 text-gray-400 border-r border-gray-700 align-top">
                                    <div class="font-semibold text-gray-200">Period 3</div>
                                    <div class="text-xs text-gray-500">01:30 – 03:00</div>
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="1" data-period="3">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="2" data-period="3">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="3" data-period="3">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="4" data-period="3">
                                </td>
                                <td class="px-2 py-2 align-top" data-day="5" data-period="3"></td>
                            </tr>
                            <!-- Period 4 -->
                            <tr class="border-t border-gray-800" data-period="4">
                                <td class="px-4 py-2 text-gray-400 border-r border-gray-700 align-top">
                                    <div class="font-semibold text-gray-200">Period 4</div>
                                    <div class="text-xs text-gray-500">03:30 – 05:00</div>
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="1" data-period="4">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="2" data-period="4">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="3" data-period="4">
                                </td>
                                <td class="px-2 py-2 border-r border-gray-800 align-top" data-day="4" data-period="4">
                                </td>
                                <td class="px-2 py-2 align-top" data-day="5" data-period="4"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <p id="noDataMessage" class="hidden text-center text-gray-500 mt-8 text-lg">No schedules found for the
                selected criteria.</p>
        </div>

        <!-- Empty State -->
        <div id="initialState" class="text-center py-20">
            <div
                class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-900 border border-gray-800 mb-4">
                <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                    </path>
                </svg>
            </div>
            <h3 class="text-xl font-medium text-gray-200">Start by selecting a College</h3>
            <p class="text-gray-500 mt-2 max-w-md mx-auto">Select a college and department to view the class schedules
                and teacher availability.</p>
        </div>
    </main>

    <!-- Teacher Details Modal -->
    <div id="teacherModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-950/80 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop">
        </div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-gray-900 border border-gray-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    id="modalPanel">
                    <div class="bg-gray-900 px-4 pb-4 pt-5 sm:p-6 sm:pb-4 border-b border-gray-800">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="mx-auto flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-full bg-indigo-900/30 sm:mx-0 sm:h-12 sm:w-12">
                                <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:ml-6 sm:mt-0 sm:text-left w-full">
                                <h3 class="text-xl font-semibold leading-6 text-white" id="modalTeacherName">Teacher
                                    Name</h3>
                                <p class="text-sm text-indigo-400 mt-1" id="modalTeacherTitle">Title</p>
                            </div>
                        </div>
                    </div>
                    <div class="px-6 py-4 space-y-4">
                        <div class="flex items-center gap-3 text-gray-300">
                            <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m8-2a2 2 0 100-4 2 2 0 000 4z"></path>
                            </svg>
                            <span class="font-medium">Department:</span>
                            <span id="modalTeacherDept" class="text-gray-400">Computer Science</span>
                        </div>
                        <div class="flex items-center gap-3 text-gray-300">
                            <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                </path>
                            </svg>
                            <span class="font-medium">Email:</span>
                            <a href="#" id="modalTeacherEmail"
                                class="text-indigo-400 hover:text-indigo-300 transition-colors">email@example.com</a>
                        </div>
                        <div class="flex items-center gap-3 text-gray-300">
                            <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                </path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span class="font-medium">Office:</span>
                            <span id="modalTeacherOffice" class="text-gray-400">Room 101, Science Block</span>
                        </div>
                    </div>
                    <div class="bg-gray-950/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-800">
                        <button type="button" id="closeModalBtn"
                            class="inline-flex w-full justify-center rounded-md bg-gray-800 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 sm:ml-3 sm:w-auto transition-colors">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // ── Elements ──
    const collegeSelect = document.getElementById('college');
    const schoolSelect = document.getElementById('school');
    const yearSelect = document.getElementById('year_level');
    const sectionSelect = document.getElementById('section');
    const searchBtn = document.getElementById('searchBtn');

    // ── Period Definitions ──
    // Maps a start_time (HH:MM or HH:MM:SS) to a period index.
    // Period 1: 08:30–10:00
    // Period 2: 10:30–12:00
    // Period 3: 13:30–15:00
    // Period 4: 15:30–17:00
    function timeToPeriod(startTime) {
        const [h, m] = startTime.split(':').map(Number);
        const mins = h * 60 + m;
        if (mins >= 510 && mins < 630) return 1;  // 08:30 – 10:30
        if (mins >= 630 && mins < 720) return 2;   // 10:30 – 12:00
        if (mins >= 810 && mins < 930) return 3;   // 13:30 – 15:30
        if (mins >= 930 && mins < 1020) return 4;  // 15:30 – 17:00
        return null; // Outside defined periods
    }

    // ── Cascading Dropdowns ──
    collegeSelect.addEventListener('change', async () => {
        const collegeId = collegeSelect.value;
        // Reset downstream
        schoolSelect.innerHTML = '<option value="">Select Department</option>';
        schoolSelect.disabled = true;
        schoolSelect.classList.add('text-gray-500', 'cursor-not-allowed');
        schoolSelect.classList.remove('text-gray-200');
        yearSelect.value = '';
        yearSelect.disabled = true;
        yearSelect.classList.add('text-gray-500', 'cursor-not-allowed');
        sectionSelect.innerHTML = '<option value="">All Sections</option>';
        sectionSelect.disabled = true;
        sectionSelect.classList.add('text-gray-500', 'cursor-not-allowed');
        searchBtn.disabled = true;

        if (collegeId) {
            try {
                const res = await fetch(`/api/public/schools?college_id=${collegeId}`);
                const schools = await res.json();
                if (schools.length > 0) {
                    schools.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.id;
                        opt.textContent = s.name;
                        schoolSelect.appendChild(opt);
                    });
                    schoolSelect.disabled = false;
                    schoolSelect.classList.remove('text-gray-500', 'cursor-not-allowed');
                    schoolSelect.classList.add('text-gray-200');
                }
            } catch (err) {
                console.error('Failed to fetch schools', err);
            }
        }
    });

    schoolSelect.addEventListener('change', () => {
        if (schoolSelect.value) {
            yearSelect.disabled = false;
            yearSelect.classList.remove('text-gray-500', 'cursor-not-allowed');
            yearSelect.classList.add('text-gray-200');
            searchBtn.disabled = false;
        } else {
            yearSelect.value = '';
            yearSelect.disabled = true;
            yearSelect.classList.add('text-gray-500', 'cursor-not-allowed');
            sectionSelect.innerHTML = '<option value="">All Sections</option>';
            sectionSelect.disabled = true;
            searchBtn.disabled = true;
        }
    });

    yearSelect.addEventListener('change', async () => {
        const schoolId = schoolSelect.value;
        const yearLevel = yearSelect.value;

        sectionSelect.innerHTML = '<option value="">All Sections</option>';
        sectionSelect.disabled = true;
        sectionSelect.classList.add('text-gray-500', 'cursor-not-allowed');

        if (schoolId && yearLevel) {
            try {
                const res = await fetch(`/api/public/classes?school_id=${schoolId}&year_level=${yearLevel}`);
                const classes = await res.json();
                if (classes.length > 0) {
                    classes.forEach(c => {
                        const opt = document.createElement('option');
                        opt.value = c.id;
                        opt.textContent = c.name;
                        sectionSelect.appendChild(opt);
                    });
                    sectionSelect.disabled = false;
                    sectionSelect.classList.remove('text-gray-500', 'cursor-not-allowed');
                    sectionSelect.classList.add('text-gray-200');
                }
            } catch (err) {
                console.error('Failed to fetch sections', err);
            }
        }
    });

    // ── Search & Render ──
    searchBtn.addEventListener('click', loadSchedule);

    async function loadSchedule() {
        const collegeId = collegeSelect.value;
        const schoolId = schoolSelect.value;
        const yearLevel = yearSelect.value;
        const sectionId = sectionSelect.value;

        if (!schoolId) return;

        document.getElementById('initialState').classList.add('hidden');
        document.getElementById('scheduleContainer').classList.remove('hidden');
        document.getElementById('noDataMessage').classList.add('hidden');

        // Clear previous cell content
        document.querySelectorAll('#scheduleBody td[data-day]').forEach(td => {
            td.innerHTML = '';
        });

        try {
            let url = `/api/public/schedule?college_id=${collegeId}&school_id=${schoolId}`;
            if (yearLevel) url += `&year_level=${yearLevel}`;
            if (sectionId) url += `&class_id=${sectionId}`;

            const res = await fetch(url);
            const json = await res.json();
            const data = json.data || [];

            if (data.length === 0) {
                document.getElementById('noDataMessage').classList.remove('hidden');
                return;
            }

            data.forEach(item => {
                const period = timeToPeriod(item.start_time);
                const day = parseInt(item.day_of_week);

                if (!period || day < 1 || day > 5) return; // Skip weekends or unmapped

                const cell = document.querySelector(
                    `#scheduleBody td[data-day="${day}"][data-period="${period}"]`
                );
                if (!cell) return;

                // Determine status colors
                let cardClass = 'bg-gray-800/60 border-gray-700';
                let dotClass = 'bg-gray-500';
                const status = item.teacher_attendance_status;
                if (status === 'ON_TIME') {
                    cardClass = 'bg-emerald-900/30 border-emerald-500/30';
                    dotClass = 'bg-emerald-400';
                } else if (status === 'LATE') {
                    cardClass = 'bg-amber-900/30 border-amber-500/30';
                    dotClass = 'bg-amber-400';
                } else if (status === 'ABSENT') {
                    cardClass = 'bg-red-900/30 border-red-500/30';
                    dotClass = 'bg-red-400';
                }

                const card = document.createElement('div');
                card.className = `p-2 rounded-lg border text-xs cursor-pointer hover:opacity-80 transition-opacity mb-1 ${cardClass}`;
                card.innerHTML = `
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-gray-200 truncate">${escapeHtml(item.subject_name)}</span>
                        <span class="w-2 h-2 rounded-full ${dotClass} flex-shrink-0 ml-1"></span>
                    </div>
                    <div class="text-indigo-300 font-medium truncate">${escapeHtml(item.teacher_name)}</div>
                    <div class="text-gray-500 text-[10px] truncate mt-0.5">${escapeHtml(item.class_name || '')} · ${escapeHtml(item.room_number || 'TBA')}</div>
                `;
                card.onclick = () => openTeacherModal(item.teacher_id);
                cell.appendChild(card);
            });

        } catch (err) {
            console.error('Fetch error', err);
            document.getElementById('noDataMessage').classList.remove('hidden');
            document.getElementById('noDataMessage').textContent = 'Failed to load schedule. Please try again.';
        }
    }

    // ── Modal Logic ──
    const modal = document.getElementById('teacherModal');
    const backdrop = document.getElementById('modalBackdrop');
    const panel = document.getElementById('modalPanel');
    const closeModalBtn = document.getElementById('closeModalBtn');

    window.openTeacherModal = async (teacherId) => {
        document.getElementById('modalTeacherName').textContent = 'Loading...';
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            panel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        });

        try {
            const res = await fetch(`/api/public/teacher/${teacherId}`);
            if (!res.ok) throw new Error('Not found');
            const data = await res.json();

            document.getElementById('modalTeacherName').textContent = data.name;
            document.getElementById('modalTeacherTitle').textContent = data.title || 'Instructor';
            document.getElementById('modalTeacherDept').textContent = data.school_name || 'N/A';
            document.getElementById('modalTeacherEmail').textContent = data.email;
            document.getElementById('modalTeacherEmail').href = `mailto:${data.email}`;
            document.getElementById('modalTeacherOffice').textContent =
                (data.office_building ? data.office_building + ', ' : '') + (data.office_number || 'No Office Info');
        } catch (err) {
            document.getElementById('modalTeacherName').textContent = 'Error loading details';
        }
    };

    function closeModal() {
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
        panel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    closeModalBtn.addEventListener('click', closeModal);
    backdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
</script>