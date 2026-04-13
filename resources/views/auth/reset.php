<?php $errs = errors(); ?>

<div class="min-h-screen flex items-start justify-center pt-24 bg-gray-100 dark:bg-gray-900 px-4">

    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="flex flex-col items-center mb-8">
            <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-12">

            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                Set your new password
            </p>
        </div>

        <!-- Card -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-md">

            <h2 class="text-2xl font-semibold mb-6 text-center text-gray-800 dark:text-gray-100">
                Reset Password
            </h2>

            <form method="POST" action="/reset" class="space-y-5">
                <?= csrf_field() ?>

                <input type="hidden" name="token" value="<?= e($token) ?>">

                <!-- New Password -->
                <div>
                    <label class="block text-sm mb-1 text-gray-600 dark:text-gray-300">
                        New Password
                    </label>

                    <input type="password" name="password"
                           class="w-full px-3 py-2 rounded border
                           bg-white dark:bg-gray-700
                           dark:border-gray-600 dark:text-white
                           focus:outline-none focus:ring-2 focus:ring-blue-500
                           <?= !empty($errs['password']) ? 'border-red-500' : 'border-gray-300' ?>">

                    <?= error($errs, 'password') ?>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="block text-sm mb-1 text-gray-600 dark:text-gray-300">
                        Confirm Password
                    </label>

                    <input type="password" name="password_confirmation"
                           class="w-full px-3 py-2 rounded border
                           bg-white dark:bg-gray-700
                           dark:border-gray-600 dark:text-white
                           focus:outline-none focus:ring-2 focus:ring-blue-500
                           <?= !empty($errs['password_confirmation']) ? 'border-red-500' : 'border-gray-300' ?>">

                    <?= error($errs, 'password_confirmation') ?>
                </div>

                <!-- Submit -->
                <button type="submit"
                        class="w-full bg-blue-600 text-white py-2 rounded-lg
                        hover:bg-blue-700 transition">
                    Reset Password
                </button>
            </form>

            <!-- Back to Login -->
            <p class="text-sm text-center mt-6 text-gray-600 dark:text-gray-300">
                Remembered your password?
                <a href="/login" class="text-blue-600 dark:text-blue-400 hover:underline">
                    Back to login
                </a>
            </p>

        </div>

    </div>

</div>