<?php $errs = errors(); ?>

<div class="min-h-screen flex items-start justify-center pt-24 bg-gray-100 dark:bg-gray-900 px-4">

    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="flex flex-col items-center mb-8">
            <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-12">

            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                Simple. Fast. No nonsense.
            </p>
        </div>

        <!-- Card -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-md">

            <h2 class="text-2xl font-semibold mb-6 text-center text-gray-800 dark:text-gray-100">
                Login
            </h2>

            <form method="POST" action="/login" class="space-y-5">
                <?= csrf_field() ?>

                <!-- Email -->
                <div>
                    <label class="block text-sm mb-1 text-gray-600 dark:text-gray-300">
                        Email
                    </label>

                    <input type="email" name="email"
                           value="<?= e(old('email')) ?>"
                           class="w-full px-3 py-2 rounded border
                           bg-white dark:bg-gray-700
                           dark:border-gray-600 dark:text-white
                           focus:outline-none focus:ring-2 focus:ring-blue-500
                           <?= !empty($errs['email']) ? 'border-red-500' : 'border-gray-300' ?>">

                    <?= error($errs, 'email') ?>
                </div>

                <!-- Password -->
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="text-sm text-gray-600 dark:text-gray-300">
                            Password
                        </label>

                        <a href="/forgot"
                           class="text-xs text-blue-600 dark:text-blue-400 hover:underline">
                            Forgot password?
                        </a>
                    </div>

                    <input type="password" name="password"
                           class="w-full px-3 py-2 rounded border
                           bg-white dark:bg-gray-700
                           dark:border-gray-600 dark:text-white
                           focus:outline-none focus:ring-2 focus:ring-blue-500
                           <?= !empty($errs['password']) ? 'border-red-500' : 'border-gray-300' ?>">

                    <?= error($errs, 'password') ?>
                </div>

                <!-- Remember Me -->
                <?php if (config('auth.remember_me')): ?>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="remember" value="1" id="remember"
                               class="rounded border-gray-300">

                        <label for="remember" class="text-sm text-gray-600 dark:text-gray-300">
                            Remember me
                        </label>
                    </div>
                <?php endif; ?>

                <!-- Submit -->
                <button type="submit"
                        class="w-full bg-blue-600 text-white py-2 rounded-lg
                        hover:bg-blue-700 transition">
                    Login
                </button>
            </form>

            <!-- Register -->
            <?php if (config('auth.allow_registration')): ?>
                <p class="text-sm text-center mt-6 text-gray-600 dark:text-gray-300">
                    Don't have an account?
                    <a href="/register" class="text-blue-600 dark:text-blue-400 hover:underline">
                        Register
                    </a>
                </p>
            <?php endif; ?>

        </div>

    </div>

</div>