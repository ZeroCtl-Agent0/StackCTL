<?php
/**
 * ------------------------------------------------------------
 * 403 Error View (Styled)
 * ------------------------------------------------------------
 * Access denied page with optional debug info in local env
 * ------------------------------------------------------------
 */
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Access Denied</title>

    <?php if (config('app.ui.tailwind_cdn')): ?>
        <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
</head>

<body class="h-full bg-gray-100 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
<div class="min-h-[80vh] flex items-center justify-center px-4">

    <div class="w-full max-w-4xl">

        <!-- Card -->
        <div class="bg-white dark:bg-gray-800 shadow-xl rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-700">

            <!-- Header -->
            <div class="bg-gradient-to-r from-red-600 to-rose-600 p-6 text-white text-center">
                <div class="text-5xl mb-2">⛔</div>
                <h1 class="text-3xl font-bold">
                    Access Denied
                </h1>

                <p class="text-sm opacity-90 mt-2">
                    You do not have permission to access this resource
                </p>
            </div>

            <!-- Body -->
            <div class="p-8 text-center">

                <div class="flex justify-center mb-4">
                    <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-12">
                </div>

                <p class="text-gray-600 dark:text-gray-300 mb-6">
                    If you believe this is a mistake, please contact an administrator.
                </p>

                <!-- Actions -->
                <div class="flex flex-wrap justify-center gap-3 mb-6">
                    <a href="/"
                       class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 transition shadow">
                        Return Home
                    </a>

                    <button onclick="history.back()"
                            class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 px-5 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                        Go Back
                    </button>
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-200 dark:border-gray-700 my-6"></div>

                <!-- Debug Info (LOCAL ONLY) -->
                <?php if (config('app.env') === 'local' && isset($reason)): ?>

                    <div class="text-left bg-gray-100 dark:bg-gray-900 p-4 rounded-lg">
                        <div class="text-sm font-semibold text-red-500 mb-1">Debug</div>
                        <div class="text-sm"><?= e($reason) ?></div>
                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- Footer -->
        <div class="text-center text-xs text-gray-500 dark:text-gray-400 mt-4">
            StackCTL • 403
        </div>

    </div>

</div>
</body>
</html>