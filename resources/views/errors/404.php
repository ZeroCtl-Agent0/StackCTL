<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Page Not Found</title>

    <?php if (config('app.ui.tailwind_cdn')): ?>
        <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
</head>

<body class="h-full bg-gray-100 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
<div class="min-h-[80vh] flex items-center justify-center px-4">

    <div class="w-full max-w-4xl">

        <div class="bg-white dark:bg-gray-800 shadow-xl rounded-2xl overflow-hidden border border-gray-200 dark:border-gray-700">

            <div class="bg-gradient-to-r from-gray-600 to-gray-800 p-6 text-white text-center">
                <div class="text-5xl mb-2">🔍</div>
                <h1 class="text-3xl font-bold">
                    Page Not Found
                </h1>

                <p class="text-sm opacity-90 mt-2">
                    The page you’re looking for doesn’t exist
                </p>
            </div>

            <div class="p-8 text-center">

                <div class="flex justify-center mb-4">
                    <img src="<?= config('app.logo.main') ?>" class="h-12">
                </div>

                <p class="text-gray-600 dark:text-gray-300 mb-6">
                    Either the link is broken or the page has been moved.
                </p>

                <div class="flex justify-center gap-3">
                    <a href="/"
                       class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 transition shadow">
                        Return Home
                    </a>
                </div>

            </div>

        </div>

        <div class="text-center text-xs text-gray-500 dark:text-gray-400 mt-4">
            StackCTL • 404
        </div>

    </div>

</div>
</body>
</html>