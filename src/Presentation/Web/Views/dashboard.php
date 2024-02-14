<?php
$pageTitle = 'Dashboard - Attendance System';
$user = $user ?? null;
$message = $message ?? 'Welcome';
?>

<div class="min-h-screen bg-gray-100">
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600"><?= htmlspecialchars($user?->getEmail() ?? 'User') ?></span>
                    <a href="/logout" class="text-sm text-indigo-600 hover:text-indigo-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white shadow rounded-lg p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4"><?= htmlspecialchars($message) ?></h2>
            <p class="text-gray-600">Your dashboard is being set up.</p>
        </div>
    </main>
</div>

