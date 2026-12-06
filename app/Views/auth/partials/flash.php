<?php
require_once dirname(__DIR__, 2) . '/layouts/guard.php';
if (is_array($flash ?? null)) :
    $flashType = strtolower((string) ($flash['type'] ?? 'info'));
    $flashType = in_array($flashType, ['success', 'danger', 'warning', 'info'], true) ? $flashType : 'info';
    ?>
    <div class="au-flash au-flash--<?= \CampusHub\Core\View::escape($flashType) ?>" role="<?= $flashType === 'danger' ? 'alert' : 'status' ?>">
        <?= nl2br(\CampusHub\Core\View::escape((string) ($flash['message'] ?? ''))) ?>
    </div>
<?php endif; ?>
