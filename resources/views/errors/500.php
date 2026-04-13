<?php
/**
 * ------------------------------------------------------------
 * 500 Error View (Styled)
 * ------------------------------------------------------------
 * Modern, centered error layout with debug support.
 * ------------------------------------------------------------
 */
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Error</title>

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
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white text-center">
                <div class="text-5xl mb-2">⚠️</div>
                <h1 class="text-3xl font-bold">
                    Opps,Something went wrong
                </h1>

                <p class="text-sm opacity-90 mt-2">
                    StackCTL encountered an unexpected error
                </p>
            </div>

            <!-- Body -->
            <div class="p-8 text-center">
                <div class="flex justify-center">
                    <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-12">
                </div>

                <p class="text-gray-600 dark:text-gray-300 mb-6">
                    Don’t worry — this is part of any development!
                    Even well-built systems have bad days.
                </p>

                <!-- Actions -->
                <div class="flex flex-wrap justify-center gap-3 mb-6">
                    <a href="/"
                       class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 transition shadow">
                        Return Home
                    </a>

                    <button onclick="location.reload()"
                            class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 px-5 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition">
                        Retry
                    </button>
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-200 dark:border-gray-700 my-6"></div>

                <!-- Debug (LOCAL ONLY) -->
                <?php if (config('app.env') === 'local'): ?>

                    <div class="text-left grid gap-4">

                        <div class="bg-gray-100 dark:bg-gray-900 p-4 rounded-lg">
                            <div class="text-sm font-semibold text-red-500 mb-1">Message</div>
                            <div class="text-sm"><?= e($exception->getMessage()) ?></div>
                        </div>

                        <div class="bg-gray-100 dark:bg-gray-900 p-4 rounded-lg">
                            <div class="text-sm font-semibold text-blue-500 mb-1">Location</div>
                            <div class="text-xs">
                                <?= e($exception->getFile()) ?> : <?= $exception->getLine() ?>
                            </div>
                        </div>

                        <div class="bg-gray-100 dark:bg-gray-900 p-4 rounded-lg overflow-auto">
                            <div class="text-sm font-semibold text-purple-500 mb-1">Stack Trace</div>
                            <pre class="text-xs whitespace-pre-wrap"><?= e($exception->getTraceAsString()) ?></pre>
                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- Footer -->
        <div class="text-center text-xs text-gray-500 dark:text-gray-400 mt-4">
            StackCTL • Error Handler
        </div>

    </div>

</div>
</body>
</html>