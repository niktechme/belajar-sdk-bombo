<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Halaman Tidak Ditemukan | E-Belajar SDK Bombo</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f4f6fb;
            color: #2f3a4a;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .kartu {
            width: 100%;
            max-width: 520px;
            padding: 40px 32px;
            background: #fff;
            border: 1px solid #e3e8f0;
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(15, 40, 80, .08);
            text-align: center;
        }
        .kode {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 72px;
            height: 72px;
            margin-bottom: 16px;
            border-radius: 50%;
            background: #e8f1fc;
            color: #1e6fd9;
            font-size: 26px;
            font-weight: 700;
        }
        h1 { margin: 0 0 10px; font-size: 24px; }
        p { margin: 0 0 24px; line-height: 1.6; color: #5b6778; }
        .pesan {
            margin: 0 0 24px;
            padding: 12px 14px;
            background: #f8fafc;
            border: 1px solid #e3e8f0;
            border-radius: 8px;
            color: #475467;
            font-size: 14px;
            text-align: left;
            overflow-wrap: anywhere;
        }
        .tombol {
            display: inline-block;
            padding: 12px 22px;
            background: #1e6fd9;
            color: #fff;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
        }
        .tombol:hover { background: #185cb4; }
        .kaki { margin-top: 22px; font-size: 12px; color: #8a95a5; }
    </style>
</head>
<body>
    <main class="kartu">
        <div class="kode">404</div>
        <h1>Halaman Tidak Ditemukan</h1>
        <p>Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.</p>

        <?php if (ENVIRONMENT !== 'production') : ?>
            <div class="pesan"><?= nl2br(esc($message ?? '')) ?></div>
        <?php endif; ?>

        <a class="tombol" href="<?= base_url('/') ?>">Kembali ke Beranda</a>
        <p class="kaki">E-Belajar SDK Bombo</p>
    </main>
</body>
</html>
