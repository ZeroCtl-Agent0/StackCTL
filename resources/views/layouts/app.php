<!-- Top Navigation -->
<?php require __DIR__ . '/partials/top_nav.php'; ?>

<!-- App Layout -->
<div class="flex flex-col md:flex-row">

    <!-- Sidebar -->
    <?php require __DIR__ . '/partials/side_nav.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="max-w-6xl mx-auto">
            <?= $content ?>
        </div>
    </main>

</div>