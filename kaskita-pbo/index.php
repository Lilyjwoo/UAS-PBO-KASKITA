<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Bendahara.php';
require_once __DIR__ . '/classes/Mahasiswa.php';
require_once __DIR__ . '/classes/TagihanKas.php';
require_once __DIR__ . '/classes/Pembayaran.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string $angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesanSukses = '';
$pesanError = '';
$daftarMahasiswa = [];
$daftarTagihan = [];
$daftarPembayaran = [];
$statistik = [
    'total_kas' => 0,
    'total_transaksi' => 0,
    'jumlah_lunas' => 0,
    'jumlah_belum_lunas' => 0,
];
$dataEdit = null;
$dataDetail = null;
$evaluasiDetail = null;

$bendaharaAktif = new Bendahara('BND-01', 'Bendahara Kelompok 6', 'Bendahara Kelas 3A');

$database = null;
$pdo = null;
$mahasiswaModel = null;
$tagihanModel = null;
$pembayaranModel = null;

try {
    $database = new Database();
    $pdo = $database->getKoneksi();

    $mahasiswaModel = new Mahasiswa('000000', 'Master Mahasiswa', '3A', $pdo);
    $tagihanModel = new TagihanKas($pdo);
    $pembayaranModel = new Pembayaran($pdo, $tagihanModel);

    // Proses POST dengan validasi CSRF
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new RuntimeException('Token CSRF tidak valid. Permintaan ditolak.');
        }

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_mahasiswa') {
            $mahasiswaModel->tambah(
                (string) ($_POST['nim'] ?? ''),
                (string) ($_POST['nama'] ?? ''),
                (string) ($_POST['kelas'] ?? '')
            );
            $pesanSukses = 'Mahasiswa baru berhasil ditambahkan ke daftar.';
        } elseif ($aksi === 'tambah_tagihan') {
            $tagihanModel->tambah(
                (string) ($_POST['judul_tagihan'] ?? ''),
                (float) ($_POST['nominal'] ?? 0),
                (string) ($_POST['jatuh_tempo'] ?? '')
            );
            $pesanSukses = 'Jenis tagihan kas baru berhasil ditambahkan.';
        } elseif ($aksi === 'tambah') {
            $hasil = $pembayaranModel->tambah(
                (int) ($_POST['id_mahasiswa'] ?? 0),
                (int) ($_POST['id_tagihan'] ?? 0),
                (string) ($_POST['tanggal_bayar'] ?? ''),
                (float) ($_POST['jumlah_bayar'] ?? 0),
                (string) ($_POST['keterangan'] ?? '')
            );
            $labelStatus = ($hasil['status_otomatis'] === 'lunas')
                ? 'LUNAS'
                : 'BELUM LUNAS (Sisa ' . rupiah($hasil['sisa_tagihan']) . ')';
            $pesanSukses = 'Pembayaran berhasil dicatat. Status otomatis: ' . $labelStatus . '.';
        } elseif ($aksi === 'ubah') {
            $hasil = $pembayaranModel->ubah(
                (int) ($_POST['id_bayar'] ?? 0),
                (int) ($_POST['id_mahasiswa'] ?? 0),
                (int) ($_POST['id_tagihan'] ?? 0),
                (string) ($_POST['tanggal_bayar'] ?? ''),
                (float) ($_POST['jumlah_bayar'] ?? 0),
                (string) ($_POST['keterangan'] ?? '')
            );
            $labelStatus = ($hasil['status_otomatis'] === 'lunas')
                ? 'LUNAS'
                : 'BELUM LUNAS (Sisa ' . rupiah($hasil['sisa_tagihan']) . ')';
            $pesanSukses = 'Perubahan pembayaran disimpan. Status otomatis: ' . $labelStatus . '.';
        } elseif ($aksi === 'hapus') {
            $pembayaranModel->hapus((int) ($_POST['id_bayar'] ?? 0));
            $pesanSukses = 'Data pembayaran berhasil dihapus.';
        }
    }
} catch (InvalidArgumentException | RuntimeException $ex) {
    $pesanError = $ex->getMessage();
} catch (PDOException $ex) {
    $pesanError = 'Terjadi kendala saat memproses database. Pastikan layanan MySQL aktif dan data relasi valid.';
} catch (Throwable $th) {
    $pesanError = 'Terjadi kesalahan sistem yang tidak terduga.';
}

// Selalu muat data tampilan selama objek model sudah berhasil dibuat
try {
    if ($mahasiswaModel !== null && $tagihanModel !== null && $pembayaranModel !== null) {
        $keyword = trim((string) ($_GET['q'] ?? ''));
        $filterStatus = trim((string) ($_GET['status'] ?? ''));

        if (isset($_GET['edit'])) {
            $dataEdit = $pembayaranModel->cari((int) $_GET['edit']);
        }
        if (isset($_GET['detail'])) {
            $dataDetail = $pembayaranModel->cari((int) $_GET['detail']);
            if ($dataDetail !== null) {
                $evaluasiDetail = $pembayaranModel->rincianEvaluasi($dataDetail);
            }
        }

        $daftarMahasiswa = $mahasiswaModel->semua();
        $daftarTagihan = $tagihanModel->semua();
        $daftarPembayaran = $pembayaranModel->semua($keyword, $filterStatus);
        $statistik = $pembayaranModel->hitungRingkasan(); // Memanggil __call('hitungRingkasan')
    }
} catch (Throwable $th) {
    if ($pesanError === '') {
        $pesanError = 'Gagal memuat data tampilan dari database.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KasKita — Sistem Pengelolaan Pembayaran Kas Mahasiswa</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <header class="topbar">
        <div>
            <h1>KASKITA</h1>
            <p>Sistem Pengelolaan Pembayaran Kas Mahasiswa — Universitas Muhammadiyah Sukabumi</p>
        </div>
        <div class="topbar-actions">
            <span class="role-badge"><?= e($bendaharaAktif->identitasBaku()) ?></span>
            <a href="demo_konsep.php" class="btn-demo">Demo Konsep PBO</a>
        </div>
    </header>

    <main class="container">
        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success"><?= e($pesanSukses) ?></div>
        <?php endif; ?>

        <?php if ($pesanError !== ''): ?>
            <div class="alert alert-error"><?= e($pesanError) ?></div>
        <?php endif; ?>

        <!-- Ringkasan Statistik -->
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Kas Masuk</div>
                <div class="stat-value"><?= e(rupiah($statistik['total_kas'])) ?></div>
                <div class="stat-sub">Dari <?= (int) $statistik['total_transaksi'] ?> transaksi tercatat</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Transaksi Lunas</div>
                <div class="stat-value"><?= (int) $statistik['jumlah_lunas'] ?> Transaksi</div>
                <div class="stat-sub">Tagihan terpenuhi penuh</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Belum Lunas / Cicilan</div>
                <div class="stat-value"><?= (int) $statistik['jumlah_belum_lunas'] ?> Transaksi</div>
                <div class="stat-sub">Otomatis terdeteksi dari sisa tagihan</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Mahasiswa Terdaftar</div>
                <div class="stat-value"><?= count($daftarMahasiswa) ?> Mahasiswa</div>
                <div class="stat-sub">Data aktif di sistem</div>
            </div>
        </section>

        <!-- Grid Utama: Panel Kiri + Daftar & Pencarian -->
        <section class="main-grid">
            <div class="left-stack">
                <!-- Form Utama Tambah / Ubah Pembayaran -->
                <div class="card">
                    <h2 class="card-title">
                        <?= $dataEdit ? 'UBAH DATA PEMBAYARAN (#' . (int) $dataEdit['id_bayar'] . ')' : 'FORM TAMBAH PEMBAYARAN' ?>
                    </h2>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="aksi" value="<?= $dataEdit ? 'ubah' : 'tambah' ?>">
                        <?php if ($dataEdit): ?>
                            <input type="hidden" name="id_bayar" value="<?= (int) $dataEdit['id_bayar'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="id_mahasiswa">Mahasiswa (NIM - Nama)</label>
                            <select name="id_mahasiswa" id="id_mahasiswa" class="form-control" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                <?php foreach ($daftarMahasiswa as $mhs): ?>
                                    <?php $selected = ($dataEdit && (int) $dataEdit['id_mahasiswa'] === (int) $mhs['id_mahasiswa']) ? 'selected' : ''; ?>
                                    <option value="<?= (int) $mhs['id_mahasiswa'] ?>" <?= $selected ?>>
                                        <?= e($mhs['nim'] . ' - ' . $mhs['nama'] . ' (' . $mhs['kelas'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="id_tagihan">Tagihan Kas</label>
                            <select name="id_tagihan" id="id_tagihan" class="form-control" required>
                                <option value="">-- Pilih Tagihan Kas --</option>
                                <?php foreach ($daftarTagihan as $tgh): ?>
                                    <?php $selected = ($dataEdit && (int) $dataEdit['id_tagihan'] === (int) $tgh['id_tagihan']) ? 'selected' : ''; ?>
                                    <option value="<?= (int) $tgh['id_tagihan'] ?>" <?= $selected ?>>
                                        <?= e($tgh['judul_tagihan'] . ' (' . rupiah($tgh['nominal']) . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_bayar">Tanggal Bayar</label>
                                <input type="date" name="tanggal_bayar" id="tanggal_bayar" class="form-control"
                                    value="<?= e($dataEdit ? $dataEdit['tanggal_bayar'] : date('Y-m-d')) ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="jumlah_bayar">Jumlah Bayar (Rp)</label>
                                <input type="number" name="jumlah_bayar" id="jumlah_bayar" class="form-control" min="1"
                                    step="any" placeholder="Contoh: 50000"
                                    value="<?= e($dataEdit ? (string) (int) $dataEdit['jumlah_bayar'] : '') ?>"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="keterangan">Keterangan (Opsional)</label>
                            <input type="text" name="keterangan" id="keterangan" class="form-control"
                                placeholder="Misal: Tunai / Transfer BCA / Cicilan ke-1"
                                value="<?= e($dataEdit ? (string) ($dataEdit['keterangan'] ?? '') : '') ?>">
                        </div>

                        <div style="display: flex; gap: 8px; margin-top: 14px;">
                            <button type="submit" class="btn btn-primary">
                                <?= $dataEdit ? 'Simpan Perubahan' : 'Simpan Pembayaran' ?>
                            </button>
                            <?php if ($dataEdit): ?>
                                <a href="index.php" class="btn btn-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Panel Tambah Mahasiswa Baru -->
                <div class="card">
                    <details class="master-box">
                        <summary>+ Tambah Data Mahasiswa Baru</summary>
                        <form method="POST" action="index.php" style="margin-top: 12px;">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="aksi" value="tambah_mahasiswa">

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nim">NIM</label>
                                    <input type="text" name="nim" id="nim" class="form-control" placeholder="2530521099"
                                        required>
                                </div>
                                <div class="form-group">
                                    <label for="kelas">Kelas</label>
                                    <input type="text" name="kelas" id="kelas" class="form-control" value="3A" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="nama">Nama Lengkap Mahasiswa</label>
                                <input type="text" name="nama" id="nama" class="form-control"
                                    placeholder="Nama lengkap mahasiswa" required>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm">Simpan Mahasiswa</button>
                        </form>
                    </details>
                </div>

                <!-- Panel Tambah Tagihan Kas Baru -->
                <div class="card">
                    <details class="master-box">
                        <summary>+ Tambah Jenis Tagihan Kas Baru</summary>
                        <form method="POST" action="index.php" style="margin-top: 12px;">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="aksi" value="tambah_tagihan">

                            <div class="form-group">
                                <label for="judul_tagihan">Judul Tagihan</label>
                                <input type="text" name="judul_tagihan" id="judul_tagihan" class="form-control"
                                    placeholder="Misal: Kas Bulan Januari 2027" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nominal">Nominal (Rp)</label>
                                    <input type="number" name="nominal" id="nominal" class="form-control" min="1"
                                        step="any" placeholder="50000" required>
                                </div>
                                <div class="form-group">
                                    <label for="jatuh_tempo">Jatuh Tempo</label>
                                    <input type="date" name="jatuh_tempo" id="jatuh_tempo" class="form-control"
                                        value="<?= e(date('Y-m-d')) ?>" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm">Simpan Tagihan</button>
                        </form>
                    </details>
                </div>
            </div>

            <!-- Kolom Kanan: Pencarian & Daftar Pembayaran -->
            <div class="card">
                <h2 class="card-title">DAFTAR & PENCARIAN PEMBAYARAN</h2>

                <form method="GET" action="index.php" class="filter-bar">
                    <input type="text" name="q" class="form-control"
                        placeholder="Cari NIM, nama mahasiswa, atau tagihan..." value="<?= e($keyword ?? '') ?>">
                    <select name="status" class="form-control">
                        <option value="">Semua Status</option>
                        <option value="lunas" <?= (($filterStatus ?? '') === 'lunas') ? 'selected' : '' ?>>Lunas</option>
                        <option value="belum_lunas" <?= (($filterStatus ?? '') === 'belum_lunas') ? 'selected' : '' ?>>
                            Belum Lunas</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <?php if (($keyword ?? '') !== '' || ($filterStatus ?? '') !== ''): ?>
                        <a href="index.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Mahasiswa</th>
                                <th>Tagihan Kas</th>
                                <th>Tanggal</th>
                                <th>Jumlah Bayar</th>
                                <th>Status (Otomatis)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($daftarPembayaran) === 0): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #64748b; padding: 20px;">
                                        Belum ada data pembayaran yang sesuai.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftarPembayaran as $i => $row): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td>
                                            <strong><?= e($row['nama_mahasiswa']) ?></strong><br>
                                            <small style="color: #64748b;">NIM: <?= e($row['nim']) ?> &bull; Kelas
                                                <?= e($row['kelas']) ?></small>
                                        </td>
                                        <td>
                                            <?= e($row['judul_tagihan']) ?><br>
                                            <small style="color: #64748b;">Target:
                                                <?= e(rupiah($row['nominal_tagihan'])) ?></small>
                                        </td>
                                        <td><?= e($row['tanggal_bayar']) ?></td>
                                        <td><?= e(rupiah($row['jumlah_bayar'])) ?></td>
                                        <td>
                                            <?php if ($row['status'] === 'lunas'): ?>
                                                <span class="badge badge-lunas">LUNAS</span>
                                            <?php else: ?>
                                                <span class="badge badge-belum">BELUM LUNAS</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="aksi-group">
                                                <a href="index.php?detail=<?= (int) $row['id_bayar'] ?>"
                                                    class="btn btn-sm btn-info">Detail</a>
                                                <a href="index.php?edit=<?= (int) $row['id_bayar'] ?>"
                                                    class="btn btn-sm btn-warning">Edit</a>
                                                <form method="POST" action="index.php"
                                                    onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?');">
                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id_bayar" value="<?= (int) $row['id_bayar'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Panel Rincian Detail Transaksi -->
        <?php if ($dataDetail && $evaluasiDetail): ?>
            <section class="card detail-panel">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h2 class="card-title" style="border: none; margin: 0; padding: 0;">
                        RINCIAN DETAIL TRANSAKSI (<?= e($dataDetail['nama_mahasiswa']) ?>)
                    </h2>
                    <a href="index.php" class="btn btn-sm btn-secondary">Tutup Detail</a>
                </div>
                <div class="detail-grid">
                    <div>
                        <p><strong>NIM:</strong> <?= e($dataDetail['nim']) ?></p>
                        <p><strong>Nama Mahasiswa:</strong> <?= e($dataDetail['nama_mahasiswa']) ?></p>
                        <p><strong>Kelas:</strong> <?= e($dataDetail['kelas']) ?></p>
                    </div>
                    <div>
                        <p><strong>Tagihan Kas:</strong> <?= e($dataDetail['judul_tagihan']) ?></p>
                        <p><strong>Nominal Tagihan:</strong> <?= e(rupiah($evaluasiDetail['nominal_tagihan'])) ?></p>
                        <p><strong>Bayar Transaksi Ini:</strong> <?= e(rupiah($dataDetail['jumlah_bayar'])) ?></p>
                    </div>
                    <div>
                        <p><strong>Total Terbayar (Akumulasi):</strong> <?= e(rupiah($evaluasiDetail['total_terbayar'])) ?>
                        </p>
                        <p><strong>Sisa Tunggakan:</strong> <?= e(rupiah($evaluasiDetail['sisa_tagihan'])) ?></p>
                        <p><strong>Status & Catatan:</strong> <?= e(strtoupper($dataDetail['status'])) ?>
                            (<?= e($dataDetail['keterangan'] ?: '-') ?>)</p>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <footer class="footer">
            Teknik Informatika — Universitas Muhammadiyah Sukabumi 2026 | Kelompok 6 | PHP 8 Native &bull; PDO &bull;
            OOP
        </footer>
    </main>

</body>

</html>