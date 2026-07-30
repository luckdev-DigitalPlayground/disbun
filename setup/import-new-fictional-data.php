<?php
/**
 * Script untuk memasukkan 5 data perkebunan fiktif di Manado ke database.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses import 5 data perkebunan fiktif Manado...\n";

// List data perkebunan
$perkebunans = [
    [
        'nama' => 'Perkebunan Kelapa Bunaken Mandiri',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 32.50,
        'daerah' => 'Manado',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2012,
        'varietas' => 'Kelapa Genjah Kuning',
        'pemilik' => 'H. Yusuf Rauf',
        'kontak' => '081244556677',
        'email' => 'yusuf.rauf@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat produktif yang terletak di pesisir kecamatan Bunaken.',
        'lat' => 1.62500000,
        'lng' => 124.76100000,
        'elevasi' => 15.5
    ],
    [
        'nama' => 'Perkebunan Cengkeh Mapanget Permai',
        'komoditas' => 'Cengkeh',
        'luas' => 18.25,
        'daerah' => 'Manado',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2015,
        'varietas' => 'Zanzibar',
        'pemilik' => 'PT Sulut Cengkeh Abadi',
        'kontak' => '081199887766',
        'email' => 'info@sulutcengkeh.co.id',
        'deskripsi' => 'Area perkebunan cengkeh modern dengan sistem irigasi tetes.',
        'lat' => 1.53120000,
        'lng' => 124.89760000,
        'elevasi' => 85.0
    ],
    [
        'nama' => 'Perkebunan Pala Malalayang Indah',
        'komoditas' => 'Pala',
        'luas' => 12.80,
        'daerah' => 'Manado',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2008,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Bpk. Johanis Mandagi',
        'kontak' => '085233445566',
        'email' => 'johanis.m@example.com',
        'deskripsi' => 'Perkebunan pala rakyat yang sedang dalam tahap peremajaan tanaman tua (rehabilitasi).',
        'lat' => 1.43230000,
        'lng' => 124.80550000,
        'elevasi' => 120.0
    ],
    [
        'nama' => 'Perkebunan Kopi Tikala Baru',
        'komoditas' => 'Kopi',
        'luas' => 7.50,
        'daerah' => 'Manado',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2018,
        'varietas' => 'Robusta Sulut',
        'pemilik' => 'Kelompok Tani Tikala Jaya',
        'kontak' => '082155667788',
        'email' => 'keltan.tikala@example.com',
        'deskripsi' => 'Perkebunan kopi lereng bukit kecil di Tikala yang memproduksi kopi lokal.',
        'lat' => 1.47210000,
        'lng' => 124.86120000,
        'elevasi' => 45.3
    ],
    [
        'nama' => 'Perkebunan Pisang Goroho Singkil',
        'komoditas' => 'Pisang',
        'luas' => 9.20,
        'daerah' => 'Manado',
        'status' => 'idle',
        'kepemilikan' => 'swasta',
        'tahun' => 2019,
        'varietas' => 'Goroho Hijau',
        'pemilik' => 'PT Sulut Pangan Makmur',
        'kontak' => '081388776655',
        'email' => 'pangan@sulutmakmur.com',
        'deskripsi' => 'Lahan perkebunan pisang goroho yang saat ini sedang diistirahatkan (idle).',
        'lat' => 1.49880000,
        'lng' => 124.83940000,
        'elevasi' => 30.1
    ]
];

$success_count = 0;

foreach ($perkebunans as $pk) {
    // Cek apakah perkebunan sudah ada untuk menghindari duplikasi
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
    
    // Mulai transaksi untuk tiap data agar data perkebunan dan koordinat konsisten
    $mysqli->begin_transaction();
    
    try {
        // Insert ke perkebunan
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
        
        // Insert koordinat pusat (menggunakan POINT)
        // POINT(longitude, latitude)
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
        echo "✓ Berhasil menambahkan '{$pk['nama']}' (ID: $perkebunan_id) beserta koordinatnya.\n";
        $success_count++;
        
    } catch (Exception $e) {
        $mysqli->rollback();
        echo "✗ Error pada '{$pk['nama']}': " . $e->getMessage() . "\n";
    }
}

echo "\nProses selesai. Berhasil menambahkan $success_count dari 5 perkebunan baru.\n";

$mysqli->close();
