<?php $errs = errors(); ?>

<div class="min-h-screen flex items-start justify-center pt-24 bg-gray-100 dark:bg-gray-900 px-4">

    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="flex flex-col items-center mb-8">
            <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-12">

            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                Secure verification required
            </p>
        </div>

        <!-- Card -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-md">

            <h2 class="text-2xl font-semibold mb-6 text-center text-gray-800 dark:text-gray-100">
                Verify Login
            </h2>
            <?php
            $methodText = match ($method) {
                'email' => 'Enter the code sent to your email',
                'totp'  => 'Enter the code from your authenticator app',
                'sms'   => 'Enter the code sent to your phone',
                default => 'Enter your security code',
            };
            ?>

            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                <?= $methodText ?>
            </p>

            <form method="POST" action="/otp" class="space-y-5">
                <?= csrf_field() ?>

                <!-- Code -->
                <div>
                    <label class="block text-sm mb-1 text-gray-600 dark:text-gray-300">
                        Security Code
                    </label>

                    <input type="text" name="code"
                           value="<?= e(old('code')) ?>"
                           maxlength="10"
                           autofocus
                           class="w-full px-3 py-2 rounded border text-center tracking-widest text-lg
               bg-white dark:bg-gray-700
               dark:border-gray-600 dark:text-white
               focus:outline-none focus:ring-2 focus:ring-blue-500
               <?= !empty($errs['code']) ? 'border-red-500' : 'border-gray-300' ?>">

                    <?= error($errs, 'code') ?>
                </div>

                <!-- Trust Device -->
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="trust_device" value="1" id="trust_device"
                           class="mt-1 rounded border-gray-300 dark:border-gray-600">

                    <label for="trust_device" class="text-sm text-gray-600 dark:text-gray-300 leading-tight">
                        Trust this device for 30 days
                        <span class="block text-xs text-gray-400 dark:text-gray-500">
                You won’t be asked for a code again on this browser
            </span>
                    </label>
                </div>

                <!-- Submit -->
                <button type="submit"
                        class="w-full bg-blue-600 text-white py-2 rounded-lg
            hover:bg-blue-700 transition">
                    Verify Code
                </button>
            </form>

            <!-- Optional helper -->
            <p class="text-xs text-center mt-4 text-gray-500 dark:text-gray-400">
                Didn’t receive a code? You can request another one shortly.
            </p>

        </div>

    </div>

</div>