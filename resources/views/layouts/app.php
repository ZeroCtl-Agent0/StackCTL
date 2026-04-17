<!-- Top Navigation -->
<?php require __DIR__ . '/partials/top_nav.php'; ?>
<!-- App Layout -->
<div class="flex">
    <!-- Sidebar -->
    <?php require __DIR__ . '/partials/side_nav.php'; ?>
    <!-- Main Content -->
    <main class="flex-1 p-6 md:ml-72 mt-0">
        <div class="mx-auto">
            <?= $content ?>
        </div>
    </main>

</div>