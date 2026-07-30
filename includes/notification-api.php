<?php
/**
 * Helper class to send WhatsApp notifications via Fonnte API Gateway.
 * Terpisah secara rapi menjadi 2 Kategori Notifikasi:
 * 1. Kategori Notifikasi Petugas Lapangan (Penugasan & Observasi)
 * 2. Kategori Notifikasi Pengaduan Masyarakat (Konfirmasi Pelapor, Admin, & Update Status)
 */
class NotificationAPI {

    // =========================================================================
    // KATEGORI 1: NOTIFIKASI PETUGAS LAPANGAN (PETUGAS DISBUN)
    // =========================================================================

    /**
     * Kirim notifikasi penugasan observasi/kendala baru ke Petugas Lapangan via WA.
     */
    public static function sendNotificationToPetugas($petugas_id, $laporan_data) {
        if (!defined('NOTIFICATION_API') || !NOTIFICATION_API['enabled']) {
            return [
                'success' => false,
                'message' => 'Notifikasi dinonaktifkan di konfigurasi.'
            ];
        }

        $petugas_id = intval($petugas_id);
        if ($petugas_id <= 0) {
            return [
                'success' => false,
                'message' => 'ID Petugas tidak valid.'
            ];
        }

        // Ambil data petugas dari DB
        require_once __DIR__ . '/database-mysql.php';
        $pet = DatabaseMySQL::getUserById($petugas_id);
        if (!$pet) {
            return [
                'success' => false,
                'message' => 'Petugas tidak ditemukan di database.'
            ];
        }

        // Ambil nomor HP petugas
        $target_raw = $pet['no_hp'] ?? '';
        $target = preg_replace('/[^0-9]/', '', $target_raw);

        // Jika nomor HP petugas belum diisi di DB, gunakan fallback ke default_target agar WA tetap terkirim
        if (empty($target)) {
            $target = preg_replace('/[^0-9]/', '', NOTIFICATION_API['default_target'] ?? '081244440004');
            self::writeLog('[PETUGAS-WA] INFORMASI: Nomor HP petugas ID=' . $petugas_id . ' (' . ($pet['nama_lengkap'] ?: $pet['username']) . ') belum diisi. Menggunakan nomor default: ' . $target);
        }

        $nama_petugas = $pet['nama_lengkap'] ?: $pet['username'];
        $daerah_petugas = $pet['daerah'] ?? 'Sulawesi Utara';
        $nama_perkebunan = $laporan_data['nama_perkebunan'] ?? 'Perkebunan';
        $daerah = $laporan_data['daerah'] ?? $daerah_petugas;
        $tipe = $laporan_data['tipe_observasi'] ?? 'kendala';
        $deskripsi = $laporan_data['deskripsi'] ?? '-';
        $keparahan = $laporan_data['tingkat_keparahan'] ?? 'sedang';
        $rekomendasi = $laporan_data['rekomendasi'] ?? 'Mohon segera lakukan peninjauan ke lokasi perkebunan.';

        $tipe_label = self::getTipeLabel($tipe);
        $keparahan_badge = self::getKeparahanEmoji($keparahan) . ' ' . strtoupper($keparahan);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $login_url = $protocol . "://" . $host . "/disbun/login.php";

        // Catat log sebelum kirim
        self::writeLog('[PETUGAS-WA] KIRIM ke Petugas: ' . $nama_petugas . ' | WA: ' . $target . ' | Wilayah: ' . $daerah_petugas);

        $message = "🔔 *NOTIFIKASI TUGAS PETUGAS LAPANGAN DISBUN* 🔔\n\n";
        $message .= "Yth. *" . $nama_petugas . "* — Petugas Lapangan " . $daerah_petugas . ",\n\n";
        $message .= "Anda mendapatkan penugasan lapangan baru dari Dinas Perkebunan Sulawesi Utara:\n\n";
        $message .= "📍 *Perkebunan Sasaran:* " . $nama_perkebunan . "\n";
        $message .= "🗺️ *Wilayah:* " . $daerah . "\n";
        $message .= "⚠️ *Jenis Kendala:* " . $tipe_label . "\n";
        $message .= "🚨 *Tingkat Keparahan:* " . $keparahan_badge . "\n";
        $message .= "📝 *Uraian Laporan:* " . $deskripsi . "\n";
        $message .= "💡 *Instruksi Tindakan:* " . $rekomendasi . "\n\n";
        $message .= "Login ke dashboard Anda untuk melihat detail tugas & mengunggah bukti tindakan:\n";
        $message .= $login_url . "\n\n";
        $message .= "⏰ _Sistem Dinas Perkebunan Provinsi Sulawesi Utara._";

        return self::sendWhatsAppMessageToPetugas($target, $message);
    }

    // =========================================================================
    // KATEGORI 2: NOTIFIKASI PENGADUAN MASYARAKAT
    // =========================================================================

    /**
     * Kirim notifikasi konfirmasi penerimaan pengaduan baru ke PELAPOR (Masyarakat).
     */
    public static function sendNotifikasiPengaduanBaruKePelapor($pengaduan_data) {
        $target = preg_replace('/[^0-9]/', '', $pengaduan_data['no_hp'] ?? '');
        if (empty($target)) {
            return [
                'success' => false,
                'message' => 'Nomor HP pelapor tidak tersedia.'
            ];
        }

        $nama = $pengaduan_data['nama'] ?? 'Masyarakat';
        $subjek = $pengaduan_data['subjek'] ?? '-';
        $daerah = $pengaduan_data['daerah'] ?? 'Sulawesi Utara';
        $ticket = $pengaduan_data['kode_tiket'] ?? sprintf("TKT-%05d", $pengaduan_data['id'] ?? 0);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $track_url = $protocol . "://" . $host . "/disbun/pengaduan.php?ticket=" . urlencode($ticket);

        $message = "📢 *KONFIRMASI PENGADUAN DISBUN SULUT* 📢\n\n";
        $message .= "Halo *" . $nama . "*,\n";
        $message .= "Terima kasih telah menyampaikan pengaduan/aspirasi Anda kepada Dinas Perkebunan Provinsi Sulawesi Utara.\n\n";
        $message .= "📋 *Nomor Tiket:* *" . $ticket . "*\n";
        $message .= "🗺️ *Wilayah:* " . $daerah . "\n";
        $message .= "📌 *Subjek:* " . $subjek . "\n";
        $message .= "🟢 *Status:* Baru (Dalam Antrean Verifikasi)\n\n";
        $message .= "Laporan Anda telah tercatat dan sedang diproses oleh tim kami. Anda dapat melacak status laporan melalui tautan berikut:\n";
        $message .= $track_url . "\n\n";
        $message .= "_Pesan otomatis oleh Dinas Perkebunan Provinsi Sulawesi Utara._";

        return self::sendWhatsAppMessage($target, $message);
    }

    /**
     * Kirim notifikasi ke ADMIN / DINAS saat ada pengaduan masyarakat baru masuk.
     */
    public static function sendNotifikasiPengaduanBaruKeAdmin($pengaduan_data) {
        if (!defined('NOTIFICATION_API') || empty(NOTIFICATION_API['default_target'])) {
            return [
                'success' => false,
                'message' => 'Nomor HP Admin tidak dikonfigurasi.'
            ];
        }

        $target = NOTIFICATION_API['default_target'];
        $nama = $pengaduan_data['nama'] ?? 'Pelapor';
        $no_hp = $pengaduan_data['no_hp'] ?? '-';
        $subjek = $pengaduan_data['subjek'] ?? '-';
        $pesan = $pengaduan_data['pesan'] ?? '-';
        $daerah = $pengaduan_data['daerah'] ?? 'Sulawesi Utara';
        $ticket = $pengaduan_data['kode_tiket'] ?? sprintf("TKT-%05d", $pengaduan_data['id'] ?? 0);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $admin_url = $protocol . "://" . $host . "/disbun/admin/pengaduan-manage.php";

        $message = "🚨 *PENGADUAN MASYARAKAT BARU* 🚨\n\n";
        $message .= "Telah masuk pengaduan baru di sistem Disbun Sulut:\n\n";
        $message .= "🎫 *Tiket:* " . $ticket . "\n";
        $message .= "👤 *Pelapor:* " . $nama . " (" . $no_hp . ")\n";
        $message .= "📍 *Wilayah:* " . $daerah . "\n";
        $message .= "📌 *Subjek:* " . $subjek . "\n";
        $message .= "📝 *Isi Pesan:* " . $pesan . "\n\n";
        $message .= "Silakan kelola & verifikasi pengaduan melalui Panel Admin:\n";
        $message .= $admin_url;

        return self::sendWhatsAppMessage($target, $message);
    }

    /**
     * Kirim notifikasi pembaruan status / balasan pengaduan ke PELAPOR (Masyarakat).
     */
    public static function sendNotifikasiStatusPengaduanKePelapor($pengaduan_data, $status, $balasan = '', $oleh = 'Admin') {
        if (strtolower($status) === 'selesai') {
            return self::sendNotifikasiPenyelesaianPengaduan($pengaduan_data, $balasan, $oleh);
        }

        $target = preg_replace('/[^0-9]/', '', $pengaduan_data['no_hp'] ?? '');
        if (empty($target)) {
            return [
                'success' => false,
                'message' => 'Nomor HP pelapor tidak tersedia.'
            ];
        }

        $nama = $pengaduan_data['nama'] ?? 'Masyarakat';
        $subjek = $pengaduan_data['subjek'] ?? '-';
        $ticket = sprintf("TKT-%05d", $pengaduan_data['id'] ?? 0);

        $status_emoji = '🟡';
        if ($status === 'ditolak') $status_emoji = '🔴';
        $status_badge = $status_emoji . ' ' . strtoupper($status);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $track_url = $protocol . "://" . $host . "/disbun/pengaduan.php?ticket=" . urlencode($ticket);

        $message = "🔔 *PEMBARUAN STATUS PENGADUAN DISBUN SULUT* 🔔\n\n";
        $message .= "Halo *" . $nama . "*,\n";
        $message .= "Status pengaduan Anda dengan *Tiket " . $ticket . "* telah diperbarui.\n\n";
        $message .= "📌 *Subjek:* " . $subjek . "\n";
        $message .= "📊 *Status Terbaru:* " . $status_badge . "\n";
        
        if (!empty($balasan)) {
            $message .= "💬 *Tanggapan (" . $oleh . "):*\n\"" . $balasan . "\"\n\n";
        } else {
            $message .= "\n";
        }

        $message .= "Lacak detail status pengaduan Anda di tautan berikut:\n";
        $message .= $track_url . "\n\n";
        $message .= "_Terima kasih atas peran aktif Anda mendukung perkebunan Sulawesi Utara._";

        return self::sendWhatsAppMessage($target, $message);
    }

    /**
     * Kirim notifikasi KHUSUS PENYELESAIAN PENGADUAN langsung ke WhatsApp Pelapor (Masyarakat).
     * Dikirimkan secara otomatis disaat pengaduan diselesaikan (status = selesai).
     */
    public static function sendNotifikasiPenyelesaianPengaduan($pengaduan_data, $balasan_penyelesaian = '', $oleh = 'Dinas Perkebunan') {
        $target = preg_replace('/[^0-9]/', '', $pengaduan_data['no_hp'] ?? '');
        if (empty($target)) {
            return [
                'success' => false,
                'message' => 'Nomor HP pelapor tidak tersedia.'
            ];
        }

        $nama = $pengaduan_data['nama'] ?? 'Masyarakat';
        $subjek = $pengaduan_data['subjek'] ?? '-';
        $daerah = $pengaduan_data['daerah'] ?? 'Sulawesi Utara';
        $ticket = sprintf("TKT-%05d", $pengaduan_data['id'] ?? 0);
        $tgl_selesai = date('d-m-Y H:i');

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $track_url = $protocol . "://" . $host . "/disbun/pengaduan.php?ticket=" . urlencode($ticket);

        $message = "✅ *LOKASI & PENGADUAN TELAH SELESAI DITINDAKLANJUTI* ✅\n\n";
        $message .= "Yth. Bapak/Ibu *" . $nama . "*,\n";
        $message .= "Kami menginformasikan bahwa pengaduan/aspirasi yang Anda sampaikan telah *SELESAI* diproses dan ditindaklanjuti oleh Dinas Perkebunan Provinsi Sulawesi Utara.\n\n";
        $message .= "📋 *INFORMASI PENGADUAN:*\n";
        $message .= "• *Nomor Tiket:* *" . $ticket . "*\n";
        $message .= "• *Subjek Pengaduan:* " . $subjek . "\n";
        $message .= "• *Wilayah Perkebunan:* " . $daerah . "\n";
        $message .= "• *Status Akhir:* 🟢 *SELESAI / TERTANGANI*\n";
        $message .= "• *Waktu Waktu Penyelesaian:* " . $tgl_selesai . " WITA\n\n";
        
        $message .= "📝 *DETAIL HASIL PENYELESAIAN (" . $oleh . "):*\n";
        if (!empty($balasan_penyelesaian)) {
            $message .= "\"" . $balasan_penyelesaian . "\"\n\n";
        } else {
            $message .= "\"Laporan pengaduan telah ditinjau dan ditindaklanjuti secara penuh sesuai prosedur teknis Dinas Perkebunan.\"\n\n";
        }

        $message .= "Anda dapat melihat rincian riwayat laporan pengaduan Anda pada tautan berikut:\n";
        $message .= $track_url . "\n\n";
        $message .= "Terima kasih atas partisipasi dan kepedulian Anda dalam mendukung kemajuan sektor perkebunan di Sulawesi Utara. 🙏\n\n";
        $message .= "_Dinas Perkebunan Daerah Provinsi Sulawesi Utara_";

        return self::sendWhatsAppMessage($target, $message);
    }

    // =========================================================================
    // CORE METHOD: KIRIM PESAN WHATSAPP KHUSUS PETUGAS (TIDAK ADA FALLBACK TARGET)
    // =========================================================================

    /**
     * Kirim WA HANYA ke nomor petugas terpilih. Tidak ada fallback ke default_target.
     * Ini memastikan notifikasi tidak salah masuk ke pelapor/admin.
     */
    public static function sendWhatsAppMessageToPetugas($target_petugas, $message) {
        if (!defined('NOTIFICATION_API') || !NOTIFICATION_API['enabled']) {
            return [
                'success' => false,
                'message' => 'Notifikasi dinonaktifkan di konfigurasi.'
            ];
        }

        $target = preg_replace('/[^0-9]/', '', $target_petugas);

        if (empty($target)) {
            self::writeLog('[PETUGAS-WA] ERROR: Target nomor petugas kosong. Pengiriman dibatalkan.');
            return [
                'success' => false,
                'message' => 'Target nomor WhatsApp petugas tidak valid.'
            ];
        }

        self::writeLog('[PETUGAS-WA] >>> MENGIRIM WA ke PETUGAS: ' . $target);

        // Langsung kirim ke API — tanpa fallback target default
        $url = NOTIFICATION_API['api_url'];
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        if (NOTIFICATION_API['provider'] === 'mock') {
            $base_dir = '/DinasPerkebunan/disbun';
            if (isset($_SERVER['SCRIPT_NAME'])) {
                $script_path = $_SERVER['SCRIPT_NAME'];
                if (strpos($script_path, '/admin/') !== false) {
                    $base_dir = substr($script_path, 0, strpos($script_path, '/admin/'));
                }
            }
            $url = $protocol . '://' . $host . $base_dir . '/api/fonnte-mock.php';
        }

        $token = NOTIFICATION_API['token'];
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $response_body = curl_exec($curl);
        $curl_error = curl_error($curl);
        curl_close($curl);

        if ($curl_error) {
            self::writeLog('[PETUGAS-WA] cURL ERROR: ' . $curl_error);
            return ['success' => false, 'message' => 'Kesalahan cURL: ' . $curl_error];
        }

        $result = json_decode($response_body, true);
        if ($result && isset($result['status']) && $result['status'] === true) {
            self::writeLog('[PETUGAS-WA] BERHASIL dikirim ke petugas WA: ' . $target);
            return ['success' => true, 'message' => 'WA petugas berhasil dikirim ke ' . $target, 'response' => $result];
        }

        $reason = $result['reason'] ?? ($result['detail'] ?? 'Gagal');
        self::writeLog('[PETUGAS-WA] API GAGAL ke ' . $target . ': ' . $reason);
        return ['success' => false, 'message' => 'Gagal kirim WA petugas: ' . $reason, 'response' => $result];
    }

    /**
     * Tulis log ke file fonnte_whatsapp.log
     */
    private static function writeLog($text) {
        $log_file = __DIR__ . '/../data/fonnte_whatsapp.log';
        $log_dir = dirname($log_file);
        if (!is_dir($log_dir)) @mkdir($log_dir, 0777, true);
        @file_put_contents($log_file, '[' . date('Y-m-d H:i:s') . '] ' . $text . "\n", FILE_APPEND);
    }

    // =========================================================================
    // CORE METHOD: KIRIM PESAN WHATSAPP (FONNTE API GATEWAY / MOCK)
    // =========================================================================

    public static function sendWhatsAppMessage($target, $message) {
        if (!defined('NOTIFICATION_API') || !NOTIFICATION_API['enabled']) {
            return [
                'success' => false,
                'message' => 'Notifikasi dinonaktifkan di konfigurasi.'
            ];
        }

        // Clean phone number from non-numeric characters
        $target = preg_replace('/[^0-9]/', '', $target);

        if (empty($target)) {
            $target = NOTIFICATION_API['default_target'] ?? '';
        }

        if (empty($target)) {
            return [
                'success' => false,
                'message' => 'Nomor HP/WhatsApp tujuan kosong.'
            ];
        }

        $url = NOTIFICATION_API['api_url'];
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        if (NOTIFICATION_API['provider'] === 'mock') {
            $base_dir = '/DinasPerkebunan/disbun';
            if (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/') !== false) {
                $script_path = $_SERVER['SCRIPT_NAME'];
                if (strpos($script_path, '/admin/') !== false) {
                    $base_dir = substr($script_path, 0, strpos($script_path, '/admin/'));
                } elseif (strpos($script_path, '/scratch/') !== false) {
                    $base_dir = substr($script_path, 0, strpos($script_path, '/scratch/'));
                } elseif (strpos($script_path, '/api/') !== false) {
                    $base_dir = substr($script_path, 0, strpos($script_path, '/api/'));
                }
            }
            $url = $protocol . '://' . $host . $base_dir . '/api/fonnte-mock.php';
        }

        $token = NOTIFICATION_API['token'];

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => array(
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ),
            CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $token
            ),
            // Disable SSL verify on local testing
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ));

        $response_body = curl_exec($curl);
        $curl_error = curl_error($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($curl_error) {
            return [
                'success' => false,
                'message' => 'Kesalahan cURL: ' . $curl_error
            ];
        }

        // Parse response
        $result = json_decode($response_body, true);
        if ($result && isset($result['status']) && $result['status'] === true) {
            $detail = $result['detail'] ?? 'Pesan berhasil diproses';
            return [
                'success' => true,
                'message' => 'WhatsApp berhasil dikirim ke ' . $target . '. Status Fonnte: ' . $detail,
                'response' => $result
            ];
        } else {
            $reason = $result['reason'] ?? ($result['detail'] ?? 'Gagal memproses request');
            return [
                'success' => false,
                'message' => 'Fonnte API Gagal: ' . $reason . ' (HTTP ' . $http_code . ')',
                'response' => $result
            ];
        }
    }

    private static function getTipeLabel($tipe) {
        $labels = [
            'hama' => '🐛 Serangan Hama',
            'penyakit' => '🦠 Penyakit Tanaman',
            'banjir' => '🌊 Banjir / Genangan',
            'kekeringan' => '🌵 Kekeringan',
            'erosi' => '⛰️ Erosi / Longsor',
            'infrastruktur' => '🔧 Kerusakan Infrastruktur',
            'sosial' => '👥 Masalah Sosial',
            'kondisi_tanaman' => '🌱 Kondisi Tanaman',
            'kesuburan' => '🧪 Kesuburan Tanah',
            'iklim' => '🌦️ Iklim & Cuaca',
            'panen' => '🌾 Estimasi Panen',
            'kendala' => '📋 Kendala Umum'
        ];
        return $labels[$tipe] ?? $tipe;
    }

    private static function getKeparahanEmoji($keparahan) {
        switch (strtolower($keparahan)) {
            case 'tinggi':
                return '🔴';
            case 'sedang':
                return '🟡';
            case 'rendah':
                return '🟢';
            default:
                return '⚪';
        }
    }
}
