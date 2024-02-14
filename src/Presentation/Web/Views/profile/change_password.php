<div class="min-h-screen bg-gray-950 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <h2 class="mt-6 text-center text-3xl font-extrabold text-white">
            Change Password
        </h2>
        <p class="mt-2 text-center text-sm text-gray-400">
            Secure your account with a new password
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-gray-900 py-8 px-4 shadow sm:rounded-lg sm:px-10 border border-gray-800">

            <?php if (!empty($error)): ?>
                <div class="mb-4 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-md text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div
                    class="mb-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-md text-sm">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form class="space-y-6" action="/profile/change-password" method="POST">
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-400">
                        Current Password
                    </label>
                    <div class="mt-1">
                        <input id="current_password" name="current_password" type="password"
                            autocomplete="current-password" required
                            class="appearance-none block w-full px-3 py-2 border border-gray-700 rounded-md shadow-sm placeholder-gray-500 text-white bg-gray-800 focus:outline-none focus:ring-violet-500 focus:border-violet-500 sm:text-sm">
                    </div>
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-400">
                        New Password
                    </label>
                    <div class="mt-1">
                        <input id="new_password" name="new_password" type="password" autocomplete="new-password"
                            required minlength="8"
                            class="appearance-none block w-full px-3 py-2 border border-gray-700 rounded-md shadow-sm placeholder-gray-500 text-white bg-gray-800 focus:outline-none focus:ring-violet-500 focus:border-violet-500 sm:text-sm">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Minimum 8 characters.</p>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-400">
                        Confirm New Password
                    </label>
                    <div class="mt-1">
                        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password"
                            required minlength="8"
                            class="appearance-none block w-full px-3 py-2 border border-gray-700 rounded-md shadow-sm placeholder-gray-500 text-white bg-gray-800 focus:outline-none focus:ring-violet-500 focus:border-violet-500 sm:text-sm">
                    </div>
                </div>

                <div>
                    <button type="submit"
                        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-violet-600 hover:bg-violet-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-900 focus:ring-violet-500 transition-colors">
                        Update Password
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center">
                <a href="<?= htmlspecialchars($dashboardUrl ?? '/login') ?>"
                    class="text-sm font-medium text-violet-400 hover:text-violet-300">
                    &larr; Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>