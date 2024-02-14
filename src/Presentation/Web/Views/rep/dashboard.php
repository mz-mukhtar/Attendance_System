<?php
$dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$todayDow = (int) date('N');
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">Today's Schedule</h1>
        <p class="text-gray-400 mt-1">
            <?= $dayNames[$todayDow] ?>,
            <?= date('F j, Y') ?>
        </p>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-xl text-sm">
            ✓
            <?= $success === 'attendance_marked' ? 'Attendance has been recorded.' : htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl text-sm">
            ✕
            <?= htmlspecialchars(urldecode($error)) ?>
        </div>
    <?php endif; ?>

    <!-- Schedules -->
    <?php if (empty($schedules)): ?>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
            <div class="text-4xl mb-4">🎉</div>
            <p class="text-gray-400">No classes scheduled for today.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($schedules as $sched): ?>
                <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 hover:border-gray-700 transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-white">
                                <?= htmlspecialchars($sched['subject_name']) ?>
                            </h3>
                            <p class="text-sm text-gray-400 mt-1">
                                👨‍🏫
                                <?= htmlspecialchars($sched['teacher_name']) ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-2">
                                🕐
                                <?= $sched['start_time'] ?> –
                                <?= $sched['end_time'] ?>
                            </p>
                        </div>

                        <!-- Attendance Status / Actions -->
                        <div class="ml-4 flex-shrink-0">
                            <?php if ($sched['attendance_status'] === 'ON_TIME'): ?>
                                <span
                                    class="inline-flex items-center gap-1.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-2 rounded-lg text-sm font-medium">
                                    ✓ Arrived
                                </span>
                            <?php elseif ($sched['attendance_status'] === 'ABSENT'): ?>
                                <span
                                    class="inline-flex items-center gap-1.5 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-2 rounded-lg text-sm font-medium">
                                    ✕ Absent
                                </span>
                            <?php elseif ($sched['attendance_status'] === 'LATE'): ?>
                                <span
                                    class="inline-flex items-center gap-1.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 px-4 py-2 rounded-lg text-sm font-medium">
                                    ⏳ Late
                                </span>
                            <?php else: ?>
                                <!-- Not yet marked -->
                                <div class="flex gap-2">
                                    <form method="POST" action="/rep/mark-attendance" class="inline">
                                        <input type="hidden" name="schedule_id" value="<?= $sched['id'] ?>">
                                        <input type="hidden" name="status" value="ON_TIME">
                                        <button type="submit"
                                            class="bg-emerald-600 hover:bg-emerald-500 text-white font-medium py-2 px-4 rounded-lg text-sm transition-colors">
                                            ✓ Arrived
                                        </button>
                                    </form>
                                    <form method="POST" action="/rep/mark-attendance" class="inline">
                                        <input type="hidden" name="schedule_id" value="<?= $sched['id'] ?>">
                                        <input type="hidden" name="status" value="ABSENT">
                                        <button type="submit"
                                            class="bg-red-600/80 hover:bg-red-500 text-white font-medium py-2 px-4 rounded-lg text-sm transition-colors">
                                            ✕ Absent
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>