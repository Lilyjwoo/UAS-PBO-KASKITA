<?php
declare(strict_types=1);

require_once __DIR__ . '/Pengguna.php';

class Bendahara extends Pengguna
{
    private string $jabatan;

    public function __construct(string $idPengguna, string $nama, string $jabatan = 'Bendahara Kelas')
    {
        parent::__construct($idPengguna, $nama);
        $this->jabatan = trim($jabatan) !== '' ? trim($jabatan) : 'Bendahara Kelas';
    }

    public function getJabatan(): string
    {
        return $this->jabatan;
    }

    public function ringkasanPeran(): string
    {
        return "Bendahara ({$this->jabatan}): {$this->identitasBaku()} — Mengelola data mahasiswa, tagihan kas, dan verifikasi pembayaran.";
    }
}
