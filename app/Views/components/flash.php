<?php
/**
 * Komponen flash message.
 *
 * Menampilkan pesan sukses/gagal/peringatan yang disimpan pada session
 * oleh controller. Pesan galat diberi id `pesan-error` dan atribut
 * `data-fokus` berisi id kolom yang harus menerima fokus, sehingga
 * halaman masuk dapat mengarahkan pengguna ke kolom yang bermasalah.
 */
$flashMessages = [
    'success' => ['class' => 'success', 'ikon' => 'centang'],
    'error'   => ['class' => 'danger',  'ikon' => 'silang'],
    'danger'  => ['class' => 'danger',  'ikon' => 'silang'],
    'warning' => ['class' => 'warning', 'ikon' => 'peringatan'],
    'info'    => ['class' => 'info',    'ikon' => 'informasi'],
];

$fokusGalat = (string) (session()->getFlashdata('error_field') ?? '');
?>
<?php foreach ($flashMessages as $key => $style) : ?>
    <?php
    $message = session()->getFlashdata($key);

    if (empty($message)) {
        continue;
    }

    $adalahGalat = in_array($key, ['error', 'danger'], true);
    $atribut     = $adalahGalat
        ? ' id="pesan-error" data-fokus="' . esc($fokusGalat, 'attr') . '" aria-live="assertive"'
        : ' aria-live="polite"';
    ?>
    <div class="alert alert-<?= esc($style['class']) ?> alert-dismissible fade show" role="alert"<?= $atribut ?>>
        <?php if ($style['ikon'] === 'centang') : ?>
            <svg class="alert-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="m7.5 12.4 3 3 6-6.2" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        <?php elseif ($style['ikon'] === 'silang') : ?>
            <svg class="alert-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="m8.5 8.5 7 7m0-7-7 7" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
            </svg>
        <?php elseif ($style['ikon'] === 'peringatan') : ?>
            <svg class="alert-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M12 3.8 21 20H3L12 3.8Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M12 9v5m0 3h.01" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
            </svg>
        <?php else : ?>
            <svg class="alert-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M12 11v6m0-9h.01" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
            </svg>
        <?php endif; ?>
        <span class="alert-text"><?= esc($message) ?></span>
        <button type="button" class="close" data-tutup-alert data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endforeach; ?>
