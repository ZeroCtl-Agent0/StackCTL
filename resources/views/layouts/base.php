<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($title ?? 'StackCTL') ?></title>

    <!-- Theme Init (prevent flash) -->
    <script>
        (function () {
            const theme = localStorage.getItem('theme') || 'system';
            const html = document.documentElement;

            if (theme === 'dark') {
                html.classList.add('dark');
            } else if (theme === 'light') {
                html.classList.remove('dark');
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                html.classList.add('dark');
            }
        })();
    </script>

    <!-- Tailwind (dev CDN) -->
    <?php if (config('app.ui.tailwind_cdn')): ?>
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = { darkMode: 'class' };
        </script>
    <?php endif; ?>
    <!-- StackCTL Theme -->
    <link rel="stylesheet" href="/public/assets/css/theme.css">
</head>

<body class="bg-gray-100 text-gray-900 dark:bg-gray-900 dark:text-gray-100">

<?php
// Flash Messages
$flashes = get_flash_all();
?>

<?php if (!empty($flashes)): ?>
    <div class="fixed top-5 right-5 space-y-3 z-50">
        <?php foreach ($flashes as $flash): ?>

            <?php
            $classes = match ($flash['type']) {
                'success' => 'bg-green-500 text-white',
                'error'   => 'bg-red-500 text-white',
                'info'    => 'bg-blue-500 text-white',
                default   => 'bg-gray-800 text-white'
            };
            ?>

            <div data-flash class="px-4 py-3 rounded shadow <?= $classes ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- App Wrapper -->
<div class="min-h-screen flex flex-col">

    <!-- Injected Layout (public/app) -->
    <?= $content ?>

    <!-- Footer -->
    <?php require __DIR__ . '/partials/footer.php'; ?>

</div>

<!-- Theme Controller -->
<script>
    (function () {
        const html = document.documentElement;
        const button = document.getElementById('themeToggle');

        window.Theme = {
            get() {
                return localStorage.getItem('theme') || 'system';
            },
            set(theme) {
                localStorage.setItem('theme', theme);
                this.apply(theme);
                this.updateUI(theme);
                this.updateButtons(theme);
            },
            apply(theme) {
                html.classList.remove('dark');

                if (theme === 'dark') {
                    html.classList.add('dark');
                } else if (theme === 'system' &&
                    window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    html.classList.add('dark');
                }
            },
            cycle() {
                const current = this.get();
                const next =
                    current === 'light' ? 'dark' :
                        current === 'dark' ? 'system' :
                            'light';

                this.set(next);
            },
            updateUI(theme) {
                if (!button) return;

                button.innerText =
                    theme === 'dark' ? '🌙' :
                        theme === 'light' ? '☀️' :
                            '🖥️';
            },

            init() {
                const theme = this.get();
                this.apply(theme);
                this.updateUI(theme);
                this.updateButtons(theme);

                window.matchMedia('(prefers-color-scheme: dark)')
                    .addEventListener('change', () => {
                        if (this.get() === 'system') this.apply('system');
                    });

                button?.addEventListener('click', () => this.cycle());
            },
            updateButtons(theme) {
                document.querySelectorAll('[data-theme]').forEach(btn => {
                    btn.classList.remove('theme-btn-active');

                    if (btn.dataset.theme === theme) {
                        btn.classList.add('theme-btn-active');
                    }
                });
            },
        };

        Theme.init();
    })();
</script>

<!-- Flash auto-dismiss -->
<script>
    setTimeout(() => {
        document.querySelectorAll('[data-flash]').forEach(el => {
            el.style.transition = 'opacity 0.3s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 300);
        });
    }, 4000);
</script>

<!-- User dropdown -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('userMenuBtn');
        const menu = document.getElementById('userDropdown');

        if (!btn || !menu) return;

        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!btn.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    });
</script>
<script src="/public/assets/js/tinymce/tinymce.min.js"></script>
</body>
</html>