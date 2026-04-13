<div class="space-y-6">

    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-gray-100">
            Dashboard
        </h1>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Welcome back, <?= e(auth('name') ?? 'User') ?>.
        </p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Account -->
        <div class="bg-white dark:bg-gray-800 p-5 rounded-xl shadow">
            <h3 class="text-sm text-gray-500 dark:text-gray-400 mb-2">
                Account
            </h3>

            <p class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                <?= e(auth('email') ?? '') ?>
            </p>
        </div>

        <!-- Status -->
        <div class="bg-white dark:bg-gray-800 p-5 rounded-xl shadow">
            <h3 class="text-sm text-gray-500 dark:text-gray-400 mb-2">
                Status
            </h3>

            <p class="text-lg font-semibold text-green-600">
                Active
            </p>
        </div>

        <!-- Last Login -->
        <div class="bg-white dark:bg-gray-800 p-5 rounded-xl shadow">
            <h3 class="text-sm text-gray-500 dark:text-gray-400 mb-2">
                Last Login
            </h3>

            <p class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                <?= e(auth('last_login') ?? 'N/A') ?>
            </p>
        </div>

    </div>

    <!-- Secondary Section (future growth area) -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow">

        <h2 class="text-lg font-semibold mb-4 text-gray-800 dark:text-gray-100">
            Overview
        </h2>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            This area is reserved for future modules, activity logs, or system insights.
        </p>

    </div>

</div>