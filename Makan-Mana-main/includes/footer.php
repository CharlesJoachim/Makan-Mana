<?php
/*
 * includes/footer.php  (presentation tier - bottom of every page)
 * ---------------------------------------------------------------
 * Closes the page and shows the bottom navigation for logged-in users.
 * Optional before including:  $extraJs = ['assets/js/swipe.js'];
 */
$extraJs = $extraJs ?? [];
?>
    </main>

    <?php if (is_logged_in()): ?>
        <?php require __DIR__ . '/nav.php'; ?>
    <?php endif; ?>
</div>

<link rel="stylesheet" href="<?= e(url('assets/css/ui.css')) ?>">
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script src="<?= e(url('assets/js/ui.js')) ?>"></script>
<?php foreach ($extraJs as $js): ?>
    <script src="<?= e(url($js)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
