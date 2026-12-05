        <?php require __DIR__ . '/footer.php'; ?>
    </main>
</div>

<?php
$pageJS = array_merge(['ui.js', 'sidebar.js'], is_array($extraJS ?? null) ? $extraJS : []);
require dirname(__DIR__) . '/scripts.php';
?>
</body>
</html>
