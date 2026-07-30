<?php
require __DIR__ . '/../includes/config.php';
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$public_actions = ['get_all_geojson', 'get_statistics', 'get_perkebunan_json', 'search_perkebunan', 'get_bounding_box', 'search_by_distance'];

if (!in_array($action, $public_actions)) {
    requireLogin();
}

require_once __DIR__ . '/../includes/database-mysql.php';
require_once __DIR__ . '/../includes/notification-api.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah' || $role === 'petugas') && !empty($daerah);

header('Content-Type: application/json');

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$response = ['success' => false, 'message' => 'Invalid action'];

try {
    switch ($action) {
        // ============================================================
        // PERKEBUNAN MANAGEMENT
        // ============================================================
        
        case 'add_perkebunan':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            // Handle upload foto perkebunan
            $foto_perkebunan = '';
            if (isset($_FILES['foto_perkebunan']) && $_FILES['foto_perkebunan']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../assets/perkebunan';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $ext = strtolower(pathinfo($_FILES['foto_perkebunan']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($ext, $allowed)) {
                    $foto_perkebunan = 'perkebunan_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['foto_perkebunan']['tmp_name'], $uploadDir . '/' . $foto_perkebunan)) {
                        throw new Exception('Gagal menyimpan file foto ke folder assets/perkebunan.');
                    }
                } else {
                    throw new Exception('Format file foto tidak valid. Gunakan format JPG, PNG, atau WEBP.');
                }
            } elseif (isset($_FILES['foto_perkebunan']) && $_FILES['foto_perkebunan']['error'] !== UPLOAD_ERR_NO_FILE) {
                throw new Exception('Terjadi kesalahan saat upload foto (Kode Error: ' . $_FILES['foto_perkebunan']['error'] . '). Ukuran maksimal 5MB.');
            }

            $luas_raw = str_replace(',', '.', $_POST['luas_area'] ?? '0');

            $perkebunan_data = [
                'nama_perkebunan' => $_POST['nama_perkebunan'] ?? '',
                'jenis_komoditas' => $_POST['jenis_komoditas'] ?? '',
                'luas_area' => floatval($luas_raw),
                'daerah' => $_POST['daerah'] ?? '',
                'status_lahan' => $_POST['status_lahan'] ?? 'aktif',
                'kepemilikan' => $_POST['kepemilikan'] ?? '',
                'tahun_tanam' => !empty($_POST['tahun_tanam']) ? intval($_POST['tahun_tanam']) : null,
                'varietas' => $_POST['varietas'] ?? '',
                'pemilik_nama' => $_POST['pemilik_nama'] ?? '',
                'pemilik_kontak' => $_POST['pemilik_kontak'] ?? '',
                'pemilik_email' => $_POST['pemilik_email'] ?? '',
                'deskripsi' => $_POST['deskripsi'] ?? '',
                'foto_perkebunan' => $foto_perkebunan
            ];

            if ($isRestricted) {
                $perkebunan_data['daerah'] = $daerah;
            }

            if (empty($perkebunan_data['nama_perkebunan']) || empty($perkebunan_data['jenis_komoditas']) || empty($perkebunan_data['daerah'])) {
                throw new Exception('Nama, komoditas, dan daerah perkebunan harus diisi');
            }

            $perkebunan_id = DatabaseMySQL::addPerkebunan($perkebunan_data);
            
            if (!$perkebunan_id) {
                global $mysqli;
                if ($mysqli && $mysqli->errno === 1062) {
                    throw new Exception('Nama perkebunan "' . $perkebunan_data['nama_perkebunan'] . '" sudah terdaftar di database.');
                }
                throw new Exception('Gagal menambahkan perkebunan: ' . ($mysqli ? $mysqli->error : 'unknown database error'));
            }

            // Process coordinates
            if (!empty($_POST['coordinates_json'])) {
                $coordinates = json_decode($_POST['coordinates_json'], true);
                if (is_array($coordinates) && !empty($coordinates)) {
                    foreach ($coordinates as $idx => $coord) {
                        // Use tipe from form if provided, otherwise default to pusat/batas
                        $tipe_titik = $coord['tipe'] ?? (($idx === 0) ? 'pusat' : 'batas');
                        DatabaseMySQL::addKoordinatPerkebunan(
                            $perkebunan_id,
                            $coord['lat'],
                            $coord['lng'],
                            $tipe_titik,
                            ['input_method' => 'digitasi']
                        );
                    }
                }
            }


            // Process polygon
            if (!empty($_POST['polygon_json'])) {
                $polygon_geojson = $_POST['polygon_json'];
                if ($polygon_geojson !== '' && $polygon_geojson !== '[]') {
                    DatabaseMySQL::addPolygonPerkebunan($perkebunan_id, $polygon_geojson);
                }
            }

            $response = [
                'success' => true,
                'message' => 'Perkebunan berhasil ditambahkan',
                'perkebunan_id' => $perkebunan_id,
                'redirect' => 'perkebunan-manage.php'
            ];
            break;

        case 'update_perkebunan':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id <= 0) {
                throw new Exception('ID perkebunan tidak valid');
            }

            if ($isRestricted) {
                $existing = DatabaseMySQL::getPerkebunanById($id);
                if (!$existing || ($existing['daerah'] ?? '') !== $daerah) {
                    throw new Exception('Anda tidak memiliki izin untuk mengedit perkebunan di luar wilayah Anda.');
                }
            }

            // Handle upload foto perkebunan (jika ada file baru)
            $foto_perkebunan = null;
            if (isset($_FILES['foto_perkebunan']) && $_FILES['foto_perkebunan']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../assets/perkebunan';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $ext = strtolower(pathinfo($_FILES['foto_perkebunan']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($ext, $allowed)) {
                    $foto_perkebunan = 'perkebunan_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['foto_perkebunan']['tmp_name'], $uploadDir . '/' . $foto_perkebunan)) {
                        throw new Exception('Gagal menyimpan file foto ke folder assets/perkebunan.');
                    }
                } else {
                    throw new Exception('Format file foto tidak valid. Gunakan format JPG, PNG, atau WEBP.');
                }
            } elseif (isset($_FILES['foto_perkebunan']) && $_FILES['foto_perkebunan']['error'] !== UPLOAD_ERR_NO_FILE) {
                throw new Exception('Terjadi kesalahan saat upload foto (Kode Error: ' . $_FILES['foto_perkebunan']['error'] . '). Ukuran maksimal 5MB.');
            }

            $luas_raw = str_replace(',', '.', $_POST['luas_area'] ?? '0');

            $perkebunan_data = [
                'nama_perkebunan' => $_POST['nama_perkebunan'] ?? '',
                'jenis_komoditas' => $_POST['jenis_komoditas'] ?? '',
                'luas_area' => floatval($luas_raw),
                'daerah' => $_POST['daerah'] ?? '',
                'status_lahan' => $_POST['status_lahan'] ?? 'aktif',
                'kepemilikan' => $_POST['kepemilikan'] ?? '',
                'tahun_tanam' => !empty($_POST['tahun_tanam']) ? intval($_POST['tahun_tanam']) : null,
                'varietas' => $_POST['varietas'] ?? '',
                'pemilik_nama' => $_POST['pemilik_nama'] ?? '',
                'pemilik_kontak' => $_POST['pemilik_kontak'] ?? '',
                'pemilik_email' => $_POST['pemilik_email'] ?? '',
                'deskripsi' => $_POST['deskripsi'] ?? ''
            ];

            if ($foto_perkebunan !== null) {
                $perkebunan_data['foto_perkebunan'] = $foto_perkebunan;
            }

            if ($isRestricted) {
                $perkebunan_data['daerah'] = $daerah;
            }

            if (DatabaseMySQL::updatePerkebunan($id, $perkebunan_data)) {
                // Process new coordinates if submitted
                if (!empty($_POST['coordinates_json'])) {
                    $coordinates = json_decode($_POST['coordinates_json'], true);
                    if (is_array($coordinates) && !empty($coordinates)) {
                        // Hapus koordinat lama terlebih dahulu hanya jika ada koordinat baru
                        DatabaseMySQL::deleteKoordinatPerkebunan($id);
                        
                        foreach ($coordinates as $idx => $coord) {
                            if (isset($coord['lat']) && isset($coord['lng']) && $coord['lat'] != 0) {
                                $tipe_titik = $coord['tipe'] ?? (($idx === 0) ? 'pusat' : 'batas');
                                DatabaseMySQL::addKoordinatPerkebunan(
                                    $id,
                                    $coord['lat'],
                                    $coord['lng'],
                                    $tipe_titik,
                                    ['input_method' => 'digitasi']
                                );
                            }
                        }
                    }
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Perkebunan berhasil diperbarui',
                    'redirect' => 'perkebunan-manage.php'
                ];
            } else {
                global $mysqli;
                if ($mysqli && $mysqli->errno === 1062) {
                    throw new Exception('Nama perkebunan "' . $perkebunan_data['nama_perkebunan'] . '" sudah terdaftar di database.');
                }
                throw new Exception('Gagal memperbarui perkebunan: ' . ($mysqli ? $mysqli->error : 'unknown database error'));
            }
            break;

        case 'delete_perkebunan':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id <= 0) {
                throw new Exception('ID perkebunan tidak valid');
            }

            if ($isRestricted) {
                $existing = DatabaseMySQL::getPerkebunanById($id);
                if (!$existing || ($existing['daerah'] ?? '') !== $daerah) {
                    throw new Exception('Anda tidak memiliki izin untuk menghapus perkebunan di luar wilayah Anda.');
                }
            }

            if (DatabaseMySQL::deletePerkebunan($id)) {
                $response = [
                    'success' => true,
                    'message' => 'Perkebunan berhasil dihapus'
                ];
            } else {
                throw new Exception('Gagal menghapus perkebunan');
            }
            break;

        // ============================================================
        // OBSERVASI LAPANGAN
        // ============================================================
        
        case 'add_observasi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $observasi_data = [
                'perkebunan_id' => intval($_POST['perkebunan_id'] ?? 0),
                'latitude' => floatval($_POST['latitude'] ?? 0),
                'longitude' => floatval($_POST['longitude'] ?? 0),
                'tanggal_observasi' => $_POST['tanggal_observasi'] ?? date('Y-m-d'),
                'jam_observasi' => $_POST['jam_observasi'] ?? null,
                'tipe_observasi' => $_POST['tipe_observasi'] ?? 'kondisi_tanaman',
                'deskripsi' => $_POST['deskripsi'] ?? '',
                'tingkat_keparahan' => $_POST['tingkat_keparahan'] ?? null,
                'rekomendasi' => $_POST['rekomendasi'] ?? null,
                'foto' => $_POST['foto'] ?? null,
                'petugas_nama' => $_POST['petugas_nama'] ?? null,
                'petugas_kontak' => $_POST['petugas_kontak'] ?? null,
                'petugas_id' => isset($_POST['petugas_id']) && intval($_POST['petugas_id']) > 0 ? intval($_POST['petugas_id']) : null
            ];

            // Decode foto jika berupa data Base64 dari kamera
            if (!empty($_POST['foto']) && strpos($_POST['foto'], 'data:image/') === 0) {
                $base64Data = $_POST['foto'];
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
                    $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
                    $type = strtolower($type[1]);
                    if (in_array($type, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $decodedData = base64_decode($base64Data);
                        if ($decodedData !== false) {
                            $filename = 'obs_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $type;
                            $uploadDir = __DIR__ . '/../assets/observasi';
                            if (!file_exists($uploadDir)) {
                                @mkdir($uploadDir, 0777, true);
                            }
                            if (file_put_contents($uploadDir . '/' . $filename, $decodedData)) {
                                $observasi_data['foto'] = $filename;
                            }
                        }
                    }
                }
            }

            if ($observasi_data['perkebunan_id'] <= 0 || empty($observasi_data['deskripsi'])) {
                throw new Exception('Data observasi tidak lengkap');
            }

            // Jika penginput adalah Admin (Provinsi / Daerah) dan petugas_id tidak diisi, cari otomatis petugas di daerah tersebut
            if ($role !== 'petugas' && empty($observasi_data['petugas_id'])) {
                $pkb_auto = DatabaseMySQL::getPerkebunanById($observasi_data['perkebunan_id']);
                if ($pkb_auto && !empty($pkb_auto['daerah'])) {
                    $ptg_auto = DatabaseMySQL::getPetugasByDaerah($pkb_auto['daerah']);
                    if (!empty($ptg_auto)) {
                        $observasi_data['petugas_id'] = intval($ptg_auto[0]['id']);
                        $observasi_data['petugas_nama'] = $ptg_auto[0]['nama_lengkap'] ?: $ptg_auto[0]['username'];
                    }
                }
            }

            $observasi_id = DatabaseMySQL::addObservasiLapangan(
                $observasi_data['perkebunan_id'],
                $observasi_data
            );

            if ($observasi_id) {
                $api_status_msg = '';
                // Kirim notifikasi WhatsApp ke Petugas saat Admin (Provinsi / Daerah) membuat pelaporan / penugasan
                if ($role !== 'petugas' && !empty($observasi_data['petugas_id'])) {
                    $pkb = DatabaseMySQL::getPerkebunanById($observasi_data['perkebunan_id']);
                    $observasi_data['nama_perkebunan'] = $pkb['nama_perkebunan'] ?? 'Perkebunan';
                    $observasi_data['daerah'] = $pkb['daerah'] ?? 'Sulawesi Utara';
                    
                    $api_res = NotificationAPI::sendNotificationToPetugas($observasi_data['petugas_id'], $observasi_data);
                    if (isset($api_res['message'])) {
                        $api_status_msg = ' [' . $api_res['message'] . ']';
                    }
                }

                $response = [
                    'success' => true,
                    'message' => 'Laporan observasi berhasil dikirim!' . $api_status_msg,
                    'observasi_id' => $observasi_id
                ];
            } else {
                throw new Exception('Gagal menambahkan observasi');
            }
            break;

        case 'edit_observasi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $obs_id = intval($_POST['id'] ?? 0);
            if ($obs_id <= 0) {
                throw new Exception('ID laporan tidak valid');
            }

            $existing = DatabaseMySQL::getObservasiById($obs_id);
            if (!$existing) {
                throw new Exception('Laporan tidak ditemukan');
            }

            // Syarat: Laporan belum diterima oleh petugas (status harus 'baru')
            if ($existing['status'] !== 'baru') {
                throw new Exception('Laporan tidak dapat diedit karena sudah diproses atau diselesaikan oleh petugas.');
            }

            $observasi_data = [
                'tipe_observasi' => $_POST['tipe_observasi'] ?? 'kondisi_tanaman',
                'deskripsi' => $_POST['deskripsi'] ?? '',
                'tingkat_keparahan' => $_POST['tingkat_keparahan'] ?? null,
                'rekomendasi' => $_POST['rekomendasi'] ?? null,
                'petugas_id' => isset($_POST['petugas_id']) && intval($_POST['petugas_id']) > 0 ? intval($_POST['petugas_id']) : null,
                'petugas_nama' => $_POST['petugas_nama'] ?? null,
                'petugas_kontak' => $_POST['petugas_kontak'] ?? null
            ];

            if (empty($observasi_data['deskripsi'])) {
                throw new Exception('Deskripsi observasi tidak boleh kosong');
            }

            // Check if restricted region
            if ($isRestricted) {
                $existing_pkb = DatabaseMySQL::getPerkebunanById($existing['perkebunan_id']);
                if (!$existing_pkb || ($existing_pkb['daerah'] ?? '') !== $daerah) {
                    throw new Exception('Anda tidak memiliki izin untuk mengedit observasi di wilayah ini.');
                }
            }

            if (DatabaseMySQL::updateObservasi($obs_id, $observasi_data)) {
                $response = [
                    'success' => true,
                    'message' => 'Laporan observasi berhasil diperbarui.'
                ];
            } else {
                throw new Exception('Gagal memperbarui laporan observasi');
            }
            break;

        // ============================================================
        // ACTION: TERIMA LAPORAN KENDALA (STATUS BARU -> DIKERJAKAN)
        // ============================================================
        case 'accept_observasi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method');
            $obs_id = intval($_POST['id'] ?? 0);
            if ($obs_id <= 0) throw new Exception('ID laporan tidak valid');
            $current_petugas_id = intval($userInfo['id'] ?? 0);
            // Pastikan observasi ini memang diassign ke petugas yang login
            $obs = DatabaseMySQL::getObservasiById($obs_id);
            if (!$obs) throw new Exception('Laporan tidak ditemukan');
            if ($role === 'petugas' && intval($obs['petugas_id']) !== $current_petugas_id) {
                throw new Exception('Anda tidak berwenang menerima laporan ini');
            }
            $result = DatabaseMySQL::acceptObservasi($obs_id, $current_petugas_id ?: null);
            if ($result) {
                $response = ['success' => true, 'message' => 'Laporan berhasil diterima. Status diubah menjadi dikerjakan.'];
            } else {
                throw new Exception('Gagal menerima laporan. Pastikan status laporan masih "baru".');
            }
            break;

        case 'delete_observasi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method');
            $obs_id = intval($_POST['id'] ?? 0);
            if ($obs_id <= 0) throw new Exception('ID laporan tidak valid');
            
            $obs = DatabaseMySQL::getObservasiById($obs_id);
            if (!$obs) throw new Exception('Laporan tidak ditemukan');
            
            // Perbolehkan petugas yang bersangkutan ATAU admin untuk menghapus
            $current_user_id = intval($userInfo['id'] ?? 0);
            if ($role === 'petugas' && intval($obs['petugas_id']) !== $current_user_id) {
                throw new Exception('Anda tidak berwenang menghapus laporan ini');
            }
            
            $result = DatabaseMySQL::deleteObservasi($obs_id);
            if ($result) {
                $response = ['success' => true, 'message' => 'Laporan berhasil dihapus.'];
            } else {
                throw new Exception('Gagal menghapus laporan.');
            }
            break;

        // ============================================================
        // ACTION: TAMBAH KENDALA DARI FORM PERKEBUNAN
        // ============================================================
        case 'add_kendala_perkebunan':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method');
            if ($role === 'petugas') throw new Exception('Anda tidak memiliki izin untuk menambah laporan kendala');
            $perkebunan_id = intval($_POST['perkebunan_id'] ?? 0);
            if ($perkebunan_id <= 0) throw new Exception('ID perkebunan tidak valid');
            // Validasi perkebunan ada
            $pkb = DatabaseMySQL::getPerkebunanById($perkebunan_id);
            if (!$pkb) throw new Exception('Perkebunan tidak ditemukan');
            if (empty(trim($_POST['deskripsi'] ?? ''))) throw new Exception('Deskripsi kendala harus diisi');
            // Cari nama petugas jika ada petugas_id
            $petugas_nama = '';
            if (!empty($_POST['petugas_id'])) {
                $pet = DatabaseMySQL::getUserById(intval($_POST['petugas_id']));
                if ($pet) $petugas_nama = $pet['nama_lengkap'] ?? $pet['username'];
            }
            $kendala_data = [
                'tipe_observasi'     => $_POST['tipe_observasi'] ?? 'kendala',
                'deskripsi'          => trim($_POST['deskripsi']),
                'tingkat_keparahan'  => $_POST['tingkat_keparahan'] ?? 'sedang',
                'rekomendasi'        => trim($_POST['rekomendasi'] ?? ''),
                'petugas_id'         => !empty($_POST['petugas_id']) ? intval($_POST['petugas_id']) : null,
                'petugas_nama'       => $petugas_nama,
            ];
            $new_id = DatabaseMySQL::addKendalaPerkebunan($perkebunan_id, $kendala_data);
            // Jika petugas_id tidak diisi, cari petugas yang bertugas di daerah tersebut
            if (empty($kendala_data['petugas_id']) && !empty($pkb['daerah'])) {
                $ptg_auto = DatabaseMySQL::getPetugasByDaerah($pkb['daerah']);
                if (!empty($ptg_auto)) {
                    $kendala_data['petugas_id'] = intval($ptg_auto[0]['id']);
                    $kendala_data['petugas_nama'] = $ptg_auto[0]['nama_lengkap'] ?: $ptg_auto[0]['username'];
                }
            }

            $new_id = DatabaseMySQL::addKendalaPerkebunan($perkebunan_id, $kendala_data);
            if ($new_id) {
                $api_status_msg = '';
                // Kirim notifikasi WhatsApp ke petugas jika Admin menambah kendala / penugasan
                if (!empty($kendala_data['petugas_id'])) {
                    $kendala_data['nama_perkebunan'] = $pkb['nama_perkebunan'] ?? 'Perkebunan';
                    $kendala_data['daerah'] = $pkb['daerah'] ?? 'Sulawesi Utara';
                    
                    $api_res = NotificationAPI::sendNotificationToPetugas($kendala_data['petugas_id'], $kendala_data);
                    if (isset($api_res['message'])) {
                        $api_status_msg = ' [' . $api_res['message'] . ']';
                    }
                }

                $response = [
                    'success' => true, 
                    'message' => 'Laporan kendala berhasil ditambahkan.' . $api_status_msg, 
                    'kendala_id' => $new_id
                ];
            } else {
                throw new Exception('Gagal menyimpan laporan kendala');
            }
            break;

        // ============================================================
        // ACTION: SELESAIKAN LAPORAN DENGAN DETAIL (enhanced)
        // ============================================================
        case 'complete_observasi_detail':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method');
            $obs_id = intval($_POST['id'] ?? 0);
            if ($obs_id <= 0) throw new Exception('ID laporan tidak valid');
            $current_petugas_id = intval($userInfo['id'] ?? 0);
            $obs = DatabaseMySQL::getObservasiById($obs_id);
            if (!$obs) throw new Exception('Laporan tidak ditemukan');
            if ($role === 'petugas' && intval($obs['petugas_id']) !== $current_petugas_id) {
                throw new Exception('Anda tidak berwenang menyelesaikan laporan ini');
            }
            if (empty(trim($_POST['keterangan_selesai'] ?? ''))) {
                throw new Exception('Keterangan penyelesaian harus diisi');
            }
            
            // Proses upload foto real-time (base64 dari canvas)
            $foto_penyelesaian = '';
            if (!empty($_POST['foto_penyelesaian'])) {
                $base64Data = $_POST['foto_penyelesaian'];
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
                    $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
                    $type = strtolower($type[1]);
                    if (!in_array($type, ['jpg', 'jpeg', 'png', 'webp'])) {
                        throw new Exception('Format foto tidak didukung');
                    }
                    $base64Data = base64_decode($base64Data);
                    if ($base64Data === false) {
                        throw new Exception('Terjadi kesalahan saat memproses data foto.');
                    }
                    $filename = 'penyelesaian_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $type;
                    $uploadDir = __DIR__ . '/../assets/observasi';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    if (file_put_contents($uploadDir . '/' . $filename, $base64Data)) {
                        $foto_penyelesaian = $filename;
                    } else {
                        throw new Exception('Gagal menyimpan foto ke server.');
                    }
                } else {
                    $foto_penyelesaian = $_POST['foto_penyelesaian'];
                }
            }
            
            $detail_data = [
                'tanggal_selesai'    => $_POST['tanggal_selesai'] ?? date('Y-m-d'),
                'keterangan_selesai' => trim($_POST['keterangan_selesai']),
                'jenis_tindakan'     => trim($_POST['jenis_tindakan'] ?? ''),
                'kondisi_akhir'      => $_POST['kondisi_akhir'] ?? 'baik',
                'foto_penyelesaian'  => $foto_penyelesaian,
            ];
            if (DatabaseMySQL::completeObservasiDetail($obs_id, $detail_data)) {
                $response = ['success' => true, 'message' => 'Laporan penyelesaian berhasil dikirim!'];
            } else {
                throw new Exception('Gagal menyimpan laporan penyelesaian');
            }
            break;

        case 'complete_observasi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $tanggal_selesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
            $keterangan_selesai = trim($_POST['keterangan_selesai'] ?? '');

            if ($id <= 0 || empty($keterangan_selesai)) {
                throw new Exception('Laporan penyelesaian perbaikan harus diisi.');
            }

            // Jika role petugas, pastikan tugas ini ditugaskan kepadanya
            if ($role === 'petugas') {
                $obs = DatabaseMySQL::getObservasiById($id);
                if (!$obs || intval($obs['petugas_id'] ?? 0) !== intval($userInfo['id'] ?? 0)) {
                    throw new Exception('Anda tidak memiliki izin untuk menyelesaikan tugas ini.');
                }
            }

            if (DatabaseMySQL::completeObservasi($id, $tanggal_selesai, $keterangan_selesai)) {
                $response = [
                    'success' => true,
                    'message' => 'Tugas berhasil diselesaikan!'
                ];
            } else {
                throw new Exception('Gagal memperbarui status tugas.');
            }
            break;

        case 'update_bantuan_status':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            $bantuan_id = intval($_POST['id'] ?? 0);
            $status = $_POST['status_penyaluran'] ?? '';
            
            if ($bantuan_id <= 0 || !in_array($status, ['direncanakan', 'dikirim', 'diterima'])) {
                throw new Exception('Data tidak valid');
            }
            
            if ($isRestricted) {
                $bantuan = null;
                if (USE_MYSQL) {
                    $b_q = "SELECT db.*, p.daerah FROM distribusi_bantuan db JOIN perkebunan p ON db.perkebunan_id = p.id WHERE db.id = $bantuan_id";
                    $b_res = $mysqli->query($b_q);
                    if ($b_res && $b_res->num_rows > 0) {
                        $bantuan = $b_res->fetch_assoc();
                    }
                } else {
                    if (isset($_SESSION['distribusi_bantuan_session'])) {
                        foreach ($_SESSION['distribusi_bantuan_session'] as $b) {
                            if (intval($b['id']) === $bantuan_id) {
                                $bantuan = $b;
                                $dummy_perkebunans = [
                                    1 => 'Minahasa Utara',
                                    2 => 'Minahasa Tenggara',
                                    3 => 'Kepulauan Sangihe'
                                ];
                                $bantuan['daerah'] = $dummy_perkebunans[intval($b['perkebunan_id'])] ?? '';
                                break;
                            }
                        }
                    }
                }
                
                if (!$bantuan || ($bantuan['daerah'] ?? '') !== $daerah) {
                    throw new Exception('Anda tidak memiliki izin untuk mengupdate status bantuan di wilayah lain.');
                }
            }
            
            if (DatabaseMySQL::updateStatusDistribusiBantuan($bantuan_id, $status)) {
                $response = [
                    'success' => true,
                    'message' => 'Status bantuan berhasil diubah menjadi ' . $status
                ];
            } else {
                throw new Exception('Gagal mengupdate status bantuan');
            }
            break;

        // ============================================================
        // API ENDPOINTS FOR AJAX/GEOJSON
        // ============================================================
        
        case 'get_perkebunan_json':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if ($id > 0) {
                $perkebunan = DatabaseMySQL::getPerkebunanById($id);
                $koordinat = DatabaseMySQL::getKoordinatPerkebunan($id);
                $polygon = DatabaseMySQL::getPolygonByPerkebunan($id);
                $observasi = DatabaseMySQL::getObservasiLapangan($id, 20);

                $response = [
                    'success' => true,
                    'data' => [
                        'perkebunan' => $perkebunan,
                        'koordinat' => $koordinat,
                        'polygon' => $polygon ? json_decode($polygon['polygon_geojson'], true) : null,
                        'observasi' => $observasi
                    ]
                ];
            }
            break;

        case 'get_all_geojson':
            $koordinat_geojson = DatabaseMySQL::getAllKoordinatGeoJSON();
            $polygon_geojson = DatabaseMySQL::getAllPolygonGeoJSON();
            $observasi_geojson = DatabaseMySQL::getObservasiGeoJSON();

            if ($isRestricted) {
                // Filter koordinat
                $koordinat_geojson['features'] = array_values(array_filter($koordinat_geojson['features'], function($f) use ($daerah) {
                    return strcasecmp($f['properties']['daerah'] ?? '', $daerah) === 0;
                }));

                // Filter polygon
                $polygon_geojson['features'] = array_values(array_filter($polygon_geojson['features'], function($f) use ($daerah) {
                    return strcasecmp($f['properties']['daerah'] ?? '', $daerah) === 0;
                }));

                // Filter observasi
                $observasi_geojson['features'] = array_values(array_filter($observasi_geojson['features'], function($f) use ($daerah) {
                    return strcasecmp($f['properties']['daerah'] ?? '', $daerah) === 0;
                }));
            }

            $response = [
                'success' => true,
                'data' => [
                    'koordinat' => $koordinat_geojson,
                    'polygon' => $polygon_geojson,
                    'observasi' => $observasi_geojson
                ]
            ];
            break;

        case 'get_statistics':
            $stats = $isRestricted ? DatabaseMySQL::getStatistikPerkebunanForDaerah($daerah) : DatabaseMySQL::getStatistikPerkebunan();
            $response = [
                'success' => true,
                'data' => $stats
            ];
            break;

        case 'search_perkebunan':
            $query = isset($_GET['q']) ? trim($_GET['q']) : '';
            $komoditas = isset($_GET['komoditas']) ? $_GET['komoditas'] : null;
            $status = isset($_GET['status']) ? $_GET['status'] : null;
            $kepemilikan = isset($_GET['kepemilikan']) ? $_GET['kepemilikan'] : null;

            $perkebunan_list = DatabaseMySQL::getAllPerkebunan();

            if ($isRestricted) {
                $perkebunan_list = array_values(array_filter($perkebunan_list, function($p) use ($daerah) {
                    return strcasecmp($p['daerah'] ?? '', $daerah) === 0;
                }));
            }

            if ($query) {
                $perkebunan_list = array_filter($perkebunan_list, function($p) use ($query) {
                    return stripos($p['nama_perkebunan'], $query) !== false || 
                           stripos($p['jenis_komoditas'], $query) !== false;
                });
            }

            if ($komoditas) {
                $perkebunan_list = array_filter($perkebunan_list, function($p) use ($komoditas) {
                    return $p['jenis_komoditas'] === $komoditas;
                });
            }

            if ($status) {
                $perkebunan_list = array_filter($perkebunan_list, function($p) use ($status) {
                    return $p['status_lahan'] === $status;
                });
            }

            if ($kepemilikan) {
                $perkebunan_list = array_filter($perkebunan_list, function($p) use ($kepemilikan) {
                    return strcasecmp($p['kepemilikan'] ?? '', $kepemilikan) === 0;
                });
            }

            $response = [
                'success' => true,
                'data' => array_values($perkebunan_list)
            ];
            break;

        case 'get_bounding_box':
            $minLat = isset($_GET['minLat']) ? floatval($_GET['minLat']) : 0;
            $minLng = isset($_GET['minLng']) ? floatval($_GET['minLng']) : 0;
            $maxLat = isset($_GET['maxLat']) ? floatval($_GET['maxLat']) : 0;
            $maxLng = isset($_GET['maxLng']) ? floatval($_GET['maxLng']) : 0;

            if ($minLat && $minLng && $maxLat && $maxLng) {
                $perkebunan = DatabaseMySQL::getPerkebunanInBoundingBox($minLat, $minLng, $maxLat, $maxLng);
                $response = [
                    'success' => true,
                    'data' => $perkebunan
                ];
            }
            break;

        case 'search_by_distance':
            $latitude = isset($_GET['lat']) ? floatval($_GET['lat']) : 0;
            $longitude = isset($_GET['lng']) ? floatval($_GET['lng']) : 0;
            $radius = isset($_GET['radius']) ? floatval($_GET['radius']) : 5;

            if ($latitude && $longitude) {
                $perkebunan = DatabaseMySQL::searchPerkebunanByDistance($latitude, $longitude, $radius);
                $response = [
                    'success' => true,
                    'data' => $perkebunan
                ];
            }
            break;

        default:
            $response = ['success' => false, 'message' => 'Action tidak dikenali: ' . $action];
    }

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Jika bukan AJAX request dan ada redirect, lakukan redirect
if (isset($response['redirect']) && !isset($_GET['json'])) {
    $message = $response['message'] ?? '';
    $message_type = $response['success'] ? 'success' : 'error';
    
    // Store message in session atau URL params
    header('Location: ' . $response['redirect'] . '?msg=' . urlencode($message) . '&type=' . urlencode($message_type));
    exit;
}

echo json_encode($response);
?>
