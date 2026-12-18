<?php
declare(strict_types=1);

abstract class Pengguna
{
    protected string $idPengguna;
    protected string $nama;
    public static array $logObjek = [];

    public function __construct(string $idPengguna, string $nama)
    {
        $this->setIdPengguna($idPengguna);
        $this->setNama($nama);
        self::$logObjek[] = "[Pengguna] Objek '{$this->nama}' diinisialisasi.";
    }

    public function setIdPengguna(string $idPengguna): void
    {
        $idPengguna = trim($idPengguna);
        if ($idPengguna === '') {
            throw new InvalidArgumentException('ID pengguna tidak boleh kosong.');
        }
        $this->idPengguna = $idPengguna;
    }

    public function setNama(string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pengguna tidak boleh kosong.');
        }
        $this->nama = $nama;
    }

    public function getIdPengguna(): string
    {
        return $this->idPengguna;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    final public function identitasBaku(): string
    {
        return "{$this->idPengguna} - {$this->nama}";
    }

    abstract public function ringkasanPeran(): string;

    public function __destruct()
    {
        self::$logObjek[] = "[Pengguna] Objek '{$this->nama}' selesai digunakan (__destruct).";
    }
}
