<?php
require __DIR__ . '/db.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Content-Type: application/json');

function balas($data, $kode = 200)
{
    http_response_code($kode);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method == 'OPTIONS') exit;

$jalur = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$jalur = preg_replace('#^(api/)?(index\.php/?)?#', '', $jalur);
$p     = explode('/', $jalur);
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    if ($p[0] == 'pegawai' && $method == 'GET') {
        balas(Pegawai::orderBy('peg_nama')->get());
    }

    if ($p[0] == 'tim' && !isset($p[1]) && $method == 'GET') {
        balas(Tim::with('anggota.pegawai')->get());
    }

    if ($p[0] == 'tim' && !isset($p[1]) && $method == 'POST') {
        $nama = trim($input['tim_name'] ?? '');
        if ($nama == '') balas(['message' => 'Nama tim wajib diisi.'], 422);
        $tim = Tim::create(['tim_name' => $nama]);
        balas(['message' => 'Tim "' . $nama . '" berhasil dibuat.', 'data' => $tim], 201);
    }

    if ($p[0] == 'tim' && ($p[2] ?? '') == 'pegawai' && $method == 'POST') {
        $tim = Tim::find($p[1]);
        if (!$tim) balas(['message' => 'Tim tidak ditemukan.'], 404);

        $ids = $input['peg_id'] ?? [];
        if (!$ids) balas(['message' => 'Pilih minimal satu pegawai.'], 422);

        $sudahAda = TimPeg::where('tim_id', $tim->tim_id)->pluck('peg_id')->all();
        $baru = 0;
        foreach ($ids as $id) {
            if (in_array($id, $sudahAda) || !Pegawai::find($id)) continue;
            TimPeg::create(['tim_id' => $tim->tim_id, 'peg_id' => $id]);
            $baru++;
        }
        if ($baru == 0) balas(['message' => 'Pegawai yang dipilih sudah ada di tim ini.'], 422);
        balas(['message' => $baru . ' pegawai berhasil ditambahkan ke ' . $tim->tim_name . '.']);
    }

    if ($p[0] == 'tim' && isset($p[1]) && $method == 'DELETE') {
        $tim = Tim::find($p[1]);
        if (!$tim) balas(['message' => 'Tim tidak ditemukan.'], 404);
        TimPeg::where('tim_id', $tim->tim_id)->delete();
        $tim->delete();
        balas(['message' => 'Tim "' . $tim->tim_name . '" berhasil dihapus.']);
    }

    if ($p[0] == 'anggota' && isset($p[1]) && $method == 'DELETE') {
        if (!TimPeg::destroy($p[1])) balas(['message' => 'Anggota tidak ditemukan.'], 404);
        balas(['message' => 'Anggota berhasil dihapus dari tim.']);
    }

    balas(['message' => 'Alamat API tidak dikenal.'], 404);
} catch (Throwable $e) {
    balas(['message' => 'Terjadi kesalahan di server: ' . $e->getMessage()], 500);
}