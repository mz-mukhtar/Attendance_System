<?php
$pageTitle = 'Rep Dashboard - Attendance System';
$user = $user ?? null;
$sessions = $sessions ?? [];
?>

<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">Class Representative Dashboard</h1>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600"><?= htmlspecialchars($user?->getEmail() ?? 'User') ?></span>
                    <a href="/logout" class="text-sm text-indigo-600 hover:text-indigo-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">Today's Sessions</h2>

                <?php if (empty($sessions)): ?>
                    <p class="text-gray-500 text-center py-8">No sessions scheduled for today.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($sessions as $session): ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h3 class="text-lg font-medium text-gray-900"><?= htmlspecialchars($session['subject'] ?? 'N/A') ?></h3>
                                        <p class="text-sm text-gray-500"><?= htmlspecialchars($session['time'] ?? 'N/A') ?></p>
                                        <p class="text-sm text-gray-500">Teacher: <?= htmlspecialchars($session['teacher'] ?? 'N/A') ?></p>
                                    </div>
                                    <div class="flex space-x-2">
                                        <button 
                                            onclick="markArrival(<?= $session['id'] ?? 0 ?>, 'arrived')"
                                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 text-sm font-medium"
                                        >
                                            Arrived
                                        </button>
                                        <button 
                                            onclick="markArrival(<?= $session['id'] ?? 0 ?>, 'absent')"
                                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 text-sm font-medium"
                                        >
                                            Absent
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
    async function markArrival(sessionId, status) {
        try {
            const response = await fetch(`/api/attendance/teacher/${sessionId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    status: status,
                }),
            });

            if (response.ok) {
                alert(`Teacher marked as ${status}`);
                window.location.reload();
            } else {
                const error = await response.json();
                alert('Error: ' + (error.error?.message || 'Failed to mark attendance'));
            }
        } catch (error) {
            alert('Error: Failed to mark attendance');
        }
    }
</script>

