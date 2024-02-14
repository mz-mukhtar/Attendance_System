<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumbs -->
    <?php if (!empty($breadcrumbs)): ?>
        <nav class="flex mb-6" aria-label="Breadcrumb">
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
    <?php endif; ?>

    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Schools</h1>
            <p class="text-gray-400 mt-1">Manage schools and their administrators</p>
        </div>
        <div class="flex gap-3">
            <button onclick="document.getElementById('addTeacherModal').classList.remove('hidden')"
                class="bg-gray-800 hover:bg-gray-700 text-gray-200 font-medium py-2.5 px-5 rounded-lg text-sm transition-colors flex items-center gap-2 border border-gray-700">
                <span>+</span> Add Teacher
            </button>
            <button onclick="document.getElementById('addSchoolModal').classList.remove('hidden')"
                class="bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-5 rounded-lg text-sm transition-colors flex items-center gap-2">
                <span>+</span> Add School
            </button>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-xl text-sm">
            ✓
            <?= $success === 'school_created' ? 'School and administrator created successfully.' : htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl text-sm">
            ✕
            <?= htmlspecialchars(urldecode($error)) ?>
        </div>
    <?php endif; ?>

    <!-- Schools List -->
    <?php if (empty($schools)): ?>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-12 text-center">
            <div class="text-4xl mb-4">🏫</div>
            <p class="text-gray-400">No schools yet. Add your first school.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($schools as $school): ?>
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-5 hover:border-violet-500/30 transition-colors">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-white hover:text-violet-400 transition-colors">
                                <a href="/school/dashboard?school_id=<?= $school->getId() ?>" class="hover:underline">
                                    <?= htmlspecialchars($school->getName()) ?>
                                </a>
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">
                                <?= $school->getProgramDurationYears() ?> year program
                            </p>
                        </div>
                        <span class="w-2 h-2 bg-emerald-400 rounded-full mt-2"></span>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-800 text-xs text-gray-500">
                        Created
                        <?= $school->getCreatedAt()->format('M j, Y') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Add School Modal -->
    <div id="addSchoolModal"
        class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <!-- ... (existing school modal content) ... -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-white">New School + Administrator</h2>
                <button onclick="document.getElementById('addSchoolModal').classList.add('hidden')"
                    class="text-gray-400 hover:text-white">✕</button>
            </div>
            <form method="POST" action="/college/schools" class="space-y-4">
                <?php if (!empty($_GET['college_id'])): ?>
                    <input type="hidden" name="context_college_id"
                        value="<?= htmlspecialchars((string) $_GET['college_id']) ?>">
                <?php endif; ?>
                <div>
                    <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">School
                        Details</label>
                    <input type="text" name="school_name" placeholder="School / Department Name" required
                        class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                    <select name="duration"
                        class="mt-3 w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                        <option value="4">4 Year Program</option>
                        <option value="5">5 Year Program</option>
                        <option value="6">6 Year Program</option>
                        <option value="7">7 Year Program</option>
                    </select>
                </div>

                <div class="border-t border-gray-800 pt-4">
                    <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Assign School
                        Admin</label>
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
                    class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">
                    Create School + Admin
                </button>
            </form>
        </div>
    </div>

    <!-- Add Teacher Modal -->
    <div id="addTeacherModal"
        class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-800 rounded-2xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-white">Add New Teacher</h2>
                <button onclick="document.getElementById('addTeacherModal').classList.add('hidden')"
                    class="text-gray-400 hover:text-white">✕</button>
            </div>
            <form method="POST" action="/college/teachers" class="space-y-4">
                <?php if (!empty($collegeId)): ?>
                    <input type="hidden" name="college_id" value="<?= htmlspecialchars((string) $collegeId) ?>">
                <?php endif; ?>
                <?php if (!empty($_GET['college_id'])): ?>
                    <input type="hidden" name="context_college_id"
                        value="<?= htmlspecialchars((string) $_GET['college_id']) ?>">
                <?php endif; ?>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-1">
                        <label
                            class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Title</label>
                        <select name="title"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                            <option value="Mr.">Mr.</option>
                            <option value="Ms.">Ms.</option>
                            <option value="Mrs.">Mrs.</option>
                            <option value="Dr.">Dr.</option>
                            <option value="Prof.">Prof.</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Full
                            Name</label>
                        <input type="text" name="teacher_name" placeholder="John Doe" required
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Email
                        Address</label>
                    <input type="email" name="teacher_email" placeholder="john.doe@university.edu" required
                        class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Office
                            Num</label>
                        <input type="text" name="office_number" placeholder="B-101"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                    </div>
                    <div>
                        <label
                            class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Building</label>
                        <input type="text" name="office_building" placeholder="Science Block"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-violet-600 hover:bg-violet-500 text-white font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">
                    Create Teacher Record
                </button>
            </form>
        </div>
    </div>
</div>