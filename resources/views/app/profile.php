<?php use App\Support\Query;

$user = $user ?? auth(); ?>
<?php $errs = errors(); ?>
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
                           class="input <?= has_error($errs, 'first_name') ?>">
                    <?= error($errs, 'first_name') ?>
                </div>

                <div>
                    <label class="block text-sm mb-1">Last Name</label>
                    <input type="text" name="last_name"
                           value="<?= e(user('last_name')) ?>"
                           class="input <?= has_error($errs, 'last_name') ?>">
                    <?= error($errs, 'last_name') ?>
                </div>

                <div>
                    <label class="block text-sm mb-1">Email</label>
                    <input type="email" name="email"
                           value="<?= e(user('email')) ?>"
                           class="input <?= has_error($errs, 'email') ?>">
                    <?= error($errs, 'email') ?>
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
                    <input type="password" name="current_password" class="input <?= has_error($errs, 'current_password') ?>">
                    <?= error($errs, 'current_password') ?>
                </div>

                <div>
                    <label class="label">New Password</label>
                    <input type="password" name="password" class="input <?= has_error($errs, 'password') ?>">
                    <?= error($errs, 'password') ?>
                </div>

                <div>
                    <label class="label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="input <?= has_error($errs, 'password_confirmation') ?>">
                    <?= error($errs, 'password_confirmation') ?>
                </div>

                <button class="btn btn-primary">
                    Update Password
                </button>
            </form>

        </div>
    </div>
    <?php if (config('auth.mfa_enabled')): ?>

        <div class="card max-w-xl">

            <h2 class="text-lg font-semibold mb-4">
                Multi-Factor Authentication
            </h2>

            <?php
            $mfa = Query::table('mfa_methods')
                    ->where('user_id', user('id'))
                    ->first();
            ?>

            <?php if (!$mfa): ?>

                <!-- Enable MFA -->
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                    Add an extra layer of security to your account.
                </p>

                <form method="POST" action="/profile/mfa/enable" class="space-y-3">
                    <?= csrf_field() ?>

                    <button class="btn btn-primary w-full">
                        Enable Email Verification
                    </button>
                </form>

            <?php else: ?>

                <!-- MFA Enabled -->
                <div class="text-sm text-green-600 mb-3">
                    ✔ MFA is enabled (<?= e(strtoupper($mfa->type)) ?>)
                </div>

                <?php if (!$mfa->verified_at): ?>

                    <!-- Needs verification -->
                    <p class="text-sm text-yellow-600 mb-4">
                        Verification required. Please confirm your method.
                    </p>

                    <form method="POST" action="/profile/mfa/verify">
                        <?= csrf_field() ?>

                        <input type="text" name="code"
                               placeholder="Enter verification code"
                               class="input text-center tracking-widest">

                        <button class="btn btn-primary w-full mt-3">
                            Verify
                        </button>
                    </form>

                <?php else: ?>

                    <!-- Fully Enabled -->
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                        Your account is protected with multi-factor authentication.
                    </p>

                    <form method="POST" action="/profile/mfa/disable">
                        <?= csrf_field() ?>

                        <button class="btn bg-red-600 text-white w-full hover:bg-red-700">
                            Disable MFA
                        </button>
                    </form>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    <?php endif; ?>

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