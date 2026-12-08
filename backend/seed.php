<?php
// DB Seeder. Jalankan dengan: php seed.php
require __DIR__ . '/db.php';

$daftarNama = [
    'dr. Edward Singgih', 'Ns. Siti Zubaedah', 'Ns. Agus Pancawijaya', 'dr. Dewi Sartika', 'dr. Taufik Hidayat', 'Ns. Nur Amiliyah',
    'dr. Andi Dahroni', 'Ns. Rina Beliam', 'dr. Joko Widodo', 'dr. Fitri Heryansari', 'Ns. Tatang Kurniawan', 'Ns. Yuni Mutia',
];

if (Pegawai::count() == 0) {
    foreach ($daftarNama as $nama) {
        Pegawai::create(['peg_nama' => $nama]);
    }
}

if (Tim::count() == 0) {
    $ids = Pegawai::orderBy('peg_id')->pluck('peg_id');

    $tim = Tim::create(['tim_name' => 'Tim Pelayanan IGD']);
    foreach ($ids->slice(0, 3) as $id) {
        TimPeg::create(['tim_id' => $tim->tim_id, 'peg_id' => $id]);
    }

    $tim = Tim::create(['tim_name' => 'Tim Mutu dan Keselamatan Pasien']);
    foreach ($ids->slice(3, 3) as $id) {
        TimPeg::create(['tim_id' => $tim->tim_id, 'peg_id' => $id]);
    }
}

echo "Seeder selesai: " . Pegawai::count() . " pegawai, " . Tim::count() . " tim.\n";
