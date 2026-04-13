<?php $user = $user ?? auth(); ?>

<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-semibold">My Profile</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Manage your account details and preferences.
        </p>
    </div>

    <div class="row row-2">
        <!-- Profile Form -->
        <div class="card">
            <h2 class="text-lg font-semibold mb-4">
                Personal Information
            </h2>
            <form method="POST" action="/profile" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="block text-sm mb-1">First Name</label>
                    <input type="text" name="first_name"
                           value="<?= e(user('first_name')) ?>"
                           class="input"
                               <?= !empty($errs['first_name']) ? 'border-red-500' : 'border-gray-300' ?>">
                </div>

                <div>
                    <label class="block text-sm mb-1">Last Name</label>
                    <input type="text" name="last_name"
                           value="<?= e(user('last_name')) ?>"
                           class="input">
                </div>

                <div>
                    <label class="block text-sm mb-1">Email</label>
                    <input type="email" name="email"
                           value="<?= e(user('email')) ?>"
                           class="input">
                </div>

                <button class="bg-blue-600 text-white px-4 py-2 rounded">
                    Save Changes
                </button>

            </form>

        </div>

        <div class="card">

            <h2 class="text-lg font-semibold mb-4">
                Change Password
            </h2>

            <form method="POST" action="/profile/password" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="label">Current Password</label>
                    <input type="password" name="current_password" class="input">
                </div>

                <div>
                    <label class="label">New Password</label>
                    <input type="password" name="password" class="input">
                </div>

                <div>
                    <label class="label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="input">
                </div>

                <button class="btn btn-primary">
                    Update Password
                </button>
            </form>

        </div>
    </div>

    <!-- Theme Settings -->
    <div class="card max-w-xl">

        <h2 class="text-lg font-semibold mb-4">Theme Preference</h2>

        <div class="flex gap-3">

            <button data-theme="light"
                    onclick="Theme.set('light')"
                    class="theme-btn">
                ☀️ Light
            </button>

            <button data-theme="dark"
                    onclick="Theme.set('dark')"
                    class="theme-btn">
                🌙 Dark
            </button>

            <button data-theme="system"
                    onclick="Theme.set('system')"
                    class="theme-btn">
                🖥️ System
            </button>

        </div>

    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Theme) return;

            const current = Theme.get();

            document.querySelectorAll('[data-theme]').forEach(btn => {
                if (btn.dataset.theme === current) {
                    btn.classList.add('theme-btn-active');
                }
            });
        });
    </script>

</div>