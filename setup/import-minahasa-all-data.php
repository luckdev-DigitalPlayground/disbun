<?php
/**
 * Script untuk memasukkan data perkebunan fiktif di Minahasa, Minahasa Utara, Minahasa Tenggara, dan Minahasa Selatan.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses import data perkebunan fiktif wilayah Minahasa Raya...\n";

$perkebunans = [
    // === MINAHASA (5 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Tondano Lestari',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 25.50,
        'daerah' => 'Minahasa',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2011,
        'varietas' => 'Lokal Sulut',
        'pemilik' => 'Bpk. Karel Tondano',
        'kontak' => '081211112222',
        'email' => 'karel.t@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di sekitar Danau Tondano.',
        'lat' => 1.30230000,
        'lng' => 124.91230000,
        'elevasi' => 700.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Kawangkoan Makmur',
        'komoditas' => 'Cengkeh',
        'luas' => 14.80,
        'daerah' => 'Minahasa',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2013,
        'varietas' => 'Zanzibar',
        'pemilik' => 'PT Kawangkoan Spice',
        'kontak' => '081233334444',
        'email' => 'kawangkoan@spice.co.id',
        'deskripsi' => 'Perkebunan cengkeh produktif di lereng bukit Kawangkoan.',
        'lat' => 1.21870000,
        'lng' => 124.78940000,
        'elevasi' => 520.0
    ],
    [
        'nama' => 'Perkebunan Kopi Langowan Permai',
        'komoditas' => 'Kopi',
        'luas' => 9.20,
        'daerah' => 'Minahasa',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2018,
        'varietas' => 'Robusta Sulut',
        'pemilik' => 'Kelompok Tani Langowan Raya',
        'kontak' => '085244445555',
        'email' => 'keltan.langowan@example.com',
        'deskripsi' => 'Perkebunan kopi robusta rakyat di dataran tinggi Langowan.',
        'lat' => 1.15520000,
        'lng' => 124.82110000,
        'elevasi' => 780.0
    ],
    [
        'nama' => 'Perkebunan Pala Sonder Subur',
        'komoditas' => 'Pala',
        'luas' => 18.00,
        'daerah' => 'Minahasa',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2009,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Ibu Sofia Sonder',
        'kontak' => '082355556666',
        'email' => 'sofia.sonder@example.com',
        'deskripsi' => 'Perkebunan pala dalam masa peremajaan di wilayah Sonder.',
        'lat' => 1.25880000,
        'lng' => 124.79540000,
        'elevasi' => 610.0
    ],
    [
        'nama' => 'Perkebunan Kakao Pineleng Indah',
        'komoditas' => 'Kakao',
        'luas' => 12.00,
        'daerah' => 'Minahasa',
        'status' => 'idle',
        'kepemilikan' => 'swasta',
        'tahun' => 2012,
        'varietas' => 'Criollo',
        'pemilik' => 'CV Sulut Kakao Prima',
        'kontak' => '081277778888',
        'email' => 'info@sulutkakao.com',
        'deskripsi' => 'Lahan perkebunan kakao semi-aktif di Pineleng.',
        'lat' => 1.41120000,
        'lng' => 124.82520000,
        'elevasi' => 280.0
    ],

    // === MINAHASA UTARA (3 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Sawit Airmadidi',
        'komoditas' => 'Kelapa Sawit',
        'luas' => 150.00,
        'daerah' => 'Minahasa Utara',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2006,
        'varietas' => 'Tenera',
        'pemilik' => 'PT Airmadidi Sawit Sejahtera',
        'kontak' => '081122334455',
        'email' => 'airmadidi@sawit.com',
        'deskripsi' => 'Kawasan perkebunan kelapa sawit skala besar di Minahasa Utara.',
        'lat' => 1.42880000,
        'lng' => 124.98120000,
        'elevasi' => 180.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Kauditan',
        'komoditas' => 'Cengkeh',
        'luas' => 24.50,
        'daerah' => 'Minahasa Utara',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Bpk. Yosep Kauditan',
        'kontak' => '085288990011',
        'email' => 'yosep.k@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat lereng kaki Gunung Klabat.',
        'lat' => 1.44210000,
        'lng' => 125.04560000,
        'elevasi' => 310.0
    ],
    [
        'nama' => 'Perkebunan Pala Kalawat Indah',
        'komoditas' => 'Pala',
        'luas' => 15.20,
        'daerah' => 'Minahasa Utara',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2016,
        'varietas' => 'Pala Banda',
        'pemilik' => 'PT Kalawat Rempah Nusantara',
        'kontak' => '081299881122',
        'email' => 'contact@kalawatrempah.co.id',
        'deskripsi' => 'Perkebunan pala intensif di perbatasan Minahasa Utara.',
        'lat' => 1.46820000,
        'lng' => 124.95420000,
        'elevasi' => 220.0
    ],

    // === MINAHASA TENGGARA (3 Data) ===
    [
        'nama' => 'Perkebunan Karet Ratahan',
        'komoditas' => 'Karet',
        'luas' => 45.00,
        'daerah' => 'Minahasa Tenggara',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2008,
        'varietas' => 'PB 260',
        'pemilik' => 'PT Mitra Getah Sulut',
        'kontak' => '082166778899',
        'email' => 'ratahan.karet@example.com',
        'deskripsi' => 'Perkebunan karet penghasil lateks berkualitas tinggi di Ratahan.',
        'lat' => 1.03230000,
        'lng' => 124.81120000,
        'elevasi' => 480.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Belang Sejahtera',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 30.50,
        'daerah' => 'Minahasa Tenggara',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2010,
        'varietas' => 'Lokal',
        'pemilik' => 'Kelompok Tani Belang',
        'kontak' => '081344558877',
        'email' => 'keltan.belang@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di pesisir Belang Minahasa Tenggara.',
        'lat' => 0.95210000,
        'lng' => 124.85460000,
        'elevasi' => 10.0
    ],
    [
        'nama' => 'Perkebunan Pala Pusomaen Mandiri',
        'komoditas' => 'Pala',
        'luas' => 16.80,
        'daerah' => 'Minahasa Tenggara',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2009,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Bpk. Tommy Pusomaen',
        'kontak' => '085377882211',
        'email' => 'tommy@example.com',
        'deskripsi' => 'Perkebunan pala yang dibina oleh penyuluh daerah Pusomaen.',
        'lat' => 1.01120000,
        'lng' => 124.88720000,
        'elevasi' => 150.0
    ],

    // === MINAHASA SELATAN (3 Data) ===
    [
        'nama' => 'Perkebunan Cengkeh Amurang Prima',
        'komoditas' => 'Cengkeh',
        'luas' => 35.00,
        'daerah' => 'Minahasa Selatan',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2012,
        'varietas' => 'Zanzibar',
        'pemilik' => 'PT Minsel Cengkeh Utama',
        'kontak' => '081299334422',
        'email' => 'contact@minselcengkeh.com',
        'deskripsi' => 'Perkebunan cengkeh swasta berteknologi modern di wilayah Amurang.',
        'lat' => 1.18940000,
        'lng' => 124.57650000,
        'elevasi' => 120.0
    ],
    [
        'nama' => 'Perkebunan Kopi Modoinding',
        'komoditas' => 'Kopi',
        'luas' => 19.50,
        'daerah' => 'Minahasa Selatan',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2015,
        'varietas' => 'Arabika Kawanua',
        'pemilik' => 'Kelompok Tani Modoinding Makmur',
        'kontak' => '082155778811',
        'email' => 'keltan.modoinding@example.com',
        'deskripsi' => 'Perkebunan kopi Arabika dataran tinggi Modoinding yang subur.',
        'lat' => 1.08230000,
        'lng' => 124.45320000,
        'elevasi' => 1100.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Tareran Hijau',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 27.00,
        'daerah' => 'Minahasa Selatan',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2008,
        'varietas' => 'Lokal',
        'pemilik' => 'Bpk. Arnold Tareran',
        'kontak' => '085244990022',
        'email' => 'arnold@example.com',
        'deskripsi' => 'Lahan kelapa rakyat dalam program peremajaan bibit di Tareran.',
        'lat' => 1.21120000,
        'lng' => 124.65420000,
        'elevasi' => 380.0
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
        
        // Insert koordinat pusat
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

echo "\nProses selesai. Berhasil menambahkan $success_count perkebunan di Minahasa Raya.\n";
$mysqli->close();
