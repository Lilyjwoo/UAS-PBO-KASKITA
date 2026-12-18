<?php
declare(strict_types=1);

final class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private ?PDO $koneksi = null;
    public static array $logSiklus = [];

    public function __construct(
        string $host = '127.0.0.1',
        string $dbName = 'db_kaskita_pbo',
        string $username = 'root',
        string $password = ''
    ) {
        $this->host = $host;
        $this->dbName = $dbName;
        $this->username = $username;
        $this->password = $password;

        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->koneksi = new PDO($dsn, $this->username, $this->password, $options);
        self::$logSiklus[] = '[Database] Koneksi PDO berhasil dibuat.';
    }

    public function getKoneksi(): PDO
    {
        if ($this->koneksi === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        return $this->koneksi;
    }

    public function __destruct()
    {
        $this->koneksi = null;
        self::$logSiklus[] = '[Database] Objek Database ditutup (__destruct).';
    }
}
