<?php
// Koneksi database + model Eloquent (dipakai oleh index.php dan seed.php)
require __DIR__ . '/vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;

// Baca file .env
$env = [];
$baris_env = is_file(__DIR__ . '/.env') ? file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
foreach ($baris_env as $baris) {
    if (str_starts_with($baris, '#') || !str_contains($baris, '=')) continue;
    [$kunci, $nilai] = explode('=', $baris, 2);
    $env[trim($kunci)] = trim($nilai);
}

// Di Vercel tidak ada file .env, nilainya diambil dari Environment Variables
foreach (['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'DB_SSL', 'DB_SSL_CA'] as $kunci) {
    if (getenv($kunci) !== false) $env[$kunci] = getenv($kunci);
}

// Pengaturan SSL untuk database cloud
$opsi = [];
if (($env['DB_SSL'] ?? '') === 'REQUIRED') {
    $opsi[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    if (!empty($env['DB_SSL_CA'])) {
        $opsi[PDO::MYSQL_ATTR_SSL_CA] = __DIR__ . '/' . $env['DB_SSL_CA'];
    }
}

$capsule = new Capsule;
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => $env['DB_HOST'],
    'port'      => $env['DB_PORT'],
    'database'  => $env['DB_NAME'],
    'username'  => $env['DB_USER'],
    'password'  => $env['DB_PASSWORD'],
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'options'   => $opsi,
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

// ---- Model ----
class Tim extends Model
{
    protected $table = 'mst_tim';
    protected $primaryKey = 'tim_id';
    public $timestamps = false;
    protected $fillable = ['tim_name'];

    public function anggota() { return $this->hasMany(TimPeg::class, 'tim_id', 'tim_id'); }
}

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $primaryKey = 'peg_id';
    public $timestamps = false;
    protected $fillable = ['peg_nama'];
}

class TimPeg extends Model
{
    protected $table = 'trx_tim_peg';
    protected $primaryKey = 'tim_peg_id';
    public $timestamps = false;
    protected $fillable = ['tim_id', 'peg_id'];

    public function pegawai() { return $this->belongsTo(Pegawai::class, 'peg_id', 'peg_id'); }
}
