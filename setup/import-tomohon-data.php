<?php
/**
 * Script untuk memasukkan 5 data perkebunan fiktif di Tomohon ke database.
 */

$mysqli = new mysqli('localhost', 'root', '', 'disbun_db');
if ($mysqli->connect_error) {
    die('Connect Error (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

echo "Memulai proses import 5 data perkebunan fiktif Tomohon...\n";

// List data perkebunan Tomohon (Koordinat disesuaikan dengan peta wilayah Tomohon, latitude positif)
$perkebunans = [
    [
        'nama' => 'Perkebunan Cengkeh Kakaskasen',
        'komoditas' => 'Cengkeh',
        'luas' => 15.50,
        'daerah' => 'Tomohon',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik' => 'Kelompok Tani Kakaskasen Jaya',
        'kontak' => '085211223344',
        'email' => 'keltan.kakaskasen@example.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kaki Gunung Lokon (wilayah Kakaskasen) dengan kesuburan tanah yang tinggi.',
        'lat' => 1.35800000,
        'lng' => 124.83200000,
        'elevasi' => 780.0
    ],
    [
        'nama' => 'Perkebunan Pala Kayawu Makmur',
        'komoditas' => 'Pala',
        'luas' => 22.10,
        'daerah' => 'Tomohon',
        'status' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun' => 2011,
        'varietas' => 'Pala Banda',
        'pemilik' => 'CV Tomohon Agro Lestari',
        'kontak' => '081299008811',
        'email' => 'info@tomohonagro.com',
        'deskripsi' => 'Perkebunan pala di daerah Kayawu dengan hasil panen melimpah dan kualitas biji pala super.',
        'lat' => 1.34500000,
        'lng' => 124.81500000,
        'elevasi' => 720.0
    ],
    [
        'nama' => 'Perkebunan Kelapa Woloan',
        'komoditas' => 'Kelapa Dalam',
        'luas' => 11.20,
        'daerah' => 'Tomohon',
        'status' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun' => 2007,
        'varietas' => 'Lokal Sulut',
        'pemilik' => 'Bpk. Albertus Woloan',
        'kontak' => '082344552211',
        'email' => 'albert.woloan@example.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di Woloan yang sedang dalam tahap peremajaan tanaman.',
        'lat' => 1.32200000,
        'lng' => 124.80500000,
        'elevasi' => 650.0
    ],
    [
        'nama' => 'Perkebunan Kopi Matani',
        'komoditas' => 'Kopi',
        'luas' => 8.50,
        'daerah' => 'Tomohon',
        'status' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun' => 2017,
        'varietas' => 'Arabika Kawanua',
        'pemilik' => 'Bpk. Markus Matani',
        'kontak' => '085355667799',
        'email' => 'markus.m@example.com',
        'deskripsi' => 'Perkebunan kopi Arabika khas dataran tinggi Tomohon Timur di wilayah Matani.',
        'lat' => 1.31800000,
        'lng' => 124.85200000,
        'elevasi' => 820.0
    ],
    [
        'nama' => 'Perkebunan Kakao Tumatangtang',
        'komoditas' => 'Kakao',
        'luas' => 14.80,
        'daerah' => 'Tomohon',
        'status' => 'idle',
        'kepemilikan' => 'pemerintah',
        'tahun' => 2010,
        'varietas' => 'Criollo',
        'pemilik' => 'Balai Benih Dinas Perkebunan',
        'kontak' => '081233005577',
        'email' => 'balai.benih@tomohon.go.id',
        'deskripsi' => 'Perkebunan kakao percontohan milik pemerintah daerah di wilayah Tumatangtang.',
        'lat' => 1.29800000,
        'lng' => 124.83000000,
        'elevasi' => 710.0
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
    
    // Mulai transaksi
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

echo "\nProses selesai. Berhasil menambahkan $success_count dari 5 perkebunan baru di Tomohon.\n";

$mysqli->close();
