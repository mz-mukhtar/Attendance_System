<?php
$pageTitle = 'Classes Management - Attendance System';
$user = $user ?? null;
$schools = $schools ?? [];
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;
?>

<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">Classes Management</h1>
                <div class="flex items-center space-x-4">
                    <a href="/dashboard/admin" class="text-sm text-indigo-600 hover:text-indigo-800">← Back to Dashboard</a>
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
                <p class="text-sm font-medium text-red-800">Failed to create class. Please try again.</p>
            </div>
        <?php elseif ($success === 'class_created'): ?>
            <div class="mb-4 rounded-md bg-green-50 p-4">
                <p class="text-sm font-medium text-green-800">Class created successfully!</p>
            </div>
        <?php endif; ?>

        <!-- Create Class Button -->
        <div class="mb-6">
            <button 
                onclick="openCreateModal()"
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700"
            >
                Create New Class
            </button>
        </div>

        <!-- Schools and Classes List -->
        <div class="space-y-6">
            <?php if (empty($schools)): ?>
                <div class="bg-white shadow rounded-lg p-8 text-center">
                    <p class="text-gray-500">No schools found. Please create schools first.</p>
                </div>
            <?php else: ?>
                <?php foreach ($schools as $school): ?>
                    <div class="bg-white shadow rounded-lg overflow-hidden">
                        <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200">
                            <h2 class="text-lg font-semibold text-gray-900">
                                <?= htmlspecialchars($school['campus_name'] ?? 'Unknown Campus') ?> → 
                                <?= htmlspecialchars($school['college_name'] ?? 'Unknown College') ?> → 
                                <?= htmlspecialchars($school['name']) ?>
                            </h2>
                        </div>
                        <div class="px-6 py-4">
                            <?php if (empty($school['classes'])): ?>
                                <p class="text-gray-500 text-sm">No classes in this school.</p>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <?php foreach ($school['classes'] as $class): ?>
                                        <div class="flex justify-between items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50">
                                            <div>
                                                <h3 class="font-medium text-gray-900"><?= htmlspecialchars($class['name']) ?></h3>
                                                <p class="text-sm text-gray-500">Academic Year: <?= htmlspecialchars($class['academic_year']) ?></p>
                                            </div>
                                            <a 
                                                href="/admin/schedules?classId=<?= $class['id'] ?>"
                                                class="px-4 py-2 text-sm font-medium text-indigo-600 hover:text-indigo-800"
                                            >
                                                Manage Schedules →
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create Class Modal -->
    <div id="createModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Create New Class</h3>
                <form method="POST" action="/admin/classes">
                    <div class="mb-4">
                        <label for="school_id" class="block text-sm font-medium text-gray-700">School</label>
                        <select 
                            id="school_id" 
                            name="school_id" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
                            <option value="">Select a school...</option>
                            <?php foreach ($schools as $school): ?>
                                <option value="<?= $school['id'] ?>">
                                    <?= htmlspecialchars($school['campus_name'] ?? 'Unknown') ?> → 
                                    <?= htmlspecialchars($school['college_name'] ?? 'Unknown') ?> → 
                                    <?= htmlspecialchars($school['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-700">Class Name</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            required
                            placeholder="e.g., CS101"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
                    </div>
                    <div class="mb-4">
                        <label for="academic_year" class="block text-sm font-medium text-gray-700">Academic Year</label>
                        <input 
                            type="text" 
                            id="academic_year" 
                            name="academic_year" 
                            required
                            placeholder="e.g., 2024/2025"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                        >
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

