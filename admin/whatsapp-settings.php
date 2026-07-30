<?php
require __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/notification-api.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
if ($role === 'petugas') {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Konfigurasi WhatsApp API';
$config_file = __DIR__ . '/../includes/whatsapp-config.json';
$success_msg = '';
$error_msg = '';
$test_result = null;

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_settings') {
        $enabled = isset($_POST['enabled']) && $_POST['enabled'] == '1';
        $provider = trim($_POST['provider'] ?? 'fonnte');
        $api_url = trim($_POST['api_url'] ?? 'https://api.fonnte.com/send');
        $token = trim($_POST['token'] ?? '');
        $default_target = trim($_POST['default_target'] ?? '');

        $new_config = [
            'enabled' => $enabled,
            'provider' => $provider,
            'api_url' => $api_url,
            'token' => $token,
            'default_target' => $default_target
        ];

        if (file_put_contents($config_file, json_encode($new_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX)) {
            header('Location: whatsapp-settings.php?success=' . urlencode('Konfigurasi WhatsApp berhasil disimpan.'));
            exit();
        } else {
            $error_msg = 'Gagal menyimpan konfigurasi. Periksa izin tulis pada folder includes.';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'send_test') {
        $test_target = trim($_POST['test_target'] ?? '');
        $test_message = trim($_POST['test_message'] ?? '');

        if (empty($test_target)) {
            $error_msg = 'Nomor target tes tidak boleh kosong.';
        } elseif (empty($test_message)) {
            $error_msg = 'Isi pesan tes tidak boleh kosong.';
        } else {
            $test_result = NotificationAPI::sendWhatsAppMessage($test_target, $test_message);
            if ($test_result['success']) {
                $success_msg = 'Pesan tes terkirim!';
            } else {
                $error_msg = 'Pengiriman pesan tes gagal.';
            }
        }
    }
}

if (isset($_GET['success'])) {
    $success_msg = trim($_GET['success']);
}

// Current configurations
$current_config = NOTIFICATION_API;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
    <style>
        .admin-layout {
            display: grid;
            grid-template-columns: 240px 1fr;
            min-height: 100vh;
        }

        .admin-main {
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            background-attachment: fixed;
            padding: 40px;
            color: #fff;
            position: relative;
        }

        .admin-main::before {
            content: ''; position: fixed; top: 0; left: 240px; right: 0; bottom: 0;
            background: radial-gradient(circle at 10% 20%, rgba(79, 195, 98, 0.04) 0%, transparent 60%);
            pointer-events: none; z-index: 1;
        }

        .admin-main > * { position: relative; z-index: 2; }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .page-header h1 {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.6);
            margin: 6px 0 0;
            font-size: 0.9rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            background: transparent;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.88rem;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.2s ease;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-1px);
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: rgba(47, 143, 70, 0.15);
            border-color: rgba(47, 143, 70, 0.3);
            color: #8ceb7f;
        }

        .alert-danger {
            background: rgba(239, 83, 80, 0.15);
            border-color: rgba(239, 83, 80, 0.3);
            color: #ff8a80;
        }

        .settings-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 24px;
        }

        @media (max-width: 1024px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        .settings-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .settings-card h2 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-top: 0;
            margin-bottom: 20px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 12px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 0.92rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: rgba(255, 255, 255, 0.85);
        }

        .form-group input[type="text"],
        .form-group input[type="password"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            color: #fff;
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #5ab86c;
            background: rgba(0, 0, 0, 0.35);
            box-shadow: 0 0 0 3px rgba(90, 184, 108, 0.15);
        }

        .form-checkbox {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            margin-bottom: 20px;
            padding: 10px 0;
        }

        .form-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #5ab86c;
            cursor: pointer;
        }

        .checkbox-label {
            font-weight: 600;
            font-size: 0.95rem;
            color: #fff;
        }

        .btn-submit {
            background: linear-gradient(135deg, #2f8f46, #5ab86c);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 6px 20px rgba(47, 143, 70, 0.25);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(47, 143, 70, 0.35);
            filter: brightness(1.05);
        }

        .btn-test {
            background: linear-gradient(135deg, #0288d1, #03a9f4);
            box-shadow: 0 6px 20px rgba(2, 136, 209, 0.25);
        }

        .btn-test:hover {
            box-shadow: 0 8px 24px rgba(2, 136, 209, 0.35);
        }

        .helper-text {
            display: block;
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.5);
            margin-top: 6px;
            line-height: 1.4;
        }

        .info-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px dashed rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            font-size: 0.88rem;
            line-height: 1.5;
            color: rgba(255, 255, 255, 0.7);
        }

        .info-box strong {
            color: #fff;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .status-badge--active {
            background: rgba(47, 143, 70, 0.15);
            border: 1px solid rgba(47, 143, 70, 0.3);
            color: #8ceb7f;
        }

        .status-badge--inactive {
            background: rgba(239, 83, 80, 0.15);
            border: 1px solid rgba(239, 83, 80, 0.3);
            color: #ff8a80;
        }

        pre.result-code {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 16px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.85rem;
            overflow-x: auto;
            color: #8ceb7f;
            max-height: 250px;
        }

        .result-code.fail {
            color: #ff8a80;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
        <main class="admin-main">
            <div class="page-header">
                <div>
                    <h1>Konfigurasi WhatsApp API</h1>
                    <p>Kelola integrasi pengiriman WhatsApp Fonnte untuk notifikasi petugas lapangan.</p>
                </div>
                <a href="kelola.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <?php if ($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <div class="settings-grid">
                <!-- FORM SETTING -->
                <div class="settings-card">
                    <h2><i class="fas fa-cog"></i> Pengaturan API</h2>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings" />
                        
                        <label class="form-checkbox">
                            <input type="checkbox" name="enabled" value="1" <?php echo $current_config['enabled'] ? 'checked' : ''; ?> />
                            <span class="checkbox-label">Aktifkan Notifikasi WhatsApp Otomatis</span>
                        </label>
                        <span class="helper-text" style="margin-top:-15px; margin-bottom: 20px;">
                            Jika diaktifkan, sistem akan otomatis mengirimkan pesan WhatsApp ke petugas lapangan ketika ada tugas/kendala baru yang didelegasikan.
                        </span>

                        <div class="form-group">
                            <label for="provider">API Provider Mode</label>
                            <select id="provider" name="provider">
                                <option value="fonnte" <?php echo $current_config['provider'] === 'fonnte' ? 'selected' : ''; ?>>Fonnte API Gateway (Production/Asli)</option>
                                <option value="mock" <?php echo $current_config['provider'] === 'mock' ? 'selected' : ''; ?>>Mock API Simulator (Local Testing / Tanpa Kuota)</option>
                            </select>
                            <span class="helper-text">
                                Gunakan <strong>Mock API Simulator</strong> untuk testing tanpa memotong kuota Fonnte Anda. File log mock disimpan di: <code>disbun/api/fonnte_whatsapp.log</code>.
                            </span>
                        </div>

                        <div class="form-group">
                            <label for="api_url">API URL Endpoint</label>
                            <input type="text" id="api_url" name="api_url" value="<?php echo htmlspecialchars($current_config['api_url'], ENT_QUOTES, 'UTF-8'); ?>" required />
                            <span class="helper-text">URL endpoint pengiriman pesan dari Fonnte. Default: <code>https://api.fonnte.com/send</code></span>
                        </div>

                        <div class="form-group">
                            <label for="token">Fonnte API Token</label>
                            <input type="password" id="token" name="token" value="<?php echo htmlspecialchars($current_config['token'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan token Fonnte Anda" />
                            <span class="helper-text">Token perangkat WhatsApp Anda yang didapatkan dari dashboard Fonnte.</span>
                        </div>

                        <div class="form-group">
                            <label for="default_target">Nomor WhatsApp Default/Fallback</label>
                            <input type="text" id="default_target" name="default_target" value="<?php echo htmlspecialchars($current_config['default_target'], ENT_QUOTES, 'UTF-8'); ?>" required />
                            <span class="helper-text">Digunakan untuk testing atau jika nomor HP petugas di database kosong/tidak valid. Gunakan format angka penuh (contoh: <code>081244440004</code>).</span>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Simpan Pengaturan
                        </button>
                    </form>
                </div>

                <!-- TEST RUNNER & STATUS -->
                <div style="display: flex; flex-direction: column; gap: 24px;">
                    <!-- STATUS CARD -->
                    <div class="settings-card">
                        <h2><i class="fas fa-info-circle"></i> Status Integrasi</h2>
                        
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                            <span>Status Pengiriman:</span>
                            <?php if ($current_config['enabled']): ?>
                                <span class="status-badge status-badge--active"><i class="fas fa-dot-circle"></i> Aktif</span>
                            <?php else: ?>
                                <span class="status-badge status-badge--inactive"><i class="fas fa-times-circle"></i> Nonaktif</span>
                            <?php endif; ?>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                            <span>Provider Aktif:</span>
                            <span style="font-weight: 700; color: #8ceb7f; text-transform: uppercase;"><?php echo htmlspecialchars($current_config['provider'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <div class="info-box">
                            <strong>Cara Menghubungkan Fonnte:</strong>
                            <ol style="margin: 8px 0 0 18px; padding: 0;">
                                <li>Masuk ke akun Fonnte Anda di <a href="https://fonnte.com" target="_blank" style="color:#8ceb7f;">fonnte.com</a>.</li>
                                <li>Pastikan Device/Perangkat WhatsApp Anda sudah berstatus <strong>Connected</strong> di dashboard Fonnte.</li>
                                <li>Copy <strong>API Token</strong> perangkat Anda dan paste ke kolom input di sebelah kiri.</li>
                                <li>Klik Simpan Pengaturan, lalu jalankan test kirim pesan di bawah ini.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- TEST FORM CARD -->
                    <div class="settings-card">
                        <h2><i class="fas fa-paper-plane"></i> Tes Pengiriman</h2>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="send_test" />
                            
                            <div class="form-group">
                                <label for="test_target">Nomor WhatsApp Tujuan</label>
                                <input type="text" id="test_target" name="test_target" value="<?php echo htmlspecialchars($current_config['default_target'], ENT_QUOTES, 'UTF-8'); ?>" required />
                                <span class="helper-text">Masukkan nomor WhatsApp aktif Anda untuk menguji penerimaan pesan.</span>
                            </div>

                            <div class="form-group">
                                <label for="test_message">Isi Pesan Tes</label>
                                <textarea id="test_message" name="test_message" rows="3" required>🔔 TES API WHATSAPP DISBUN 🔔

Halo, ini adalah pesan uji coba integrasi WhatsApp Fonnte pada sistem Dinas Perkebunan Provinsi Sulawesi Utara. Integrasi berhasil berjalan dengan baik! 🚀</textarea>
                            </div>

                            <button type="submit" class="btn-submit btn-test">
                                <i class="fas fa-paper-plane"></i> Jalankan Tes Kirim
                            </button>
                        </form>

                        <?php if ($test_result !== null): ?>
                            <div style="margin-top:24px;">
                                <h3 style="font-size:0.95rem; margin-bottom:10px; color:#fff;">Hasil Pengujian:</h3>
                                <div class="alert <?php echo $test_result['success'] ? 'alert-success' : 'alert-danger'; ?>" style="margin-bottom:12px; padding: 12px;">
                                    <i class="<?php echo $test_result['success'] ? 'fas fa-check-circle' : 'fas fa-exclamation-circle'; ?>"></i>
                                    <span style="font-size:0.88rem;"><?php echo htmlspecialchars($test_result['message'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <?php if (isset($test_result['response'])): ?>
                                    <h4 style="font-size:0.85rem; margin-bottom:6px; color:rgba(255,255,255,0.7);">Respons API Fonnte:</h4>
                                    <pre class="result-code <?php echo $test_result['success'] ? '' : 'fail'; ?>"><?php echo htmlspecialchars(json_encode($test_result['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?></pre>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
