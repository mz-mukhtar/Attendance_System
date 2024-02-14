<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Colleges</h1>
            <p class="text-gray-400 mt-1">Manage colleges and their administrators</p>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-xl text-sm">
            ✓
            <?= $success === 'college_created' ? 'College and administrator created successfully.' : htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl text-sm">
            ✕
            <?= htmlspecialchars(urldecode($error)) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Colleges List -->
        <div class="lg:col-span-2">
            <?php if (empty($colleges)): ?>
                <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
                    <div class="text-4xl mb-4">🏛️</div>
                    <p class="text-gray-400">No colleges yet. Create your first one.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($colleges as $college): ?>
                        <div
                            class="bg-gray-900 border border-gray-800 rounded-xl p-5 hover:border-violet-500/30 transition-colors group">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-white group-hover:text-violet-400 transition-colors">
                                        <a href="/college/dashboard?college_id=<?= $college->getId() ?>"
                                            class="hover:underline">
                                            <?= htmlspecialchars($college->getName()) ?>
                                        </a>
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-1">
                                        ID:
                                        <?= $college->getId() ?> · Created:
                                        <?= $college->getCreatedAt()->format('M j, Y') ?>
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="w-2 h-2 bg-emerald-400 rounded-full"></span>
                                    <span class="text-xs text-gray-400">Active</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add College Form -->
        <div>
            <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold text-white mb-6 flex items-center gap-2">
                    <span
                        class="w-8 h-8 bg-violet-500/20 rounded-lg flex items-center justify-center text-violet-400 text-sm">+</span>
                    New College
                </h2>
                <form method="POST" action="/admin/colleges" class="space-y-4">
                    <!-- College Details -->
                    <div>
                        <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">College
                            Details</label>
                        <input type="text" name="college_name" placeholder="College Name" required
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                    </div>

                    <div class="border-t border-gray-800 pt-4">
                        <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Assign
                            Administrator</label>
                        <div class="space-y-3">
                            <input type="text" name="admin_name" placeholder="Admin Full Name" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                            <input type="email" name="admin_email" placeholder="Admin Email" required
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                            <input type="password" name="temp_password" placeholder="Temporary Password" required
                                minlength="8"
                                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                            <p class="text-xs text-gray-500">Admin will be forced to change password on first login.</p>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors mt-2">
                        Create College + Admin
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>