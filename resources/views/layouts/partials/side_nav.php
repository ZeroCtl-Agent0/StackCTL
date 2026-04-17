<div class="w-full md:w-72 h-[calc(100vh-64px)] border-r border-gray-200 dark:border-gray-700 px-4 py-6 fixed top-16 left-0 bg-white dark:bg-gray-800 flex flex-col overflow-hidden z-40">

    <!-- Main Nav -->
    <nav class="space-y-1 text-sm flex-1">

        <a href="/dashboard"
           class="block px-3 py-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 font-medium <?= is_active('/dashboard') ?>">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>

    </nav>

    <!-- Bottom User Options -->
    <div class="pt-4 mt-4 border-t border-gray-200 dark:border-gray-700 space-y-1 text-sm">

        <a href="/profile"
           class="block px-3 py-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
            <i class="fa-solid fa-user-gear"></i> Settings
        </a>

        <form method="POST" action="/logout">
            <?= csrf_field() ?>
            <button type="submit"
                    class="w-full text-left px-3 py-2 rounded-lg text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700">
                Logout
            </button>
        </form>

    </div>

</div>