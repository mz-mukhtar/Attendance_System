<?php
$pageTitle = 'Teacher Dashboard - Attendance System';
$user = $user ?? null;
$schedules = $schedules ?? [];
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

$dayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
?>

<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">My Schedules</h1>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600"><?= htmlspecialchars($user?->getEmail() ?? 'User') ?></span>
                    <a href="/logout" class="text-sm text-indigo-600 hover:text-indigo-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($error === 'no_schedule'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">Please select a schedule.</p>
            </div>
        <?php elseif ($error === 'unauthorized'): ?>
            <div class="mb-4 rounded-md bg-red-50 p-4">
                <p class="text-sm font-medium text-red-800">You are not authorized to access this schedule.</p>
            </div>
        <?php elseif ($success === 'attendance_saved'): ?>
            <div class="mb-4 rounded-md bg-green-50 p-4">
                <p class="text-sm font-medium text-green-800">Attendance saved successfully!</p>
            </div>
        <?php endif; ?>

        <?php if (empty($schedules)): ?>
            <div class="bg-white shadow rounded-lg p-8 text-center">
                <p class="text-gray-500">No schedules assigned. Please contact your administrator.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($schedules as $schedule): ?>
                    <div class="bg-white shadow rounded-lg p-6">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900">
                                    <?= htmlspecialchars($schedule['subject_name']) ?>
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">
                                    <?= htmlspecialchars($schedule['class_name'] ?? 'Unknown Class') ?> 
                                    (<?= htmlspecialchars($schedule['academic_year'] ?? 'N/A') ?>)
                                </p>
                                <div class="mt-2 flex items-center space-x-4 text-sm text-gray-500">
                                    <span>
                                        <?= htmlspecialchars($dayNames[$schedule['day_of_week']] ?? 'Unknown') ?>
                                    </span>
                                    <span>
                                        <?= htmlspecialchars($schedule['start_time']) ?> - 
                                        <?= htmlspecialchars($schedule['end_time']) ?>
                                    </span>
                                </div>
                            </div>
                            <a 
                                href="/teacher/attendance?scheduleId=<?= $schedule['id'] ?>&date=<?= date('Y-m-d') ?>"
                                class="ml-4 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700"
                            >
                                Take Attendance
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

