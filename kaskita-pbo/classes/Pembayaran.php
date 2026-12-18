<?php
declare(strict_types=1);

class Pembayaran
{
    private PDO $db;
    private TagihanKas $tagihanKas;

    public function __construct(PDO $db, TagihanKas $tagihanKas)
    {
        $this->db = $db;
        $this->tagihanKas = $tagihanKas;
    }

    private function totalSudahDibayar(int $idMahasiswa, int $idTagihan, ?int $kecualiIdBayar = null): float
    {
        $sql = "SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE id_mahasiswa = :mhs AND id_tagihan = :tgh";
        $params = [
            ':mhs' => $idMahasiswa,
            ':tgh' => $idTagihan,
        ];

        if ($kecualiIdBayar !== null) {
            $sql .= " AND id_bayar != :kecuali";
            $params[':kecuali'] = $kecualiIdBayar;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }

    private function validasiDanHitungStatus(
        int $idMahasiswa,
        int $idTagihan,
        string $tanggalBayar,
        float $jumlahBayar,
        ?int $kecualiIdBayar = null
    ): array {
        if ($idMahasiswa <= 0) {
            throw new InvalidArgumentException('Mahasiswa wajib dipilih.');
        }
        if ($idTagihan <= 0) {
            throw new InvalidArgumentException('Tagihan kas wajib dipilih.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalBayar)) {
            throw new InvalidArgumentException('Format tanggal pembayaran tidak valid.');
        }
        if ($jumlahBayar <= 0) {
            throw new InvalidArgumentException('Jumlah bayar harus lebih dari Rp 0.');
        }

        $cekMhs = $this->db->prepare("SELECT COUNT(*) FROM mahasiswa WHERE id_mahasiswa = :id");
        $cekMhs->execute([':id' => $idMahasiswa]);
        if ((int) $cekMhs->fetchColumn() === 0) {
            throw new InvalidArgumentException('Referensi mahasiswa tidak ditemukan di database.');
        }

        $sudahBayarSebelumnya = $this->totalSudahDibayar($idMahasiswa, $idTagihan, $kecualiIdBayar);
        $akumulasiBayar = $sudahBayarSebelumnya + $jumlahBayar;

        // Kolaborasi objek (analogi friend) ke TagihanKas untuk menentukan status otomatis
        return $this->tagihanKas->evaluasiPembayaranDari($this, $idTagihan, $akumulasiBayar);
    }

    private function sinkronkanStatusTagihanMahasiswa(int $idMahasiswa, int $idTagihan): void
    {
        $total = $this->totalSudahDibayar($idMahasiswa, $idTagihan);
        if ($total <= 0) {
            return;
        }
        $evaluasi = $this->tagihanKas->evaluasiPembayaranDari($this, $idTagihan, $total);
        $stmt = $this->db->prepare(
            "UPDATE pembayaran SET status = :status WHERE id_mahasiswa = :mhs AND id_tagihan = :tgh"
        );
        $stmt->execute([
            ':status' => $evaluasi['status_otomatis'],
            ':mhs'    => $idMahasiswa,
            ':tgh'    => $idTagihan,
        ]);
    }

    public function tambah(int $idMahasiswa, int $idTagihan, string $tanggalBayar, float $jumlahBayar, string $keterangan = ''): array
    {
        $evaluasi = $this->validasiDanHitungStatus($idMahasiswa, $idTagihan, $tanggalBayar, $jumlahBayar);

        $sql = "INSERT INTO pembayaran (id_mahasiswa, id_tagihan, tanggal_bayar, jumlah_bayar, status, keterangan)
                VALUES (:id_mahasiswa, :id_tagihan, :tanggal_bayar, :jumlah_bayar, :status, :keterangan)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_mahasiswa'  => $idMahasiswa,
            ':id_tagihan'    => $idTagihan,
            ':tanggal_bayar' => $tanggalBayar,
            ':jumlah_bayar'  => $jumlahBayar,
            ':status'        => $evaluasi['status_otomatis'],
            ':keterangan'    => trim($keterangan),
        ]);

        // Perbarui status seluruh cicilan mahasiswa pada tagihan tersebut agar konsisten
        $this->sinkronkanStatusTagihanMahasiswa($idMahasiswa, $idTagihan);

        return $evaluasi;
    }

    public function semua(string $keyword = '', string $filterStatus = ''): array
    {
        $sql = "SELECT p.*, m.nim, m.nama AS nama_mahasiswa, m.kelas,
                       t.judul_tagihan, t.nominal AS nominal_tagihan, t.jatuh_tempo
                FROM pembayaran p
                INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
                INNER JOIN tagihan_kas t ON p.id_tagihan = t.id_tagihan
                WHERE 1=1";
        $params = [];

        if (trim($keyword) !== '') {
            $sql .= " AND (m.nama LIKE :kw1 OR m.nim LIKE :kw2 OR t.judul_tagihan LIKE :kw3)";
            $like = '%' . trim($keyword) . '%';
            $params[':kw1'] = $like;
            $params[':kw2'] = $like;
            $params[':kw3'] = $like;
        }

        if (in_array($filterStatus, ['lunas', 'belum_lunas'], true)) {
            $sql .= " AND p.status = :status";
            $params[':status'] = $filterStatus;
        }

        $sql .= " ORDER BY p.id_bayar DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cari(int $idBayar): ?array
    {
        $sql = "SELECT p.*, m.nim, m.nama AS nama_mahasiswa, m.kelas,
                       t.judul_tagihan, t.nominal AS nominal_tagihan, t.jatuh_tempo
                FROM pembayaran p
                INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
                INNER JOIN tagihan_kas t ON p.id_tagihan = t.id_tagihan
                WHERE p.id_bayar = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idBayar]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function ubah(int $idBayar, int $idMahasiswa, int $idTagihan, string $tanggalBayar, float $jumlahBayar, string $keterangan = ''): array
    {
        $dataLama = $this->cari($idBayar);
        if ($idBayar <= 0 || $dataLama === null) {
            throw new InvalidArgumentException('Data pembayaran yang akan diubah tidak ditemukan.');
        }

        $evaluasi = $this->validasiDanHitungStatus($idMahasiswa, $idTagihan, $tanggalBayar, $jumlahBayar, $idBayar);

        $sql = "UPDATE pembayaran
                SET id_mahasiswa = :id_mahasiswa,
                    id_tagihan = :id_tagihan,
                    tanggal_bayar = :tanggal_bayar,
                    jumlah_bayar = :jumlah_bayar,
                    status = :status,
                    keterangan = :keterangan
                WHERE id_bayar = :id_bayar";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_mahasiswa'  => $idMahasiswa,
            ':id_tagihan'    => $idTagihan,
            ':tanggal_bayar' => $tanggalBayar,
            ':jumlah_bayar'  => $jumlahBayar,
            ':status'        => $evaluasi['status_otomatis'],
            ':keterangan'    => trim($keterangan),
            ':id_bayar'      => $idBayar,
        ]);

        // Sinkronkan status untuk pasangan lama maupun baru
        $this->sinkronkanStatusTagihanMahasiswa((int) $dataLama['id_mahasiswa'], (int) $dataLama['id_tagihan']);
        $this->sinkronkanStatusTagihanMahasiswa($idMahasiswa, $idTagihan);

        return $evaluasi;
    }

    public function hapus(int $idBayar): bool
    {
        if ($idBayar <= 0) {
            throw new InvalidArgumentException('ID pembayaran tidak valid.');
        }
        $dataLama = $this->cari($idBayar);
        $stmt = $this->db->prepare("DELETE FROM pembayaran WHERE id_bayar = :id");
        $hasil = $stmt->execute([':id' => $idBayar]);

        if ($dataLama !== null) {
            $this->sinkronkanStatusTagihanMahasiswa((int) $dataLama['id_mahasiswa'], (int) $dataLama['id_tagihan']);
        }
        return $hasil;
    }

    public function ringkasanStatistik(): array
    {
        $sql = "SELECT
                    COALESCE(SUM(jumlah_bayar), 0) AS total_kas,
                    COUNT(*) AS total_transaksi,
                    SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) AS jumlah_lunas,
                    SUM(CASE WHEN status = 'belum_lunas' THEN 1 ELSE 0 END) AS jumlah_belum_lunas
                FROM pembayaran";
        $stmt = $this->db->query($sql);
        return $stmt->fetch() ?: [
            'total_kas' => 0,
            'total_transaksi' => 0,
            'jumlah_lunas' => 0,
            'jumlah_belum_lunas' => 0,
        ];
    }

    public function rincianEvaluasi(array $detailRow): array
    {
        $totalAkumulasi = $this->totalSudahDibayar(
            (int) $detailRow['id_mahasiswa'],
            (int) $detailRow['id_tagihan']
        );
        return $this->tagihanKas->evaluasiPembayaranDari(
            $this,
            (int) $detailRow['id_tagihan'],
            $totalAkumulasi
        );
    }

    /**
     * Overloading dinamis PHP menggunakan __call() dengan validasi nama & argumen.
     */
    public function __call(string $name, array $arguments)
    {
        if ($name !== 'hitungRingkasan') {
            throw new BadMethodCallException("Method '{$name}' tidak dikenali pada kelas Pembayaran.");
        }

        if (count($arguments) === 0) {
            return $this->ringkasanStatistik();
        }

        if (count($arguments) === 1 && is_string($arguments[0])) {
            $status = $arguments[0];
            if (!in_array($status, ['lunas', 'belum_lunas'], true)) {
                throw new InvalidArgumentException("Argumen status pada hitungRingkasan() harus 'lunas' atau 'belum_lunas'.");
            }
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM pembayaran WHERE status = :status");
            $stmt->execute([':status' => $status]);
            return (int) $stmt->fetchColumn();
        }

        throw new InvalidArgumentException('Jumlah atau tipe argumen untuk hitungRingkasan() tidak valid.');
    }
}
