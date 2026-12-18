<?php
declare(strict_types=1);

class TagihanKas
{
    private PDO $db;
    private float $batasMaksimalNominal = 10000000.0;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function tambah(string $judulTagihan, float $nominal, string $jatuhTempo): bool
    {
        $judulTagihan = trim($judulTagihan);
        if ($judulTagihan === '') {
            throw new InvalidArgumentException('Judul tagihan kas wajib diisi.');
        }
        if ($nominal <= 0 || $nominal > $this->batasMaksimalNominal) {
            throw new InvalidArgumentException('Nominal tagihan harus lebih dari Rp 0 dan tidak melebihi batas.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuhTempo)) {
            throw new InvalidArgumentException('Format tanggal jatuh tempo tidak valid.');
        }

        $stmt = $this->db->prepare("INSERT INTO tagihan_kas (judul_tagihan, nominal, jatuh_tempo) VALUES (:judul, :nominal, :tempo)");
        return $stmt->execute([
            ':judul'   => $judulTagihan,
            ':nominal' => $nominal,
            ':tempo'   => $jatuhTempo,
        ]);
    }

    public function semua(): array
    {
        $stmt = $this->db->query("SELECT id_tagihan, judul_tagihan, nominal, jatuh_tempo FROM tagihan_kas ORDER BY id_tagihan ASC");
        return $stmt->fetchAll();
    }

    public function cariById(int $idTagihan): ?array
    {
        $stmt = $this->db->prepare("SELECT id_tagihan, judul_tagihan, nominal, jatuh_tempo FROM tagihan_kas WHERE id_tagihan = :id");
        $stmt->execute([':id' => $idTagihan]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Analogi 'friend' di PHP:
     * Metode kolaborasi terkendali yang hanya menerima objek Pembayaran
     * untuk menghitung akumulasi pembayaran, sisa tagihan, dan status pelunasan otomatis.
     */
    public function evaluasiPembayaranDari(Pembayaran $pembayaran, int $idTagihan, float $totalTerbayar): array
    {
        $tagihan = $this->cariById($idTagihan);
        if (!$tagihan) {
            throw new InvalidArgumentException('Tagihan kas tidak ditemukan.');
        }

        $nominalTagihan = (float) $tagihan['nominal'];
        if ($totalTerbayar <= 0) {
            throw new InvalidArgumentException('Jumlah bayar harus lebih dari Rp 0.');
        }
        if ($totalTerbayar > $nominalTagihan || $totalTerbayar > $this->batasMaksimalNominal) {
            throw new InvalidArgumentException(
                'Total pembayaran (Rp ' . number_format($totalTerbayar, 0, ',', '.') .
                ') melebihi nominal tagihan (Rp ' . number_format($nominalTagihan, 0, ',', '.') . ').'
            );
        }

        $sisa = max(0.0, $nominalTagihan - $totalTerbayar);
        $statusOtomatis = ($sisa <= 0.001) ? 'lunas' : 'belum_lunas';

        return [
            'judul_tagihan'   => $tagihan['judul_tagihan'],
            'nominal_tagihan' => $nominalTagihan,
            'total_terbayar'  => $totalTerbayar,
            'sisa_tagihan'    => $sisa,
            'status_otomatis' => $statusOtomatis,
        ];
    }
}
