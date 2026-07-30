<?php
/**
 * Script untuk memasukkan 5 data perkebunan fiktif di masing-masing daerah baru:
 * Bolaang Mongondow, Bolaang Mongondow Selatan, dan Bolaang Mongondow Timur.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses import data perkebunan fiktif wilayah Bolmong Raya...\n";

$perkebunans = [
    // === BOLAANG MONGONDOW (5 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Sawit Lolak Raya',
        'komoditas' => 'Kelapa Sawit',
        'luas' => 180.00,
        'daerah' => 'Bolaang Mongondow',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2007,
        'varietas' => 'Tenera',
        'pemilik' => 'PT Lolak Sawit Abadi',
        'kontak' => '081299887711',
        'email' => 'info@lolaksawit.com',
        'deskripsi' => 'Perkebunan kelapa sawit skala besar di pusat pemerintahan Lolak.',
        'lat' => 0.88720000,
        'lng' => 124.01230000,
        'elevasi' => 45.0
    ],
    [
        'nama' => 'Perkebunan Kakao Poigar Mandiri',
        'komoditas' => 'Kakao',
        'luas' => 32.50,
        'daerah' => 'Bolaang Mongondow',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2011,
        'varietas' => 'Criollo',
        'pemilik' => 'Kelompok Tani Poigar Bersatu',
        'kontak' => '082166554433',
        'email' => 'poigar@example.com',
        'deskripsi' => 'Perkebunan kakao rakyat produktif di daerah perbatasan Poigar.',
        'lat' => 0.85200000,
        'lng' => 124.28900000,
        'elevasi' => 25.0
    ],
    [
        'nama' => 'Perkebunan Kopi Passi Highland',
        'komoditas' => 'Kopi',
        'luas' => 14.80,
        'daerah' => 'Bolaang Mongondow',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2016,
        'varietas' => 'Robusta Sulut',
        'pemilik' => 'Bpk. Yusuf Passi',
        'kontak' => '085288776655',
        'email' => 'yusuf.passi@example.com',
        'deskripsi' => 'Perkebunan kopi robusta lereng bukit di Kecamatan Passi.',
        'lat' => 0.78120000,
        'lng' => 124.35120000,
        'elevasi' => 540.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Sangtombolang',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 42.00,
        'daerah' => 'Bolaang Mongondow',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2005,
        'varietas' => 'Lokal Bolmong',
        'pemilik' => 'Kelompok Tani Sangtombolang Jaya',
        'kontak' => '081399008877',
        'email' => 'keltan.sang@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat pesisir Sangtombolang dalam masa peremajaan.',
        'lat' => 0.91400000,
        'lng' => 123.95100000,
        'elevasi' => 15.0
    ],
    [
        'nama' => 'Perkebunan Pala Dumoga Makmur',
        'komoditas' => 'Pala',
        'luas' => 28.50,
        'daerah' => 'Bolaang Mongondow',
        'status' => 'idle',
        'kepemilikan' => 'swasta',
        'tahun' => 2010,
        'varietas' => 'Pala Banda',
        'pemilik' => 'CV Dumoga Agro Persada',
        'kontak' => '081277665544',
        'email' => 'contact@dumogaagro.co.id',
        'deskripsi' => 'Lahan perkebunan pala subur di lembah Dumoga yang saat ini diistirahatkan.',
        'lat' => 0.71210000,
        'lng' => 124.11210000,
        'elevasi' => 210.0
    ],

    // === BOLAANG MONGONDOW SELATAN (5 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Pinolosian Hijau',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 55.00,
        'daerah' => 'Bolaang Mongondow Selatan',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2008,
        'varietas' => 'Lokal',
        'pemilik' => 'Kelompok Tani Pinolosian Bersaudara',
        'kontak' => '081288991122',
        'email' => 'pinolosian@example.com',
        'deskripsi' => 'Sentra kelapa rakyat penghasil kopra utama di Pinolosian.',
        'lat' => 0.42100000,
        'lng' => 124.12300000,
        'elevasi' => 10.0
    ],
    [
        'nama' => 'Perkebunan Pala Bolaang Uki',
        'komoditas' => 'Pala',
        'luas' => 21.00,
        'daerah' => 'Bolaang Mongondow Selatan',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2013,
        'varietas' => 'Pala Banda',
        'pemilik' => 'PT Bolsel Rempah Prima',
        'kontak' => '082166773344',
        'email' => 'info@bolselrempah.com',
        'deskripsi' => 'Perkebunan pala modern bernilai ekonomi tinggi di lereng bukit Bolaang Uki.',
        'lat' => 0.44210000,
        'lng' => 123.96820000,
        'elevasi' => 120.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Helumo Lestari',
        'komoditas' => 'Cengkeh',
        'luas' => 17.50,
        'daerah' => 'Bolaang Mongondow Selatan',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2006,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Bpk. Ahmad Helumo',
        'kontak' => '085377884433',
        'email' => 'ahmad.h@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat dalam program pembinaan rehabilitasi daerah Helumo.',
        'lat' => 0.41210000,
        'lng' => 123.82110000,
        'elevasi' => 160.0
    ],
    [
        'nama' => 'Perkebunan Kakao Posigadan',
        'komoditas' => 'Kakao',
        'luas' => 19.80,
        'daerah' => 'Bolaang Mongondow Selatan',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2012,
        'varietas' => 'Criollo',
        'pemilik' => 'Kelompok Tani Posigadan Sejahtera',
        'kontak' => '081299884455',
        'email' => 'posigadan@example.com',
        'deskripsi' => 'Perkebunan kakao produktif rakyat di daerah pegunungan Posigadan.',
        'lat' => 0.48910000,
        'lng' => 123.73120000,
        'elevasi' => 310.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Dalam Tomini',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 26.50,
        'daerah' => 'Bolaang Mongondow Selatan',
        'status' => 'idle',
        'kepemilikan' => 'petani',
        'tahun' => 2010,
        'varietas' => 'Lokal Tomini',
        'pemilik' => 'Bpk. Hasan Tomini',
        'kontak' => '081399228811',
        'email' => 'hasan.t@example.com',
        'deskripsi' => 'Lahan kelapa rakyat di pesisir Tomini Bolsel.',
        'lat' => 0.47210000,
        'lng' => 123.79910000,
        'elevasi' => 8.0
    ],

    // === BOLAANG MONGONDOW TIMUR (5 Data) ===
    [
        'nama' => 'Perkebunan Cengkeh Tutuyan Indah',
        'komoditas' => 'Cengkeh',
        'luas' => 24.00,
        'daerah' => 'Bolaang Mongondow Timur',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2011,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Kelompok Tani Tutuyan Mandiri',
        'kontak' => '085299002233',
        'email' => 'keltan.tutuyan@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kaki bukit pesisir Tutuyan.',
        'lat' => 0.78100000,
        'lng' => 124.60100000,
        'elevasi' => 85.0
    ],
    [
        'nama' => 'Perkebunan Kopi Modayag Highland',
        'komoditas' => 'Kopi',
        'luas' => 38.00,
        'daerah' => 'Bolaang Mongondow Timur',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2014,
        'varietas' => 'Arabika Kawanua',
        'pemilik' => 'PT Modayag Coffee Estate',
        'kontak' => '081299882255',
        'email' => 'estate@modayagcoffee.com',
        'deskripsi' => 'Perkebunan kopi arabika dataran tinggi Modayag dengan cita rasa khas.',
        'lat' => 0.80210000,
        'lng' => 124.45320000,
        'elevasi' => 980.0
    ],
    [
        'nama' => 'Perkebunan Pala Kotabunan',
        'komoditas' => 'Pala',
        'luas' => 15.60,
        'daerah' => 'Bolaang Mongondow Timur',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2015,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Bpk. Ruddy Kotabunan',
        'kontak' => '081377884422',
        'email' => 'ruddy@example.com',
        'deskripsi' => 'Perkebunan pala rakyat yang subur di daerah perbukitan Kotabunan.',
        'lat' => 0.80100000,
        'lng' => 124.62100000,
        'elevasi' => 140.0
    ],
    [
        'nama' => 'Perkebunan Kakao Nuangan Prima',
        'komoditas' => 'Kakao',
        'luas' => 22.40,
        'daerah' => 'Bolaang Mongondow Timur',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'swasta',
        'tahun' => 2008,
        'varietas' => 'Criollo',
        'pemilik' => 'PT Nuangan Kakao Lestari',
        'kontak' => '081266551122',
        'email' => 'info@nuangankakao.co.id',
        'deskripsi' => 'Lahan kakao swasta dalam program peremajaan varietas di Nuangan.',
        'lat' => 0.75200000,
        'lng' => 124.64100000,
        'elevasi' => 90.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Dalam Mooat',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 18.20,
        'daerah' => 'Bolaang Mongondow Timur',
        'status' => 'idle',
        'kepemilikan' => 'petani',
        'tahun' => 2012,
        'varietas' => 'Lokal Mooat',
        'pemilik' => 'Bpk. Robby Mooat',
        'kontak' => '085244558899',
        'email' => 'robby.m@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di sekitar dataran tinggi Danau Mooat.',
        'lat' => 0.85210000,
        'lng' => 124.47120000,
        'elevasi' => 1050.0
    ]
];

$success_count = 0;

foreach ($perkebunans as $pk) {
    // Cek duplikasi
    $check_stmt = $mysqli->prepare("SELECT id FROM perkebunan WHERE nama_perkebunan = ?");
    $check_stmt->bind_param("s", $pk['nama']);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        echo "⚠️ Perkebunan '{$pk['nama']}' sudah ada di database, skip.\n";
        $check_stmt->close();
        continue;
    }
    $check_stmt->close();
    
    // Mulai transaksi
    $mysqli->begin_transaction();
    
    try {
        // Insert perkebunan
        $stmt = $mysqli->prepare("INSERT INTO perkebunan 
            (nama_perkebunan, jenis_komoditas, luas_area, daerah, status_lahan, kepemilikan, tahun_tanam, varietas, pemilik_nama, pemilik_kontak, pemilik_email, deskripsi) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
        $stmt->bind_param(
            "ssdssissssss", 
            $pk['nama'], 
            $pk['komoditas'], 
            $pk['luas'], 
            $pk['daerah'], 
            $pk['status'], 
            $pk['kepemilikan'], 
            $pk['tahun'], 
            $pk['varietas'], 
            $pk['pemilik'], 
            $pk['kontak'], 
            $pk['email'], 
            $pk['deskripsi']
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal insert perkebunan: " . $stmt->error);
        }
        
        $perkebunan_id = $stmt->insert_id;
        $stmt->close();
        
        // Insert koordinat pusat (POINT)
        $coord_query = "INSERT INTO perkebunan_koordinat 
            (perkebunan_id, tipe_titik, latitude, longitude, koordinat, elevasi, deskripsi, input_method) 
            VALUES (?, 'pusat', ?, ?, POINT(?, ?), ?, 'Titik pusat perkebunan', 'manual')";
            
        $coord_stmt = $mysqli->prepare($coord_query);
        $coord_stmt->bind_param(
            "iddddd",
            $perkebunan_id,
            $pk['lat'],
            $pk['lng'],
            $pk['lng'], // X coordinate is longitude
            $pk['lat'], // Y coordinate is latitude
            $pk['elevasi']
        );
        
        if (!$coord_stmt->execute()) {
            throw new Exception("Gagal insert koordinat: " . $coord_stmt->error);
        }
        $coord_stmt->close();
        
        $mysqli->commit();
        echo "✓ Berhasil menambahkan '{$pk['nama']}' (ID: $perkebunan_id) di {$pk['daerah']}.\n";
        $success_count++;
        
    } catch (Exception $e) {
        $mysqli->rollback();
        echo "✗ Error pada '{$pk['nama']}': " . $e->getMessage() . "\n";
    }
}

echo "\nProses selesai. Berhasil menambahkan $success_count perkebunan di Bolmong Raya.\n";
$mysqli->close();
