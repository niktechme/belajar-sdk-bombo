<?php
/**
 * Komponen keadaan kosong (belum ada data).
 *
 * @var string $message
 * @var string $icon
 */
$message = $message ?? 'Belum ada data yang dapat ditampilkan.';
$icon    = $icon ?? 'fas fa-inbox';
?>
<div class="empty-state text-center py-5">
    <i class="<?= esc($icon) ?> empty-state-icon"></i>
    <p class="text-muted mb-0"><?= esc($message) ?></p>
</div>
