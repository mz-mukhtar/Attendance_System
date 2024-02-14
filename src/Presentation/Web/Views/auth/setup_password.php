<div class="min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-8">
            <!-- Icon -->
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 bg-amber-500/10 rounded-2xl flex items-center justify-center">
                    <svg class="w-8 h-8 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                        </path>
                    </svg>
                </div>
            </div>

            <h1 class="text-2xl font-bold text-white text-center mb-2">Set Up Your Password</h1>
            <p class="text-gray-400 text-sm text-center mb-8">
                Your account requires a password change before you can continue.
            </p>

            <?php if (!empty($error)): ?>
                <div class="mb-6 bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-xl text-sm">
                    <?php
                    $messages = [
                        'missing_fields' => 'Please fill in all fields.',
                        'too_short' => 'Password must be at least 8 characters.',
                        'mismatch' => 'Passwords do not match.',
                    ];
                    echo $messages[$error] ?? htmlspecialchars($error);
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/auth/setup-password" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">New
                        Password</label>
                    <input type="password" name="new_password" placeholder="Minimum 8 characters" required minlength="8"
                        class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Confirm
                        Password</label>
                    <input type="password" name="confirm_password" placeholder="Re-enter your password" required
                        minlength="8"
                        class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 transition-colors">
                </div>
                <button type="submit"
                    class="w-full bg-violet-600 hover:bg-violet-500 text-white font-semibold py-3 px-4 rounded-lg text-sm transition-colors mt-2">
                    Set Password & Continue
                </button>
            </form>
        </div>
    </div>
</div>