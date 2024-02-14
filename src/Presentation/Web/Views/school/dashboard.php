<?php
$dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumbs -->
    <?php if (!empty($breadcrumbs)): ?>
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2">
                <?php foreach ($breadcrumbs as $index => $crumb): ?>
                    <li>
                        <div class="flex items-center">
                            <?php if ($index > 0): ?>
                                <svg class="h-5 w-5 flex-shrink-0 text-gray-500" fill="currentColor" viewBox="0 0 20 20"
                                    aria-hidden="true">
                                    <path d="M5.555 17.776l8-16 .894.448-8 16-.894-.448z" />
                                </svg>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($crumb['url']) ?>"
                                class="ml-2 text-sm font-medium text-gray-400 hover:text-white transition-colors <?= $index === count($breadcrumbs) - 1 ? 'text-white' : '' ?>">
                                <?= htmlspecialchars($crumb['label']) ?>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
    <?php endif; ?>

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">School Dashboard</h1>
        <p class="text-gray-400 mt-1">Manage classes, teachers, and schedules</p>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-xl text-sm">
            ✓
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl text-sm">
            ✕
            <?= htmlspecialchars(urldecode($error)) ?>
        </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="flex space-x-1 bg-gray-900 rounded-xl p-1 mb-8 w-fit">
        <?php
        $tabBaseUrl = '/school/dashboard';
        if (!empty($_GET['school_id'])) {
            $tabBaseUrl .= '?school_id=' . htmlspecialchars((string) $_GET['school_id']) . '&tab=';
        } else {
            $tabBaseUrl .= '?tab=';
        }
        ?>
        <?php foreach (['classes' => 'Classes', 'teachers' => 'Teachers', 'schedules' => 'Schedules', 'history' => 'Attendance History'] as $key => $label): ?>
            <a href="<?= $tabBaseUrl . $key ?>"
                class="px-5 py-2 rounded-lg text-sm font-medium transition-colors <?= $tab === $key ? 'bg-violet-600 text-white' : 'text-gray-400 hover:text-white' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ═══════════ CLASSES TAB ═══════════ -->
    <?php if ($tab === 'classes'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <?php if (empty($classesGrouped)): ?>
                    <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
                        <div class="text-4xl mb-4">📚</div>
                        <p class="text-gray-400">No classes yet.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($classesGrouped as $yearLevel => $classes): ?>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-3">Year
                                    <?= $yearLevel ?>
                                </h3>
                                <div class="space-y-2">
                                    <?php foreach ($classes as $class): ?>
                                        <div
                                            class="bg-gray-900 border border-gray-800 rounded-xl p-4 hover:border-violet-500/30 transition-colors">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <span class="font-semibold text-white">
                                                        <?= htmlspecialchars($class->name) ?>
                                                    </span>
                                                    <span class="text-xs text-gray-500 ml-2">
                                                        <?= htmlspecialchars($class->academicYear) ?>
                                                    </span>
                                                </div>
                                                <span class="text-xs bg-gray-800 text-gray-400 px-2 py-1 rounded">ID:
                                                    <?= $class->id ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Add Class Form -->
            <div>
                <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold text-white mb-6 flex items-center gap-2">
                        <span
                            class="w-8 h-8 bg-violet-500/20 rounded-lg flex items-center justify-center text-violet-400 text-sm">+</span>
                        New Class
                    </h2>
                    <form method="POST" action="/school/classes" class="space-y-4">
                        <?php if (!empty($_GET['school_id'])): ?>
                            <input type="hidden" name="context_school_id"
                                value="<?= htmlspecialchars((string) $_GET['school_id']) ?>">
                        <?php endif; ?>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Class
                                Details</label>
                            <select name="year_level" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                                <?php for ($y = 1; $y <= 7; $y++): ?>
                                    <option value="<?= $y ?>">Year
                                        <?= $y ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <input type="text" name="section_name" placeholder="Section (e.g. A, B, C)" required
                                class="mt-3 w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                            <input type="text" name="academic_year" placeholder="Academic Year (e.g. 2025)"
                                value="<?= date('Y') ?>"
                                class="mt-3 w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                        </div>

                        <div class="border-t border-gray-800 pt-4">
                            <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Assign
                                Class Representative</label>
                            <div class="space-y-3">
                                <input type="text" name="rep_name" placeholder="Rep Full Name" required
                                    class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                                <input type="email" name="rep_email" placeholder="Rep Email" required
                                    class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                                <input type="password" name="temp_password" placeholder="Temporary Password" required
                                    minlength="8"
                                    class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                                <p class="text-xs text-gray-500">Rep will be forced to change password on first login.</p>
                            </div>
                        </div>

                        <button type="submit"
                            class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">
                            Create Class + Rep
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ═══════════ TEACHERS TAB ═══════════ -->
    <?php elseif ($tab === 'teachers'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <?php if (empty($teachers)): ?>
                    <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
                        <div class="text-4xl mb-4">👨‍🏫</div>
                        <p class="text-gray-400">No teachers registered yet.</p>
                    </div>
                <?php else: ?>
                    <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-800">
                                    <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-5 py-3">
                                        Name</th>
                                    <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-5 py-3">
                                        Email</th>
                                    <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-5 py-3">
                                        ID</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-800">
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr class="hover:bg-gray-800/50 transition-colors">
                                        <td class="px-5 py-3 text-sm text-white">
                                            <?= htmlspecialchars($teacher['name']) ?>
                                        </td>
                                        <td class="px-5 py-3 text-sm text-gray-400">
                                            <?= htmlspecialchars($teacher['email']) ?>
                                        </td>
                                        <td class="px-5 py-3 text-sm text-gray-500">
                                            <?= $teacher['id'] ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Add Teacher Form (Removed: Teachers are managed by College Admin) -->
            <div>
                <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">Teacher Management</h2>
                    <p class="text-gray-400 text-sm mb-4">
                        Teachers are managed at the College level. Contact your College Administrator to add new teachers.
                    </p>
                </div>
            </div>
        </div>

        <!-- ═══════════ SCHEDULES TAB ═══════════ -->
    <?php elseif ($tab === 'schedules'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <?php if (empty($schedules)): ?>
                    <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
                        <div class="text-4xl mb-4">📅</div>
                        <p class="text-gray-400">No schedules created yet.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($schedules as $sched): ?>
                            <div
                                class="bg-gray-900 border border-gray-800 rounded-xl p-4 hover:border-violet-500/30 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-semibold text-white">
                                            <?= htmlspecialchars($sched['subject_name']) ?>
                                        </span>
                                        <span class="text-gray-500 text-xs ml-2">
                                            Year
                                            <?= $sched['year_level'] ?> –
                                            <?= htmlspecialchars($sched['class_name']) ?>
                                        </span>
                                    </div>
                                    <span class="text-xs bg-gray-800 text-gray-400 px-2 py-1 rounded">
                                        <?= $dayNames[$sched['day_of_week']] ?? '' ?>
                                        <?= $sched['start_time'] ?>–
                                        <?= $sched['end_time'] ?>
                                    </span>
                                </div>
                                <p class="text-sm text-gray-400 mt-1">Teacher:
                                    <?= htmlspecialchars($sched['teacher_name']) ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Add Schedule Form -->
            <div>
                <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold text-white mb-6 flex items-center gap-2">
                        <span
                            class="w-8 h-8 bg-violet-500/20 rounded-lg flex items-center justify-center text-violet-400 text-sm">+</span>
                        New Schedule
                    </h2>
                    <form method="POST" action="/school/schedules" class="space-y-4">
                        <?php if (!empty($_GET['school_id'])): ?>
                            <input type="hidden" name="context_school_id"
                                value="<?= htmlspecialchars((string) $_GET['school_id']) ?>">
                        <?php endif; ?>
                        <select name="class_id" required
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                            <option value="">Select Class</option>
                            <?php foreach ($classesGrouped as $yearLevel => $classes): ?>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class->id ?>">Year
                                        <?= $yearLevel ?> –
                                        <?= htmlspecialchars($class->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </select>
                        <!-- Teacher Search (Replacing Dropdown) -->
                        <div class="relative">
                            <label for="teacher_search" class="block text-sm font-medium text-gray-400 mb-1">Teacher</label>
                            <input type="text" id="teacher_search" placeholder="Search teacher..." autocomplete="off"
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                            <input type="hidden" name="teacher_id" id="hidden_teacher_id" required>
                            <div id="teacher_results"
                                class="absolute z-10 w-full mt-1 bg-gray-800 border border-gray-700 rounded-md shadow-lg hidden max-h-60 overflow-y-auto">
                            </div>
                        </div>
                        <script>
                            (function () {
                                const searchInput = document.getElementById('teacher_search');
                                const resultsDiv = document.getElementById('teacher_results');
                                const hiddenInput = document.getElementById('hidden_teacher_id');
                                let schoolId = <?= $schoolId ?? 0 ?>;

                                searchInput.addEventListener('input', async function () {
                                    const query = this.value;
                                    if (query.length < 2) {
                                        resultsDiv.classList.add('hidden');
                                        return;
                                    }

                                    try {
                                        const res = await fetch(`/school/teachers/search?q=${encodeURIComponent(query)}&school_id=${schoolId}`);
                                        const teachers = await res.json();

                                        resultsDiv.innerHTML = '';
                                        if (teachers.length > 0) {
                                            resultsDiv.classList.remove('hidden');
                                            teachers.forEach(teacher => {
                                                const div = document.createElement('div');
                                                div.className = 'px-4 py-2 hover:bg-gray-700 cursor-pointer text-sm text-gray-200 border-b border-gray-700 last:border-0';
                                                div.textContent = teacher.name + ' (' + teacher.email + ')';
                                                div.onclick = function () {
                                                    searchInput.value = teacher.name;
                                                    hiddenInput.value = teacher.id;
                                                    resultsDiv.classList.add('hidden');
                                                };
                                                resultsDiv.appendChild(div);
                                            });
                                        } else {
                                            resultsDiv.classList.add('hidden');
                                        }
                                    } catch (e) {
                                        console.error('Search failed', e);
                                    }
                                });

                                document.addEventListener('click', function (e) {
                                    if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                                        resultsDiv.classList.add('hidden');
                                    }
                                });
                            })();
                        </script>
                        <input type="text" name="subject_name" placeholder="Subject Name" required
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                        <select name="day_of_week" required
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                            <option value="">Day of Week</option>
                            <?php for ($d = 1; $d <= 7; $d++): ?>
                                <option value="<?= $d ?>">
                                    <?= $dayNames[$d] ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="time" name="start_time" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                            <input type="time" name="end_time" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                        </div>
                        <input type="text" name="room_number" placeholder="Room Number (e.g. 301)"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 transition-colors">
                        <button type="submit"
                            class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">
                            Create Schedule
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php elseif ($tab === 'history'): ?>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
            <div class="p-6 border-b border-gray-800">
                <h2 class="text-lg font-semibold text-white">Attendance History</h2>
                <p class="text-sm text-gray-400 mt-1">Recent teacher attendance records</p>
            </div>

            <?php if (empty($attendanceHistory)): ?>
                <div class="p-12 text-center">
                    <div class="text-4xl mb-4">📅</div>
                    <p class="text-gray-400">No attendance records found.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-gray-800/50">
                                <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-6 py-3">
                                    Date/Time</th>
                                <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-6 py-3">
                                    Teacher</th>
                                <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-6 py-3">Class
                                    / Subject</th>
                                <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-6 py-3">
                                    Status</th>
                                <th class="text-left text-xs font-medium text-gray-400 uppercase tracking-wider px-6 py-3">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800">
                            <?php foreach ($attendanceHistory as $record): ?>
                                <tr class="hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-white"><?= date('M j, Y', strtotime($record['date'])) ?></div>
                                        <div class="text-xs text-gray-500"><?= date('H:i', strtotime($record['start_time'])) ?> -
                                            <?= date('H:i', strtotime($record['end_time'])) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                        <?= htmlspecialchars($record['teacher_name']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-white"><?= htmlspecialchars($record['subject_name']) ?></div>
                                        <div class="text-xs text-gray-500">Year <?= $record['year_level'] ?> -
                                            <?= htmlspecialchars($record['class_name']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColor = match ($record['system_status']) {
                                            'PRESENT' => 'bg-emerald-500/10 text-emerald-500 border-emerald-500/20',
                                            'LATE' => 'bg-amber-500/10 text-amber-500 border-amber-500/20',
                                            'ABSENT' => 'bg-red-500/10 text-red-500 border-red-500/20',
                                            default => 'bg-gray-700 text-gray-400 border-gray-600',
                                        };
                                        ?>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $statusColor ?>">
                                            <?= $record['system_status'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <button onclick="openEditModal(<?= $record['id'] ?>, '<?= $record['system_status'] ?>')"
                                            class="text-violet-400 hover:text-violet-300 font-medium text-xs">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Edit Attendance Modal -->
        <div id="editAttendanceModal"
            class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-gray-900 border border-gray-800 rounded-2xl w-full max-w-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-semibold text-white">Override Attendance</h2>
                    <button onclick="document.getElementById('editAttendanceModal').classList.add('hidden')"
                        class="text-gray-400 hover:text-white">✕</button>
                </div>
                <form method="POST" action="/school/attendance/update">
                    <input type="hidden" name="attendance_id" id="edit_attendance_id">
                    <?php if (!empty($schoolId)): ?>
                        <input type="hidden" name="school_id" value="<?= htmlspecialchars((string) $schoolId) ?>">
                    <?php endif; ?>
                    <?php if (!empty($_GET['school_id'])): ?>
                        <input type="hidden" name="context_school_id"
                            value="<?= htmlspecialchars((string) $_GET['school_id']) ?>">
                    <?php endif; ?>

                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Status</label>
                            <select name="status" id="edit_attendance_status"
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500">
                                <option value="PRESENT">PRESENT</option>
                                <option value="LATE">LATE</option>
                                <option value="ABSENT">ABSENT</option>
                            </select>
                        </div>
                        <button type="submit"
                            class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditModal(id, currentStatus) {
                document.getElementById('edit_attendance_id').value = id;
                document.getElementById('edit_attendance_status').value = currentStatus;
                document.getElementById('editAttendanceModal').classList.remove('hidden');
            }
        </script>
    <?php endif; ?>
</div>