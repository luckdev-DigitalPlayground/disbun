<?php
/**
 * Script untuk memasukkan 5 data perkebunan fiktif di masing-masing daerah: Bitung, Kepulauan Talaud, dan Kepulauan Sangihe.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses import data perkebunan fiktif wilayah Bitung, Talaud, dan Sangihe...\n";

$perkebunans = [
    // === BITUNG (5 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Sawit Bitung Barat',
        'komoditas' => 'Kelapa Sawit',
        'luas' => 120.00,
        'daerah' => 'Bitung',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2008,
        'varietas' => 'Tenera',
        'pemilik' => 'PT Bitung Agro Lestari',
        'kontak' => '081255551111',
        'email' => 'contact@bitungagro.com',
        'deskripsi' => 'Perkebunan kelapa sawit swasta di area perbukitan Bitung Barat.',
        'lat' => 1.44210000,
        'lng' => 125.12320000,
        'elevasi' => 150.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Madidir Indah',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 25.50,
        'daerah' => 'Bitung',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2012,
        'varietas' => 'Lokal Sulut',
        'pemilik' => 'Bpk. Ridwan Madidir',
        'kontak' => '082166662222',
        'email' => 'ridwan@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat yang menghasilkan kopra berkualitas tinggi di Madidir.',
        'lat' => 1.43120000,
        'lng' => 125.15870000,
        'elevasi' => 45.0
    ],
    [
        'nama' => 'Perkebunan Pala Ranowulu Makmur',
        'komoditas' => 'Pala',
        'luas' => 18.30,
        'daerah' => 'Bitung',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2015,
        'varietas' => 'Pala Banda',
        'pemilik' => 'CV Ranowulu Rempah',
        'kontak' => '081277773333',
        'email' => 'ranowulu@rempah.co.id',
        'deskripsi' => 'Perkebunan pala intensif yang berada di wilayah sejuk Ranowulu.',
        'lat' => 1.46880000,
        'lng' => 125.13210000,
        'elevasi' => 280.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Matuari Subur',
        'komoditas' => 'Cengkeh',
        'luas' => 14.20,
        'daerah' => 'Bitung',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2009,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Kelompok Tani Matuari Raya',
        'kontak' => '085288884444',
        'email' => 'keltan.matuari@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat dalam program peremajaan bibit di Matuari.',
        'lat' => 1.41520000,
        'lng' => 125.10120000,
        'elevasi' => 95.0
    ],
    [
        'nama' => 'Perkebunan Kakao Aertembaga',
        'komoditas' => 'Kakao',
        'luas' => 9.50,
        'daerah' => 'Bitung',
        'status' => 'idle',
        'kepemilikan' => 'petani',
        'tahun' => 2011,
        'varietas' => 'Criollo',
        'pemilik' => 'Bpk. Steven Aertembaga',
        'kontak' => '081399995555',
        'email' => 'steven@example.com',
        'deskripsi' => 'Lahan perkebunan kakao rakyat yang sedang diistirahatkan di daerah Aertembaga.',
        'lat' => 1.44500000,
        'lng' => 125.19500000,
        'elevasi' => 60.0
    ],

    // === KEPULAUAN TALAUD (5 Data) ===
    [
        'nama' => 'Perkebunan Kelapa Dalam Melonguane',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 45.00,
        'daerah' => 'Kepulauan Talaud',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2005,
        'varietas' => 'Kelapa Dalam Talaud',
        'pemilik' => 'Kelompok Tani Melonguane Lestari',
        'kontak' => '081244332211',
        'email' => 'keltan.melonguane@example.com',
        'deskripsi' => 'Perkebunan kelapa utama penyangga ekonomi rakyat di wilayah Melonguane.',
        'lat' => 4.01500000,
        'lng' => 126.75500000,
        'elevasi' => 12.0
    ],
    [
        'nama' => 'Perkebunan Pala Lirung Sejahtera',
        'komoditas' => 'Pala',
        'luas' => 28.50,
        'daerah' => 'Kepulauan Talaud',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2010,
        'varietas' => 'Pala Banda',
        'pemilik' => 'PT Talaud Rempah Abadi',
        'kontak' => '082155443322',
        'email' => 'lirung@talaudrempah.com',
        'deskripsi' => 'Perkebunan pala komersial di Pulau Salibabu, daerah Lirung.',
        'lat' => 3.95400000,
        'lng' => 126.68500000,
        'elevasi' => 35.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Beo Pratama',
        'komoditas' => 'Cengkeh',
        'luas' => 15.20,
        'daerah' => 'Kepulauan Talaud',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2007,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Bpk. Ronald Beo',
        'kontak' => '085277889900',
        'email' => 'ronald.beo@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat yang sedang dipugar di wilayah Beo.',
        'lat' => 4.22120000,
        'lng' => 126.79980000,
        'elevasi' => 75.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Dalam Rainis',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 34.00,
        'daerah' => 'Kepulauan Talaud',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2009,
        'varietas' => 'Lokal Talaud',
        'pemilik' => 'Kelompok Tani Rainis Jaya',
        'kontak' => '081399887766',
        'email' => 'keltan.rainis@example.com',
        'deskripsi' => 'Sentra perkebunan kelapa penghasil kopra terbesar di daerah Rainis.',
        'lat' => 4.18900000,
        'lng' => 126.81200000,
        'elevasi' => 8.0
    ],
    [
        'nama' => 'Perkebunan Pala Essang Raya',
        'komoditas' => 'Pala',
        'luas' => 19.80,
        'daerah' => 'Kepulauan Talaud',
        'status' => 'idle',
        'kepemilikan' => 'pemerintah',
        'tahun' => 2013,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Dinas Perkebunan UPTD Essang',
        'kontak' => '081255006699',
        'email' => 'uptd.essang@talaud.go.id',
        'deskripsi' => 'Kebun pembibitan pala percontohan milik pemerintah di Essang.',
        'lat' => 4.29820000,
        'lng' => 126.81120000,
        'elevasi' => 40.0
    ],

    // === KEPULAUAN SANGIHE (5 Data) ===
    [
        'nama' => 'Perkebunan Pala Tahuna Mandiri',
        'komoditas' => 'Pala',
        'luas' => 22.00,
        'daerah' => 'Kepulauan Sangihe',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2011,
        'varietas' => 'Pala Banda',
        'pemilik' => 'Kelompok Tani Tahuna Makmur',
        'kontak' => '085299887766',
        'email' => 'keltan.tahuna@example.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Tahuna, penghasil pala berkualitas tinggi.',
        'lat' => 3.62120000,
        'lng' => 125.48910000,
        'elevasi' => 180.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Manganitu',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 31.00,
        'daerah' => 'Kepulauan Sangihe',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2008,
        'varietas' => 'Lokal Sangihe',
        'pemilik' => 'Bpk. Christian Manganitu',
        'kontak' => '081277665544',
        'email' => 'christian@example.com',
        'deskripsi' => 'Lahan kelapa produktif di pesisir kecamatan Manganitu.',
        'lat' => 3.57100000,
        'lng' => 125.49100000,
        'elevasi' => 15.0
    ],
    [
        'nama' => 'Perkebunan Cengkeh Tabukan Utara',
        'komoditas' => 'Cengkeh',
        'luas' => 16.50,
        'daerah' => 'Kepulauan Sangihe',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2006,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Kelompok Tani Tabukan Baru',
        'kontak' => '082144338899',
        'email' => 'tabukan@example.com',
        'deskripsi' => 'Lahan cengkeh rakyat dalam program pembinaan peremajaan di Tabukan Utara.',
        'lat' => 3.68940000,
        'lng' => 125.53420000,
        'elevasi' => 220.0
    ],
    [
        'nama' => 'Perkebunan Pala Kendahe Indah',
        'komoditas' => 'Pala',
        'luas' => 12.80,
        'daerah' => 'Kepulauan Sangihe',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2014,
        'varietas' => 'Pala Banda',
        'pemilik' => 'CV Sangihe Rempah Jaya',
        'kontak' => '081399882233',
        'email' => 'contact@sangiherempah.com',
        'deskripsi' => 'Perkebunan pala modern yang dikelola swasta di daerah Kendahe.',
        'lat' => 3.71200000,
        'lng' => 125.48500000,
        'elevasi' => 290.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Tamako Lestari',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 27.50,
        'daerah' => 'Kepulauan Sangihe',
        'status' => 'idle',
        'kepemilikan' => 'petani',
        'tahun' => 2010,
        'varietas' => 'Lokal',
        'pemilik' => 'Bpk. Paulus Tamako',
        'kontak' => '085288771122',
        'email' => 'paulus@example.com',
        'deskripsi' => 'Lahan perkebunan kelapa rakyat yang saat ini sedang kurang produktif di Tamako.',
        'lat' => 3.50120000,
        'lng' => 125.50120000,
        'elevasi' => 50.0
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

echo "\nProses selesai. Berhasil menambahkan $success_count perkebunan.\n";
$mysqli->close();
