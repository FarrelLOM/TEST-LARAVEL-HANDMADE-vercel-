<?php
// API backend. Jalankan dengan: php -S localhost:8000 index.php
//   GET    /pegawai               -> daftar master pegawai
//   GET    /tim                   -> daftar tim beserta anggotanya
//   POST   /tim                   -> buat master tim        {tim_name}
//   POST   /tim/{id}/pegawai      -> isi tim dari pegawai   {peg_id: [1,2,3]}
//   DELETE /tim/{id}              -> hapus tim
//   DELETE /anggota/{id}          -> hapus satu anggota dari tim
require __DIR__ . '/db.php';

// Front-end beda alamat/port, jadi CORS dibuka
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
$jalur = preg_replace('#^(api/)?(index\.php/?)?#', '', $jalur); // agar jalan juga di Vercel
$p     = explode('/', $jalur);
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    // Daftar pegawai
    if ($p[0] == 'pegawai' && $method == 'GET') {
        balas(Pegawai::orderBy('peg_nama')->get());
    }

    // Daftar tim + anggota
    if ($p[0] == 'tim' && !isset($p[1]) && $method == 'GET') {
        balas(Tim::with('anggota.pegawai')->get());
    }

    // Buat master tim
    if ($p[0] == 'tim' && !isset($p[1]) && $method == 'POST') {
        $nama = trim($input['tim_name'] ?? '');
        if ($nama == '') balas(['message' => 'Nama tim wajib diisi.'], 422);
        $tim = Tim::create(['tim_name' => $nama]);
        balas(['message' => 'Tim "' . $nama . '" berhasil dibuat.', 'data' => $tim], 201);
    }

    // Isi tim dari master pegawai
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

    // Hapus tim
    if ($p[0] == 'tim' && isset($p[1]) && $method == 'DELETE') {
        $tim = Tim::find($p[1]);
        if (!$tim) balas(['message' => 'Tim tidak ditemukan.'], 404);
        TimPeg::where('tim_id', $tim->tim_id)->delete();
        $tim->delete();
        balas(['message' => 'Tim "' . $tim->tim_name . '" berhasil dihapus.']);
    }

    // Hapus satu anggota
    if ($p[0] == 'anggota' && isset($p[1]) && $method == 'DELETE') {
        if (!TimPeg::destroy($p[1])) balas(['message' => 'Anggota tidak ditemukan.'], 404);
        balas(['message' => 'Anggota berhasil dihapus dari tim.']);
    }

    balas(['message' => 'Alamat API tidak dikenal.'], 404);
} catch (Throwable $e) {
    balas(['message' => 'Terjadi kesalahan di server: ' . $e->getMessage()], 500);
}
