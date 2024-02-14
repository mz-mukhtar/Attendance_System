<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <!-- Back Button -->
            <?php
            $backUrl = match ($roleId ?? 1) {
                1 => '/admin/colleges',
                2 => '/college/dashboard',
                3 => '/school/dashboard',
                default => '/admin/colleges',
            };
            ?>
            <a href="<?= $backUrl ?>"
                class="inline-flex items-center gap-2 text-sm text-gray-400 hover:text-white bg-gray-800 hover:bg-gray-700 border border-gray-700 px-3 py-2 rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Dashboard
            </a>

            <div>
                <nav class="flex" aria-label="Breadcrumb">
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
                <h1 class="mt-2 text-2xl font-bold text-white"><?= htmlspecialchars($pageTitle) ?></h1>
            </div>
        </div>

        <!-- Date Filter -->
        <form action="" method="GET" class="flex items-end gap-2 flex-wrap">
            <?php if ($contextCollegeId): ?>
                <input type="hidden" name="college_id" value="<?= $contextCollegeId ?>">
            <?php endif; ?>
            <?php if ($contextSchoolId): ?>
                <input type="hidden" name="school_id" value="<?= $contextSchoolId ?>">
            <?php endif; ?>

            <div>
                <label for="start_date" class="block text-xs font-medium text-gray-400 mb-1">Start Date</label>
                <input type="date" name="start_date" id="start_date"
                    value="<?= htmlspecialchars($_GET['start_date'] ?? '') ?>"
                    class="bg-gray-800 border border-gray-700 text-white text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full p-2">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-medium text-gray-400 mb-1">End Date</label>
                <input type="date" name="end_date" id="end_date"
                    value="<?= htmlspecialchars($_GET['end_date'] ?? '') ?>"
                    class="bg-gray-800 border border-gray-700 text-white text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full p-2">
            </div>
            <button type="submit"
                class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg text-sm transition-colors">
                Filter
            </button>
        </form>
    </div>

    <!-- Scoreboard Table -->
    <div class="bg-gray-900 rounded-xl border border-gray-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-400">
                <thead class="bg-gray-800 text-gray-200 uppercase font-medium">
                    <tr>
                        <th scope="col" class="px-6 py-4">Rank</th>
                        <th scope="col" class="px-6 py-4">Name</th>
                        <th scope="col" class="px-6 py-4 text-center">On-Time %</th>
                        <th scope="col" class="px-6 py-4 text-center">Avg. Lateness</th>
                        <th scope="col" class="px-6 py-4 text-center">Absences</th>
                        <th scope="col" class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                No data available for this period.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $index => $row): ?>
                            <tr class="hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 font-mono text-gray-500">#<?= $index + 1 ?></td>
                                <td class="px-6 py-4 font-medium text-white">
                                    <?php
                                    $name = match ($reportLevel) {
                                        'colleges' => $row['college_name'] ?? 'Unknown',
                                        'schools' => $row['school_name'] ?? 'Unknown',
                                        'teachers' => $row['teacher_name'] ?? 'Unknown',
                                        default => 'Unknown'
                                    };
                                    echo htmlspecialchars($name);
                                    ?>
                                    <?php if ($reportLevel === 'teachers' && isset($row['title'])): ?>
                                        <span
                                            class="ml-2 text-xs text-gray-500 bg-gray-800 px-2 py-0.5 rounded"><?= htmlspecialchars($row['title']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php
                                    $score = (float) ($row['on_time_percentage'] ?? 0);
                                    $colorClass = $score >= 90 ? 'text-emerald-400' : ($score >= 75 ? 'text-amber-400' : 'text-red-400');
                                    ?>
                                    <span class="font-bold <?= $colorClass ?>"><?= number_format($score, 1) ?>%</span>
                                </td>
                                <td class="px-6 py-4 text-center font-mono">
                                    <?= isset($row['avg_lateness_minutes']) ? number_format((float) $row['avg_lateness_minutes'], 0) . 'm' : '-' ?>
                                </td>
                                <td class="px-6 py-4 text-center text-gray-300">
                                    <?= $row['total_absent'] ?? 0 ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <?php if ($reportLevel === 'colleges'): ?>
                                        <a href="/admin/reports?college_id=<?= $row['college_id'] ?>"
                                            class="text-indigo-400 hover:text-indigo-300 hover:underline font-medium">View
                                            Schools</a>
                                    <?php elseif ($reportLevel === 'schools'): ?>
                                        <?php if ($roleId === 1 || $roleId === 2): ?>
                                            <a href="/admin/reports?school_id=<?= $row['school_id'] ?>"
                                                class="text-indigo-400 hover:text-indigo-300 hover:underline font-medium">View
                                                Teachers</a>
                                        <?php else: ?>
                                            <span class="text-gray-600 cursor-not-allowed">View Teachers</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-gray-600">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>