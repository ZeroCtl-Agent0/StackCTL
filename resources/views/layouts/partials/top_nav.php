<nav class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 sticky top-0 z-50">

    <div class="px-8 lg:px-10 px-6 py-4 flex justify-between items-center">

        <!-- Left: Logo + Nav -->
        <div class="flex items-center gap-6">

            <!-- Logo -->
            <a href="/" class="flex items-center">
                <img src="<?= config('app.logo.main') ?>" alt="StackCTL" class="h-8">
            </a>

            <!-- Navigation -->
            <div class="hidden md:flex gap-4 text-sm text-gray-600 dark:text-gray-300">

                <?php if (auth()): ?>
                    <a href="/dashboard" class="hover:text-blue-600">Dashboard</a>
                    <a href="/projects" class="hover:text-blue-600">Projects</a>
                    <a href="/settings" class="hover:text-blue-600">Settings</a>
                <?php else: ?>
                    <a href="/" class="hover:text-blue-600">Home</a>
                    <a href="/about" class="hover:text-blue-600">About</a>
                    <a href="https://stackctl.org/docs" target="_blank" class="hover:text-blue-600">Docs</a>
                <?php endif; ?>

            </div>

        </div>

        <!-- Right: Auth -->
        <div class="flex items-center gap-4 text-sm">

            <?php if (auth()): ?>

                <div class="relative">

                    <button id="userMenuBtn"
                            class="flex items-center gap-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 cursor-pointer">

                        <!-- Avatar -->
                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm font-semibold">
                            <?= initials(auth('name') ?? 'CTL') ?>
                        </div>

                        <!-- Name -->
                        <span>
                            <?= e(user('display_name') ?? 'User') ?>
                        </span>

                    </button>

                    <!-- Dropdown -->
                    <div id="userDropdown"
                         class="hidden absolute right-0 mt-2 w-44 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded shadow z-50">

                        <a href="/profile"
                           class="block px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-700">
                            My Profile
                        </a>

                        <div class="border-t border-gray-200 dark:border-gray-700"></div>

                        <a href="/logout"
                           class="block px-4 py-2 text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700">
                            Logout
                        </a>

                    </div>

                </div>

            <?php else: ?>

                <a href="/login" class="hover:text-blue-600">
                    Login
                </a>

                <?php if (config('auth.allow_registration')): ?>
                    <a href="/register"
                       class="bg-blue-600 text-white px-3 py-1.5 rounded hover:bg-blue-700">
                        Register
                    </a>
                <?php endif; ?>

            <?php endif; ?>

        </div>

    </div>

</nav>