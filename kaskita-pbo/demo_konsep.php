<?php
declare(strict_types=1);

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Bendahara.php';
require_once __DIR__ . '/classes/Mahasiswa.php';
require_once __DIR__ . '/classes/TagihanKas.php';
require_once __DIR__ . '/classes/Pembayaran.php';

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Demo Konsep PBO — KasKita</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div>
        <h1>DEMO KONSEP PBO — KASKITA</h1>
        <p>Pembuktian Abstraksi, Inheritance, Overriding, Polimorfisme, Final, __call(), Analogi Friend, &amp; Destructor</p>
    </div>
    <div class="topbar-actions">
        <a href="index.php" class="btn-demo">&larr; Kembali ke Aplikasi Utama</a>
    </div>
</header>

<main class="container">
    <div class="card" style="margin-bottom: 18px;">
        <h2 class="card-title">1. Abstraksi, Inheritance, Overriding, Polimorfisme &amp; Final</h2>
        <?php
        $daftarPengguna = [
            new Bendahara('BND-01', 'Raihannisa Fadhilah', 'Bendahara Kelas 3A'),
            new Mahasiswa('2530521008', 'Ahmad Gabriel Omar S.A.', '3A'),
            new Mahasiswa('2530521012', 'Wirayudhabuana Putra M.', '3A'),
        ];

        foreach ($daftarPengguna as $user) {
            echo '<p style="margin-bottom: 8px;">&bull; <strong>' . e($user->identitasBaku()) . '</strong> (method <code>final</code>)<br>';
            echo '  Hasil Polimorfisme <code>ringkasanPeran()</code>: ' . e($user->ringkasanPeran()) . '</p>';
        }
        ?>
    </div>

    <div class="card" style="margin-bottom: 18px;">
        <h2 class="card-title">2. Overloading Dinamis (__call) &amp; Analogi Friend (Kolaborasi Objek)</h2>
        <?php
        try {
            $db = new Database();
            $pdo = $db->getKoneksi();
            $tagihan = new TagihanKas($pdo);
            $pembayaran = new Pembayaran($pdo, $tagihan);

            $ringkasanSemua = $pembayaran->hitungRingkasan();
            $jumlahLunas = $pembayaran->hitungRingkasan('lunas');

            echo '<p>&bull; <strong>__call() 0 argumen (<code>hitungRingkasan()</code>):</strong> Total Kas = Rp '
                . number_format((float) $ringkasanSemua['total_kas'], 0, ',', '.') . '</p>';
            echo '<p>&bull; <strong>__call() 1 argumen (<code>hitungRingkasan(\'lunas\')</code>):</strong> '
                . $jumlahLunas . ' transaksi lunas</p>';

            try {
                $pembayaran->hitungRingkasan('argumen_salah');
            } catch (InvalidArgumentException $ex) {
                echo '<p>&bull; <strong>Validasi __call() argumen tidak valid:</strong> ' . e($ex->getMessage()) . '</p>';
            }

            // Analogi friend: evaluasi pembayaran parsial Rp 5.000 pada tagihan Kas Oktober (Rp 50.000)
            $hasilKolaborasi = $tagihan->evaluasiPembayaranDari($pembayaran, 1, 5000);
            echo '<p>&bull; <strong>Analogi Friend (<code>TagihanKas::evaluasiPembayaranDari</code>):</strong> Tagihan "'
                . e($hasilKolaborasi['judul_tagihan']) . '" dibayar Rp 5.000 &rarr; Sisa Rp '
                . number_format((float) $hasilKolaborasi['sisa_tagihan'], 0, ',', '.')
                . ' (Status otomatis: <strong>' . e(strtoupper($hasilKolaborasi['status_otomatis'])) . '</strong>)</p>';

            unset($pembayaran, $tagihan, $pdo, $db);
        } catch (Throwable $th) {
            echo '<p class="alert alert-error">' . e($th->getMessage()) . '</p>';
        }
        ?>
    </div>

    <div class="card">
        <h2 class="card-title">3. Siklus Constructor &amp; Destructor (__construct / __destruct)</h2>
        <?php
        unset($daftarPengguna);
        foreach (array_merge(Database::$logSiklus, Pengguna::$logObjek) as $log) {
            echo '<p style="font-family: monospace; font-size: 0.88rem;">' . e($log) . '</p>';
        }
        ?>
    </div>
</main>
</body>
</html>
