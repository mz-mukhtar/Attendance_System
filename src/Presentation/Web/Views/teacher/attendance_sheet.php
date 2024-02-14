<?php
$pageTitle = 'Take Attendance - Attendance System';
$user = $user ?? null;
$schedule = $schedule ?? null;
$class = $class ?? null;
$students = $students ?? [];
$date = $date ?? date('Y-m-d');
$error = $_GET['error'] ?? null;
?>

<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">
                    Take Attendance: <?= htmlspecialchars($schedule->subjectName ?? 'Unknown') ?>
                </h1>
                <div class="flex items-center space-x-4">
                    <a href="/teacher/dashboard" class="text-sm text-indigo-600 hover:text-indigo-800">← Back to Dashboard</a>
                    <span class="text-sm text-gray-600"><?= htmlspecialchars($user?->getEmail() ?? 'User') ?></span>
                    <a href="/logout" class="text-sm text-indigo-600 hover:text-indigo-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($error === 'missing_data'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">Please mark attendance for at least one student.</p>
            </div>
        <?php elseif ($error === 'save_failed'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">Failed to save attendance. Please try again.</p>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="font-medium text-gray-700">Class:</span>
                    <span class="text-gray-900 ml-2"><?= htmlspecialchars($class->name ?? 'Unknown') ?></span>
                </div>
                <div>
                    <span class="font-medium text-gray-700">Date:</span>
                    <span class="text-gray-900 ml-2"><?= htmlspecialchars($date) ?></span>
                </div>
            </div>
        </div>

        <form method="POST" action="/teacher/attendance" id="attendanceForm">
            <input type="hidden" name="schedule_id" value="<?= $schedule->id ?>">
            <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">

            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900">Student Attendance</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Present</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Absent</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Late</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Excused</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                                        No students found in this class.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= htmlspecialchars($student['name'] ?? $student['email']) ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?= htmlspecialchars($student['email']) ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <input 
                                                type="radio" 
                                                name="attendance[<?= $student['id'] ?>]" 
                                                value="PRESENT"
                                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                            >
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <input 
                                                type="radio" 
                                                name="attendance[<?= $student['id'] ?>]" 
                                                value="ABSENT"
                                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                            >
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <input 
                                                type="radio" 
                                                name="attendance[<?= $student['id'] ?>]" 
                                                value="LATE"
                                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                            >
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <input 
                                                type="radio" 
                                                name="attendance[<?= $student['id'] ?>]" 
                                                value="EXCUSED"
                                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                            >
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                    <button 
                        type="submit"
                        class="w-full px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        Save Attendance
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
    // Ensure at least one student is marked
    document.getElementById('attendanceForm').addEventListener('submit', function(e) {
        const radios = document.querySelectorAll('input[type="radio"]:checked');
        if (radios.length === 0) {
            e.preventDefault();
            alert('Please mark attendance for at least one student.');
            return false;
        }
    });
</script>
</div>

