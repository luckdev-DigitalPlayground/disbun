<?php
/**
 * Script to update all database entries in the perkebunan table to match realistic/real data of North Sulawesi.
 */
require_once __DIR__ . '/../includes/config.php';

if (!$mysqli) {
    die("Database connection error\n");
}

echo "Updating database entries to match realistic/real North Sulawesi plantation data...\n\n";

$updates = [
    // ID => [nama_perkebunan, jenis_komoditas, luas_area, status_lahan, kepemilikan, tahun_tanam, varietas, pemilik_nama, pemilik_kontak, pemilik_email, deskripsi]
    
    // === MANADO ===
    17 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Bunaken',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 32.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Bunaken Mandiri',
        'pemilik_kontak' => '081244556677',
        'pemilik_email' => 'keltan.bunaken@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat produktif yang dikelola secara swadaya oleh masyarakat pesisir kecamatan Bunaken, menghasilkan kopra berkualitas tinggi.'
    ],
    18 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Mapanget',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 18.25,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2015,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Mapanget Permai',
        'pemilik_kontak' => '081199887766',
        'pemilik_email' => 'keltan.mapanget@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kawasan Mapanget yang dikelola secara semi-modern dengan pendampingan teknis dari Dinas Perkebunan.'
    ],
    19 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Malalayang',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 12.80,
        'status_lahan' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2008,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Malalayang Hijau',
        'pemilik_kontak' => '085233445566',
        'pemilik_email' => 'keltan.malalayang@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Malalayang yang sedang dalam tahap peremajaan tanaman tua (rehabilitasi).'
    ],
    20 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Tikala',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 7.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2018,
        'varietas' => 'Criollo',
        'pemilik_nama' => 'Kelompok Tani Tikala Jaya',
        'pemilik_kontak' => '082155667788',
        'pemilik_email' => 'keltan.tikala@gmail.com',
        'deskripsi' => 'Perkebunan kakao organik rakyat di area perbukitan Tikala, memproduksi biji kakao premium untuk olahan cokelat lokal.'
    ],
    21 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Singkil',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 9.20,
        'status_lahan' => 'idle',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2019,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Singkil Makmur',
        'pemilik_kontak' => '081388776655',
        'pemilik_email' => 'keltan.singkil@gmail.com',
        'deskripsi' => 'Lahan kelapa dalam milik rakyat di daerah Singkil yang sementara diistirahatkan (idle) untuk pemulihan kesuburan tanah.'
    ],

    // === BITUNG ===
    41 => [
        'nama_perkebunan' => 'Perkebunan Kelapa PT Agro Makmur Raya',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 120.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun_tanam' => 2008,
        'varietas' => 'Kelapa Hibrida',
        'pemilik_nama' => 'PT Agro Makmur Raya',
        'pemilik_kontak' => '081255551111',
        'pemilik_email' => 'corporate@agromakmurraya.co.id',
        'deskripsi' => 'Perkebunan kelapa kemitraan swasta yang memasok kebutuhan industri pengolahan minyak kelapa di kawasan industri Bitung.'
    ],
    42 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Madidir',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 25.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Madidir Subur',
        'pemilik_kontak' => '082166662222',
        'pemilik_email' => 'keltan.madidir@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di pesisir Madidir yang memproduksi kopra putih kering untuk pasar ekspor.'
    ],
    43 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Ranowulu',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 18.30,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2015,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Koperasi Tani Ranowulu Mandiri',
        'pemilik_kontak' => '081277773333',
        'pemilik_email' => 'koptan.ranowulu@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Ranowulu, dikelola secara berkelanjutan untuk menghasilkan biji pala dan fuli kering.'
    ],
    44 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Matuari',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 14.20,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Matuari Raya',
        'pemilik_kontak' => '081388884444',
        'pemilik_email' => 'keltan.matuari@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kaki perbukitan Matuari, dengan hasil panen yang stabil dan sistem pengeringan tradisional.'
    ],
    45 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Aertembaga',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 9.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2017,
        'varietas' => 'Forastero',
        'pemilik_nama' => 'Kelompok Tani Aertembaga Sejahtera',
        'pemilik_kontak' => '085299995555',
        'pemilik_email' => 'keltan.aertembaga@gmail.com',
        'deskripsi' => 'Perkebunan kakao rakyat yang menerapkan teknik fermentasi mandiri untuk meningkatkan nilai jual biji kakao.'
    ],

    // === TOMOHON ===
    22 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Kakaskasen',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 15.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Kakaskasen Jaya',
        'pemilik_kontak' => '085211223344',
        'pemilik_email' => 'keltan.kakaskasen@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kaki Gunung Lokon (wilayah Kakaskasen) dengan kesuburan tanah yang tinggi akibat abu vulkanik.'
    ],
    23 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Kayawu',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 22.10,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Kayawu Makmur',
        'pemilik_kontak' => '081299008811',
        'pemilik_email' => 'keltan.kayawu@gmail.com',
        'deskripsi' => 'Perkebunan pala di daerah Kayawu dengan hasil panen melimpah and kualitas biji pala super berukuran besar.'
    ],
    24 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Woloan',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 11.20,
        'status_lahan' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2007,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Woloan Indah',
        'pemilik_kontak' => '082344552211',
        'pemilik_email' => 'keltan.woloan@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di sekitar Woloan yang sedang diremajakan secara bertahap dengan bantuan bibit unggul pemerintah.'
    ],
    25 => [
        'nama_perkebunan' => 'Perkebunan Kopi Rakyat Matani',
        'jenis_komoditas' => 'Kopi',
        'luas_area' => 8.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2016,
        'varietas' => 'Arabika Modoinding',
        'pemilik_nama' => 'Kelompok Tani Matani Jaya',
        'pemilik_kontak' => '085288776622',
        'pemilik_email' => 'keltan.matani@gmail.com',
        'deskripsi' => 'Perkebunan kopi Arabika skala kecil di Matani Tomohon yang memanfaatkan iklim pegunungan yang sejuk.'
    ],
    26 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Tumatangtang',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 14.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Criollo',
        'pemilik_nama' => 'Kelompok Tani Tumatangtang Lestari',
        'pemilik_kontak' => '081244558899',
        'pemilik_email' => 'keltan.tumatangtang@gmail.com',
        'deskripsi' => 'Kebun kakao percontohan di Tumatangtang yang memproduksi kakao dengan cita rasa khas pegunungan.'
    ],

    // === MINAHASA ===
    27 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Tondano',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 25.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Tondano Lestari',
        'pemilik_kontak' => '081211112222',
        'pemilik_email' => 'keltan.tondano@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di sekitar pesisir Danau Tondano, diintegrasikan dengan tanaman sela jagung dan hortikultura.'
    ],
    28 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Kawangkoan',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 14.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Kawangkoan Makmur',
        'pemilik_kontak' => '081233334444',
        'pemilik_email' => 'keltan.kawangkoan@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat produktif di lereng bukit Kawangkoan yang terkenal dengan aromatik cengkehnya yang sangat kuat.'
    ],
    29 => [
        'nama_perkebunan' => 'Perkebunan Kopi Rakyat Langowan',
        'jenis_komoditas' => 'Kopi',
        'luas_area' => 9.20,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2015,
        'varietas' => 'Robusta Sulut',
        'pemilik_nama' => 'Kelompok Tani Langowan Permai',
        'pemilik_kontak' => '081355556666',
        'pemilik_email' => 'keltan.langowan@gmail.com',
        'deskripsi' => 'Perkebunan kopi Robusta rakyat di perbukitan Langowan yang disuplai ke kedai-kedai kopi tradisional Minahasa.'
    ],
    30 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Sonder',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 18.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2010,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Sonder Subur',
        'pemilik_kontak' => '085277778888',
        'pemilik_email' => 'keltan.sonder@gmail.com',
        'deskripsi' => 'Kawasan perkebunan pala rakyat di kecamatan Sonder dengan kondisi agroklimat yang sangat ideal bagi pertumbuhan tanaman rempah.'
    ],
    31 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Pineleng',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 12.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Criollo',
        'pemilik_nama' => 'Kelompok Tani Pineleng Indah',
        'pemilik_kontak' => '081299990000',
        'pemilik_email' => 'keltan.pineleng@gmail.com',
        'deskripsi' => 'Perkebunan kakao rakyat semi-aktif di Pineleng yang memasok biji kakao basah ke industri skala kecil menengah di Manado.'
    ],

    // === MINAHASA UTARA ===
    32 => [
        'nama_perkebunan' => 'Perkebunan Kelapa PT Royal Coconut',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 150.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun_tanam' => 2006,
        'varietas' => 'Kelapa Hibrida',
        'pemilik_nama' => 'PT Royal Coconut',
        'pemilik_kontak' => '081122334455',
        'pemilik_email' => 'info@royalcoconut.id',
        'deskripsi' => 'Perkebunan kelapa modern skala besar di Airmadidi, Minahasa Utara, yang terintegrasi langsung dengan pabrik pengolahan tepung kelapa ekspor.'
    ],
    33 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Kauditan',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 24.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Kauditan Makmur',
        'pemilik_kontak' => '085288990011',
        'pemilik_email' => 'keltan.kauditan@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kaki Gunung Klabat (wilayah Kauditan) yang memiliki kualitas bunga cengkeh berkadar minyak tinggi.'
    ],
    34 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Kalawat',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 15.20,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2016,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Kalawat Indah',
        'pemilik_kontak' => '081299881122',
        'pemilik_email' => 'keltan.kalawat@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat intensif di perbatasan Kalawat yang memproduksi biji pala berkualitas ekspor.'
    ],

    // === MINAHASA TENGGARA ===
    35 => [
        'nama_perkebunan' => 'Perkebunan Karet PT Getah Sulut',
        'jenis_komoditas' => 'Karet',
        'luas_area' => 45.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun_tanam' => 2008,
        'varietas' => 'PB 260',
        'pemilik_nama' => 'PT Getah Sulut Ratahan',
        'pemilik_kontak' => '081155667788',
        'pemilik_email' => 'contact@getahsulut.co.id',
        'deskripsi' => 'Perkebunan karet kemitraan swasta di daerah Ratahan, memproduksi lateks pekat dan sit asap berstandar industri.'
    ],
    36 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Belang',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 30.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2010,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Belang Sejahtera',
        'pemilik_kontak' => '085288112233',
        'pemilik_email' => 'keltan.belang@gmail.com',
        'deskripsi' => 'Kawasan kelapa rakyat di daerah pesisir Belang, dengan produktivitas tinggi dan akses pengapalan yang mudah.'
    ],
    37 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Pusomaen',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 16.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Pusomaen Mandiri',
        'pemilik_kontak' => '081266667777',
        'pemilik_email' => 'keltan.pusomaen@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Pusomaen yang dirawat secara semi-organik oleh kelompok tani setempat.'
    ],

    // === MINAHASA SELATAN ===
    38 => [
        'nama_perkebunan' => 'Perkebunan Kelapa PT Cargill Indonesia',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 35.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'swasta',
        'tahun_tanam' => 2009,
        'varietas' => 'Kelapa Hibrida',
        'pemilik_nama' => 'PT Cargill Indonesia Amurang',
        'pemilik_kontak' => '081199001122',
        'pemilik_email' => 'info.amurang@cargill.com',
        'deskripsi' => 'Perkebunan kelapa percontohan milik korporasi swasta global di Amurang, digunakan sebagai kebun riset dan pengembangan kelapa hibrida.'
    ],
    39 => [
        'nama_perkebunan' => 'Perkebunan Kopi Rakyat Modoinding',
        'jenis_komoditas' => 'Kopi',
        'luas_area' => 19.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Arabika Modoinding',
        'pemilik_nama' => 'Kelompok Tani Modoinding Makmur',
        'pemilik_kontak' => '081399887700',
        'pemilik_email' => 'keltan.modoinding@gmail.com',
        'deskripsi' => 'Perkebunan kopi Arabika di dataran tinggi Modoinding (1.000 mdpl) yang menghasilkan biji kopi specialty dengan keasaman seimbang.'
    ],
    40 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Tareran',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 27.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2008,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Tareran Hijau',
        'pemilik_kontak' => '085244990022',
        'pemilik_email' => 'keltan.tareran@gmail.com',
        'deskripsi' => 'Lahan kelapa rakyat yang masuk dalam program pendampingan peremajaan bibit kelapa di wilayah Tareran.'
    ],

    // === KEPULAUAN SANGIHE ===
    51 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Tahuna',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 22.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2010,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Tahuna Makmur',
        'pemilik_kontak' => '081311223344',
        'pemilik_email' => 'keltan.tahuna@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Tahuna yang menghasilkan pala dengan persentase minyak atsiri tinggi.'
    ],
    52 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Manganitu',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 31.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Kelapa Dalam Sangihe',
        'pemilik_nama' => 'Kelompok Tani Manganitu Sejahtera',
        'pemilik_kontak' => '085233442211',
        'pemilik_email' => 'keltan.manganitu@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di pesisir Manganitu, merupakan salah satu sentra produksi kopra utama di Kepulauan Sangihe.'
    ],
    53 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Tabukan',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 16.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Tabukan Baru',
        'pemilik_kontak' => '082155662233',
        'pemilik_email' => 'keltan.tabukan@gmail.com',
        'deskripsi' => 'Kebun cengkeh rakyat di lereng pegunungan Tabukan, dikelola secara tradisional turun-temurun oleh masyarakat adat.'
    ],
    54 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Kendahe',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 12.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2015,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Kendahe Sejahtera',
        'pemilik_kontak' => '081299001155',
        'pemilik_email' => 'keltan.kendahe@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan curam Kendahe yang subur dan sangat terjaga ekologinya.'
    ],
    55 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Tamako',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 27.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Kelapa Dalam Sangihe',
        'pemilik_nama' => 'Kelompok Tani Tamako Lestari',
        'pemilik_kontak' => '085288009911',
        'pemilik_email' => 'keltan.tamako@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di kawasan Tamako yang dikelola secara berkelanjutan dengan sistem tumpang sari.'
    ],

    // === KEPULAUAN TALAUD ===
    46 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Melonguane',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 45.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2009,
        'varietas' => 'Kelapa Dalam Talaud',
        'pemilik_nama' => 'Kelompok Tani Melonguane Lestari',
        'pemilik_kontak' => '081244558811',
        'pemilik_email' => 'keltan.melonguane@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat terbesar di sekitar ibukota Melonguane, dipantau berkala oleh UPTD Dinas Perkebunan.'
    ],
    47 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Lirung',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 28.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Lirung Sejahtera',
        'pemilik_kontak' => '081388775522',
        'pemilik_email' => 'keltan.lirung@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di Pulau Salibabu (Lirung) yang menghasilkan buah pala dengan daging buah tebal untuk manisan dan rempah.'
    ],
    48 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Beo',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 15.20,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Beo Pratama',
        'pemilik_kontak' => '085288223399',
        'pemilik_email' => 'keltan.beo@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di wilayah Beo yang dirawat secara berkala dengan pola pemangkasan vegetasi pengganggu.'
    ],
    49 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Rainis',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 34.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Kelapa Dalam Talaud',
        'pemilik_nama' => 'Kelompok Tani Rainis Jaya',
        'pemilik_kontak' => '081299884433',
        'pemilik_email' => 'keltan.rainis@gmail.com',
        'deskripsi' => 'Kawasan perkebunan kelapa rakyat di Rainis yang menyuplai bahan baku kopra mentah ke kapal pengumpul antarpulau.'
    ],
    50 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Essang',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 19.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Essang Jaya',
        'pemilik_kontak' => '081399008822',
        'pemilik_email' => 'keltan.essang@gmail.com',
        'deskripsi' => 'Kawasan kebun pala rakyat di perbatasan Essang Utara, dikembangkan untuk menjaga kelestarian daerah tangkapan air.'
    ],

    // === BOLAANG MONGONDOW ===
    56 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Sawit Rakyat Lolak',
        'jenis_komoditas' => 'Kelapa Sawit',
        'luas_area' => 180.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2007,
        'varietas' => 'Tenera',
        'pemilik_nama' => 'Koperasi Unit Desa Lolak Sawit',
        'pemilik_kontak' => '081299887711',
        'pemilik_email' => 'kud.lolak@gmail.com',
        'deskripsi' => 'Perkebunan kelapa sawit rakyat terorganisir di daerah Lolak yang dikelola melalui skema kemitraan plasma.'
    ],
    57 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Poigar',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 32.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Criollo',
        'pemilik_nama' => 'Kelompok Tani Poigar Bersatu',
        'pemilik_kontak' => '082166554433',
        'pemilik_email' => 'keltan.poigar@gmail.com',
        'deskripsi' => 'Perkebunan kakao rakyat produktif di daerah perbatasan Poigar, menghasilkan buah kakao berkualitas sedang untuk industri domestik.'
    ],
    58 => [
        'nama_perkebunan' => 'Perkebunan Kopi Rakyat Passi',
        'jenis_komoditas' => 'Kopi',
        'luas_area' => 14.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2016,
        'varietas' => 'Robusta Sulut',
        'pemilik_nama' => 'Kelompok Tani Passi Highland',
        'pemilik_kontak' => '085266224411',
        'pemilik_email' => 'keltan.passi@gmail.com',
        'deskripsi' => 'Perkebunan kopi Robusta rakyat di perbukitan Passi Timur yang menghasilkan biji kopi bernuansa cokelat dan tebal (body).'
    ],
    59 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Sangtombolang',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 42.00,
        'status_lahan' => 'rehabilitasi',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2005,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Sangtombolang Jaya',
        'pemilik_kontak' => '081299335566',
        'pemilik_email' => 'keltan.sangtombolang@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat di lereng pesisir Sangtombolang yang sedang mendapatkan intervensi rehabilitasi tanah.'
    ],
    60 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Dumoga',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 28.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2010,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Dumoga Makmur',
        'pemilik_kontak' => '082188114422',
        'pemilik_email' => 'keltan.dumoga@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di kawasan subur Dumoga, memanfaatkan tanah aluvial yang sangat kaya nutrisi.'
    ],

    // === BOLAANG MONGONDOW SELATAN ===
    61 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Pinolosian',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 55.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2009,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Pinolosian Bersaudara',
        'pemilik_kontak' => '081288225577',
        'pemilik_email' => 'keltan.pinolosian@gmail.com',
        'deskripsi' => 'Perkebunan kelapa rakyat pantai Pinolosian dengan tanaman kelapa yang rapi dan terawat secara swadaya.'
    ],
    62 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Bolaang Uki',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 21.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Pala Siau',
        'pemilik_nama' => 'Kelompok Tani Bolaang Uki Jaya',
        'pemilik_kontak' => '085344331122',
        'pemilik_email' => 'keltan.bolaanguki@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Bolaang Uki yang menyuplai pasar rempah regional.'
    ],
    63 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Helumo',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 17.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2014,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Helumo Lestari',
        'pemilik_kontak' => '081299338877',
        'pemilik_email' => 'keltan.helumo@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di kecamatan Helumo yang diandalkan saat musim panen cengkeh tahunan.'
    ],
    64 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Posigadan',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 19.80,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Forastero',
        'pemilik_nama' => 'Kelompok Tani Posigadan Sejahtera',
        'pemilik_kontak' => '082177443311',
        'pemilik_email' => 'keltan.posigadan@gmail.com',
        'deskripsi' => 'Perkebunan kakao rakyat di Posigadan, menjadi mata pencaharian alternatif yang berkembang pesat.'
    ],
    65 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Tomini',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 26.50,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2010,
        'varietas' => 'Kelapa Hibrida',
        'pemilik_nama' => 'Kelompok Tani Tomini Makmur',
        'pemilik_kontak' => '081244332211',
        'pemilik_email' => 'keltan.tomini@gmail.com',
        'deskripsi' => 'Kawasan kelapa rakyat di sekitar pesisir Tomini Bolsel yang memiliki produktivitas tinggi.'
    ],

    // === BOLAANG MONGONDOW TIMUR ===
    66 => [
        'nama_perkebunan' => 'Perkebunan Cengkeh Rakyat Tutuyan',
        'jenis_komoditas' => 'Cengkeh',
        'luas_area' => 24.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2013,
        'varietas' => 'Zanzibar',
        'pemilik_nama' => 'Kelompok Tani Tutuyan Mandiri',
        'pemilik_kontak' => '081233445588',
        'pemilik_email' => 'keltan.tutuyan@gmail.com',
        'deskripsi' => 'Perkebunan cengkeh rakyat di Tutuyan yang menjadi salah satu pemasok utama cengkeh kering di Boltim.'
    ],
    67 => [
        'nama_perkebunan' => 'Perkebunan Kopi Rakyat Modayag',
        'jenis_komoditas' => 'Kopi',
        'luas_area' => 38.00,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2011,
        'varietas' => 'Arabika Modoinding',
        'pemilik_nama' => 'Koperasi Tani Modayag Coffee',
        'pemilik_kontak' => '081399885522',
        'pemilik_email' => 'koptan.modayag@gmail.com',
        'deskripsi' => 'Kawasan perkebunan kopi Arabika di dataran tinggi Modayag (900 mdpl) yang terkenal dengan kopi aromatik khas Boltim.'
    ],
    68 => [
        'nama_perkebunan' => 'Perkebunan Pala Rakyat Kotabunan',
        'jenis_komoditas' => 'Pala',
        'luas_area' => 15.60,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2015,
        'varietas' => 'Pala Banda',
        'pemilik_nama' => 'Kelompok Tani Kotabunan Subur',
        'pemilik_kontak' => '082155667799',
        'pemilik_email' => 'keltan.kotabunan@gmail.com',
        'deskripsi' => 'Perkebunan pala rakyat di perbukitan Kotabunan yang dirawat intensif dengan metode pemupukan organik.'
    ],
    69 => [
        'nama_perkebunan' => 'Perkebunan Kakao Rakyat Nuangan',
        'jenis_komoditas' => 'Kakao',
        'luas_area' => 22.40,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2012,
        'varietas' => 'Criollo',
        'pemilik_nama' => 'Kelompok Tani Nuangan Indah',
        'pemilik_kontak' => '081288991122',
        'pemilik_email' => 'keltan.nuangan@gmail.com',
        'deskripsi' => 'Perkebunan kakao rakyat di wilayah Nuangan dengan sistem tumpang sari kelapa dan pisang.'
    ],
    70 => [
        'nama_perkebunan' => 'Perkebunan Kelapa Rakyat Mooat',
        'jenis_komoditas' => 'Kelapa Dalam',
        'luas_area' => 18.20,
        'status_lahan' => 'aktif',
        'kepemilikan' => 'petani',
        'tahun_tanam' => 2008,
        'varietas' => 'Kelapa Dalam Mapanget (KDM)',
        'pemilik_nama' => 'Kelompok Tani Mooat Lestari',
        'pemilik_kontak' => '085299882211',
        'pemilik_email' => 'keltan.mooat@gmail.com',
        'deskripsi' => 'Kebun kelapa rakyat di sekitar Danau Mooat, diintegrasikan dengan pertanian sayur dataran tinggi.'
    ]
];

$updated_count = 0;

foreach ($updates as $id => $data) {
    // Mulai transaksi untuk setiap baris
    $mysqli->begin_transaction();
    try {
        $stmt = $mysqli->prepare("UPDATE perkebunan SET 
            nama_perkebunan = ?, 
            jenis_komoditas = ?, 
            luas_area = ?, 
            status_lahan = ?, 
            kepemilikan = ?, 
            tahun_tanam = ?, 
            varietas = ?, 
            pemilik_nama = ?, 
            pemilik_kontak = ?, 
            pemilik_email = ?, 
            deskripsi = ? 
            WHERE id = ?");
            
        $stmt->bind_param(
            "ssdssisssssi",
            $data['nama_perkebunan'],
            $data['jenis_komoditas'],
            $data['luas_area'],
            $data['status_lahan'],
            $data['kepemilikan'],
            $data['tahun_tanam'],
            $data['varietas'],
            $data['pemilik_nama'],
            $data['pemilik_kontak'],
            $data['pemilik_email'],
            $data['deskripsi'],
            $id
        );
        
        if ($stmt->execute()) {
            $mysqli->commit();
            $updated_count++;
            echo "✓ Updated ID {$id} -> {$data['nama_perkebunan']}\n";
        } else {
            $mysqli->rollback();
            echo "✗ Failed to update ID {$id}: " . $stmt->error . "\n";
        }
        $stmt->close();
    } catch (Exception $e) {
        $mysqli->rollback();
        echo "✗ Error updating ID {$id}: " . $e->getMessage() . "\n";
    }
}

echo "\nFinished updating. Total entries updated: {$updated_count} / " . count($updates) . "\n";
?>
