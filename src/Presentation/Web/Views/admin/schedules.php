<?php
$pageTitle = 'Schedules Management - Attendance System';
$user = $user ?? null;
$class = $class ?? null;
$schedules = $schedules ?? [];
$teachers = $teachers ?? [];
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

$dayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
?>

<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">Schedules: <?= htmlspecialchars($class->name ?? 'Unknown Class') ?></h1>
                <div class="flex items-center space-x-4">
                    <a href="/admin/classes" class="text-sm text-indigo-600 hover:text-indigo-800">← Back to Classes</a>
                    <span class="text-sm text-gray-600"><?= htmlspecialchars($user?->getEmail() ?? 'User') ?></span>
                    <a href="/logout" class="text-sm text-indigo-600 hover:text-indigo-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($error === 'missing_fields'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">Please fill in all required fields.</p>
            </div>
        <?php elseif ($error === 'create_failed'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">Failed to create schedule. Please check for conflicts.</p>
            </div>
        <?php elseif ($success === 'schedule_created'): ?>
            <div class="mb-4 rounded-md bg-green-50 p-4">
                <p class="text-sm font-medium text-green-800">Schedule created successfully!</p>
            </div>
        <?php endif; ?>

        <!-- Create Schedule Button -->
        <div class="mb-6">
            <button 
                onclick="openCreateModal()"
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700"
            >
                Add Schedule
            </button>
        </div>

        <!-- Schedules List -->
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <?php if (empty($schedules)): ?>
                <div class="p-8 text-center">
                    <p class="text-gray-500">No schedules found. Create your first schedule.</p>
                </div>
            <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teacher</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($schedules as $schedule): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($dayNames[$schedule['day_of_week']] ?? 'Unknown') ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($schedule['subject_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($schedule['start_time']) ?> - <?= htmlspecialchars($schedule['end_time']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($schedule['teacher_email'] ?? 'Unknown') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create Schedule Modal -->
    <div id="createModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add Schedule</h3>
                <form method="POST" action="/admin/schedules">
                    <input type="hidden" name="class_id" value="<?= $class->id ?>">
                    
                    <div class="mb-4">
                        <label for="subject" class="block text-sm font-medium text-gray-700">Subject</label>
                        <input 
                            type="text" 
                            id="subject" 
                            name="subject" 
                            required
                            placeholder="e.g., Mathematics"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
                    </div>
                    
                    <div class="mb-4">
                        <label for="teacher_id" class="block text-sm font-medium text-gray-700">Teacher</label>
                        <select 
                            id="teacher_id" 
                            name="teacher_id" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
                            <option value="">Select a teacher...</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?= $teacher['id'] ?>">
                                    <?= htmlspecialchars($teacher['name'] ?? $teacher['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="day" class="block text-sm font-medium text-gray-700">Day of Week</label>
                        <select 
                            id="day" 
                            name="day" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
                            <option value="">Select day...</option>
                            <?php foreach ($dayNames as $dayNum => $dayName): ?>
                                <option value="<?= $dayNum ?>"><?= $dayName ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4 grid grid-cols-2 gap-4">
                        <div>
                            <label for="start" class="block text-sm font-medium text-gray-700">Start Time</label>
                            <input 
                                type="time" 
                                id="start" 
                                name="start" 
                                required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            >
                        </div>
                        <div>
                            <label for="end" class="block text-sm font-medium text-gray-700">End Time</label>
                            <input 
                                type="time" 
                                id="end" 
                                name="end" 
                                required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            >
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button 
                            type="button"
                            onclick="closeCreateModal()"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit"
                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700"
                        >
                            Create
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('createModal').classList.remove('hidden');
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.add('hidden');
        }
    </script>
</div>

