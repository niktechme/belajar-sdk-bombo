<?php
/**
 * Komponen flash message.
 *
 * Menampilkan pesan sukses/gagal/peringatan yang disimpan pada session
 * oleh controller.
 */
$flashMessages = [
    'success' => ['class' => 'success', 'icon' => 'fas fa-check-circle'],
    'error'   => ['class' => 'danger',  'icon' => 'fas fa-times-circle'],
    'danger'  => ['class' => 'danger',  'icon' => 'fas fa-times-circle'],
    'warning' => ['class' => 'warning', 'icon' => 'fas fa-exclamation-triangle'],
    'info'    => ['class' => 'info',    'icon' => 'fas fa-info-circle'],
];
?>
<?php foreach ($flashMessages as $key => $style) : ?>
    <?php
    $message = session()->getFlashdata($key);
    if (empty($message)) {
        continue;
    }
    ?>
    <div class="alert alert-<?= esc($style['class']) ?> alert-dismissible fade show" role="alert">
        <i class="<?= esc($style['icon']) ?> mr-1"></i>
        <span class="alert-text"><?= esc($message) ?></span>
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endforeach; ?>
