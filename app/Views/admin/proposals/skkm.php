<?php

use CampusHub\Core\View;

$pageTitle = 'Aturan SKKM | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
$activeAdminSection = 'skkm';
require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-start.php';
$categories = is_array($categories ?? null) ? $categories : [];
$rules = is_array($rules ?? null) ? $rules : [];
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Aturan Poin SKKM</h1>
            <p>Poin per kategori dan tingkat event, untuk peserta dan panitia. Proposal baru memakai angka ini sebagai saran, dan admin masih bisa mengubahnya saat menyetujui.</p>
        </div>
    </header>
    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) $flash['type'])) ?>" role="status"><?= nl2br(View::escape((string) $flash['message'])) ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/skkm" class="ch-panel ch-panel--table">
        <?= View::csrfField() ?>
        <div class="ch-table-wrap">
            <table class="ch-table ch-skkm-matrix">
                <thead>
                <tr><th scope="col">Kategori</th><?php foreach (EVENT_LEVELS as $level) : ?><th scope="col"><?= View::escape($level) ?><small>peserta / panitia</small></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $c) : ?>
                    <tr>
                        <th scope="row"><?= View::escape($c['nama_kategori']) ?></th>
                        <?php foreach (EVENT_LEVELS as $level) :
                            $rule = $rules[$c['id_kategori'] . '|' . $level] ?? null;
                            $name = 'poin[' . (int) $c['id_kategori'] . '][' . $level . ']';
                            ?>
                            <td>
                                <span class="ch-pair">
                                    <input aria-label="<?= View::escape($c['nama_kategori'] . ' ' . $level . ' peserta') ?>" type="text" inputmode="decimal" name="<?= View::escape($name) ?>[peserta]" value="<?= View::escape($rule ? ch_points((float) $rule['poin_peserta']) : '') ?>" placeholder="0">
                                    <input aria-label="<?= View::escape($c['nama_kategori'] . ' ' . $level . ' panitia') ?>" type="text" inputmode="decimal" name="<?= View::escape($name) ?>[panitia]" value="<?= View::escape($rule ? ch_points((float) $rule['poin_panitia']) : '') ?>" placeholder="0">
                                </span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ch-form-actions"><button class="ch-btn ch-btn--teal" type="submit">Simpan aturan</button></div>
    </form>
</section>
<?php require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-end.php'; ?>
