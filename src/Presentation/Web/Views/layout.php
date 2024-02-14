<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Teacher Punctuality System' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-950 text-gray-100 min-h-screen flex flex-col">
    <?php
    $showNav = isset($user) && $user !== null;
    $userRole = $showNav ? $user->getRoleId() : null;
    $roleName = match ($userRole) {
        1 => 'Super Admin',
        2 => 'College Admin',
        3 => 'School Admin',
        4 => 'Teacher',
        5 => 'Class Rep',
        default => 'User',
    };

    // Drill-down Context
    $isDrillDown = $isDrillDown ?? false;
    $drillDownContext = $drillDownContext ?? '';
    ?>

    <?php if ($showNav): ?>
        <nav class="bg-gray-900/80 backdrop-blur-xl border-b border-gray-800 sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <!-- Logo & Desktop Nav -->
                    <div class="flex items-center">
                        <span
                            class="text-xl font-bold bg-gradient-to-r from-violet-400 to-indigo-400 bg-clip-text text-transparent mr-8">
                            TPS
                        </span>

                        <!-- Desktop Links -->
                        <div class="hidden md:flex items-center space-x-6">
                            <?php if ($userRole === 1): ?>
                                <a href="/admin/colleges"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Colleges</a>
                                <a href="/admin/reports"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Reports</a>
                            <?php elseif ($userRole === 2): ?>
                                <a href="/college/dashboard"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Schools</a>
                                <a href="/admin/reports"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Reports</a>
                            <?php elseif ($userRole === 3): ?>
                                <a href="/school/dashboard"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Dashboard</a>
                                <a href="/admin/reports"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Reports</a>
                            <?php elseif ($userRole === 5): ?>
                                <a href="/rep/dashboard"
                                    class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Mark
                                    Attendance</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- User Menu & Mobile Hamburger -->
                    <div class="flex items-center gap-4">
                        <!-- Desktop User Menu -->
                        <div class="hidden md:flex items-center gap-4">
                            <div class="flex flex-col items-end">
                                <span
                                    class="text-sm font-medium text-white"><?= htmlspecialchars($user->getName()) ?></span>
                                <span
                                    class="text-xs text-gray-500 bg-gray-800 px-2 py-0.5 rounded-full"><?= htmlspecialchars($roleName) ?></span>
                            </div>
                            <div class="h-8 w-px bg-gray-800"></div>
                            <a href="/profile/change-password"
                                class="text-sm text-gray-400 hover:text-white transition-colors">Password</a>
                            <a href="/logout" class="text-sm text-red-400 hover:text-red-300 transition-colors">Logout</a>
                        </div>

                        <!-- Mobile Menu Button -->
                        <button id="mobile-menu-btn" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden border-t border-gray-800 bg-gray-900">
                <div class="px-4 pt-4 pb-6 space-y-2">
                    <div class="mb-4 pb-4 border-b border-gray-800">
                        <div class="text-base font-medium text-white"><?= htmlspecialchars($user->getName()) ?></div>
                        <div class="text-sm text-gray-500"><?= htmlspecialchars($roleName) ?></div>
                    </div>

                    <?php if ($userRole === 1): ?>
                        <a href="/admin/colleges" class="block py-2 text-gray-300 hover:text-white">Colleges</a>
                        <a href="/admin/reports" class="block py-2 text-gray-300 hover:text-white">Reports</a>
                    <?php elseif ($userRole === 2): ?>
                        <a href="/college/dashboard" class="block py-2 text-gray-300 hover:text-white">Schools</a>
                        <a href="/admin/reports" class="block py-2 text-gray-300 hover:text-white">Reports</a>
                    <?php elseif ($userRole === 3): ?>
                        <a href="/school/dashboard" class="block py-2 text-gray-300 hover:text-white">Dashboard</a>
                        <a href="/admin/reports" class="block py-2 text-gray-300 hover:text-white">Reports</a>
                    <?php elseif ($userRole === 5): ?>
                        <a href="/rep/dashboard" class="block py-2 text-gray-300 hover:text-white">Mark Attendance</a>
                    <?php endif; ?>

                    <div class="pt-4 border-t border-gray-800 mt-2">
                        <a href="/profile/change-password" class="block py-2 text-gray-400 hover:text-white">Change
                            Password</a>
                        <a href="/logout" class="block py-2 text-red-400 hover:text-red-300">Logout</a>
                    </div>
                </div>
            </div>
        </nav>

        <?php if ($isDrillDown): ?>
            <div
                class="bg-amber-500/10 border-b border-amber-500/20 text-amber-400 px-4 py-2 text-sm text-center flex items-center justify-center gap-2">
                <span class="font-semibold">⚠️ Viewing As:</span> <?= htmlspecialchars($drillDownContext) ?>
                <a href="<?= $userRole === 1 ? '/admin/colleges' : '/college/dashboard' ?>"
                    class="ml-2 underline hover:text-amber-300 text-xs uppercase tracking-wider font-bold">Return to
                    Dashboard</a>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <!-- Main Content -->
    <main class="flex-grow">
        <?php if (isset($content)): ?>
            <?= $content ?>
        <?php else: ?>
            <div class="max-w-7xl mx-auto p-6">
                <p class="text-gray-400">No content available.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 border-t border-gray-800 py-8 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-gray-500 text-sm">
                &copy; 2024 Attendance System. All rights reserved.
            </p>
            <p class="text-gray-600 text-xs mt-2">
                Powered by <span class="text-violet-500 font-medium">EthioNext</span>
            </p>
        </div>
    </footer>

    <!-- Mobile Menu Script -->
    <script>
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => {
                menu.classList.toggle('hidden');
            });
        }
    </script>
</body>

</html>