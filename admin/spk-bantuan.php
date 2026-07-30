<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

if (!isSuperAdmin() && !isAdminDaerah()) {
    header('Location: ../login.php');
    exit();
}

$role = $_SESSION['role'] ?? '';
$isSuperAdmin = ($role === 'super_admin');
$isAdminDaerah = ($role === 'admin_daerah');
$userDaerah = $_SESSION['daerah'] ?? '';

// Handle Aksi Rekomendasi/Pengusulan Bantuan Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rekomendasi_bantuan' && $isAdminDaerah) {
    $perkebunan_id = intval($_POST['perkebunan_id'] ?? 0);
    $jenis_bantuan = trim($_POST['jenis_bantuan'] ?? 'Bantuan Bibit/Pupuk');
    $jumlah_bantuan = trim($_POST['jumlah_bantuan'] ?? '1 Paket');
    $tanggal_bantuan = trim($_POST['tanggal_bantuan'] ?? date('Y-m-d'));
    $diberikan_oleh = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Admin Daerah';
    if ($perkebunan_id > 0) {
        DatabaseMySQL::addDistribusiBantuan([
            'perkebunan_id' => $perkebunan_id,
            'jenis_bantuan' => $jenis_bantuan,
            'jumlah_bantuan' => $jumlah_bantuan,
            'tanggal_bantuan' => $tanggal_bantuan,
            'status_penyaluran' => 'diajukan',
            'diberikan_oleh' => $diberikan_oleh
        ]);
        $markerText = "[PRIORITAS BANTUAN TAHUN 2026: " . $jenis_bantuan . " (" . $jumlah_bantuan . ")] ";
        if (USE_MYSQL) {
            global $mysqli;
            $stmt = $mysqli->prepare("SELECT deskripsi FROM perkebunan WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $perkebunan_id);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $row = $res->fetch_assoc()) {
                    $deskripsiLama = $row['deskripsi'] ?? '';
                    if (strpos($deskripsiLama, "[PRIORITAS BANTUAN TAHUN 2026") === false) {
                        $deskripsiBaru = $markerText . $deskripsiLama;
                        $updateStmt = $mysqli->prepare("UPDATE perkebunan SET deskripsi = ? WHERE id = ?");
                        if ($updateStmt) { $updateStmt->bind_param('si', $deskripsiBaru, $perkebunan_id); $updateStmt->execute(); }
                    }
                }
            }
        }
        header("Location: spk-bantuan.php?success_bantuan=1"); exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'setujui_bantuan' && $isSuperAdmin) {
    $bantuan_id = intval($_POST['bantuan_id'] ?? 0);
    if ($bantuan_id > 0) { DatabaseMySQL::updateStatusDistribusiBantuan($bantuan_id, 'disetujui'); header("Location: spk-bantuan.php?success_update=1"); exit(); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus_bantuan') {
    $bantuan_id = intval($_POST['bantuan_id'] ?? 0);
    if ($bantuan_id > 0) {
        $allowed = false;
        if (USE_MYSQL) {
            global $mysqli;
            $stmt = $mysqli->prepare("SELECT db.*, p.daerah FROM distribusi_bantuan db JOIN perkebunan p ON db.perkebunan_id = p.id WHERE db.id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $bantuan_id); $stmt->execute(); $res = $stmt->get_result();
                if ($res && $b_row = $res->fetch_assoc()) {
                    if ($b_row['status_penyaluran'] === 'diajukan') {
                        if ($isSuperAdmin) $allowed = true;
                        elseif ($isAdminDaerah && strtolower($b_row['daerah']) === strtolower($userDaerah)) $allowed = true;
                    }
                }
            }
            if ($allowed) $mysqli->query("DELETE FROM distribusi_bantuan WHERE id = $bantuan_id");
        } else {
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as $idx => $b) {
                    if (intval($b['id']) === $bantuan_id && $b['status_penyaluran'] === 'diajukan') { $allowed = true; unset($_SESSION['distribusi_bantuan_session'][$idx]); break; }
                }
                $_SESSION['distribusi_bantuan_session'] = array_values($_SESSION['distribusi_bantuan_session']);
            }
        }
        header($allowed ? "Location: spk-bantuan.php?success_delete=1" : "Location: spk-bantuan.php?error_delete=1"); exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'salurkan_bantuan' && $isAdminDaerah) {
    $bantuan_id = intval($_POST['bantuan_id'] ?? 0);
    $jumlah_bantuan = trim($_POST['jumlah_bantuan'] ?? '');
    $tanggal_bantuan = trim($_POST['tanggal_bantuan'] ?? date('Y-m-d'));
    if ($bantuan_id > 0 && isset($_FILES['bukti_foto']) && $_FILES['bukti_foto']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['bukti_foto']['tmp_name'];
        $fileName = $_FILES['bukti_foto']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (in_array($fileExtension, ['jpg','jpeg','png','webp'])) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $uploadFileDir = __DIR__ . '/../assets/bantuan/';
            if (!file_exists($uploadFileDir)) mkdir($uploadFileDir, 0777, true);
            if (move_uploaded_file($fileTmpPath, $uploadFileDir . $newFileName)) {
                DatabaseMySQL::salurkanBantuan($bantuan_id, 'assets/bantuan/' . $newFileName, $jumlah_bantuan, $tanggal_bantuan);
                header("Location: spk-bantuan.php?success_salurkan=1"); exit();
            }
        }
    }
    header("Location: spk-bantuan.php?error_salurkan=1"); exit();
}

$pageTitle = 'Usulan Bantuan Perkebunan';
$activePage = 'spk';

$allPerkebunan = [];
if (USE_MYSQL) {
    global $mysqli;
    try {
        $res = $mysqli->query("SELECT p.*, pk.latitude, pk.longitude FROM perkebunan p LEFT JOIN perkebunan_koordinat pk ON p.id = pk.perkebunan_id AND pk.tipe_titik = 'pusat' ORDER BY p.nama_perkebunan ASC");
        if ($res) while ($row = $res->fetch_assoc()) $allPerkebunan[] = $row;
    } catch (Exception $e) {}
}

if (empty($allPerkebunan)) {
    $allPerkebunan = [
        ['id'=>1,'nama_perkebunan'=>'Perkebunan Kelapa Kaima','jenis_komoditas'=>'Kelapa','luas_area'=>15.50,'daerah'=>'Minahasa Utara','pemilik_nama'=>'Janes Tumbeleka','latitude'=>1.4325,'longitude'=>124.9812],
        ['id'=>2,'nama_perkebunan'=>'Perkebunan Cengkeh Ranoyapo','jenis_komoditas'=>'Cengkeh','luas_area'=>8.20,'daerah'=>'Minahasa Tenggara','pemilik_nama'=>'Marten Sompotan','latitude'=>1.1214,'longitude'=>124.7562],
        ['id'=>3,'nama_perkebunan'=>'Perkebunan Pala Sangihe','jenis_komoditas'=>'Pala','luas_area'=>22.00,'daerah'=>'Kepulauan Sangihe','pemilik_nama'=>'Dinas Perkebunan Sangihe','latitude'=>3.4215,'longitude'=>125.4981],
    ];
}

if ($isAdminDaerah && !empty($userDaerah)) {
    $allPerkebunan = array_filter($allPerkebunan, fn($p) => strtolower($p['daerah']??'') === strtolower($userDaerah));
}

$allBantuan = DatabaseMySQL::getAllDistribusiBantuan();
$selectedDaerah = isset($_GET['filter_daerah']) ? trim($_GET['filter_daerah']) : '';
$selectedBulan = isset($_GET['filter_bulan']) ? intval($_GET['filter_bulan']) : 0;
$bulans = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
if ($isAdminDaerah && !empty($userDaerah)) $selectedDaerah = $userDaerah;
if (!empty($selectedDaerah)) $allBantuan = array_filter($allBantuan, fn($b) => strtolower($b['daerah']??'') === strtolower($selectedDaerah));
if ($selectedBulan > 0) $allBantuan = array_filter($allBantuan, fn($b) => intval(date('n', strtotime($b['tanggal_bantuan']))) === $selectedBulan);

$perkebunanBantuanMap = [];
foreach ($allBantuan as $b) {
    $pid = intval($b['perkebunan_id']); $status = $b['status_penyaluran'];
    if (!isset($perkebunanBantuanMap[$pid])) { $perkebunanBantuanMap[$pid] = $status; }
    else {
        $cur = $perkebunanBantuanMap[$pid];
        if ($status==='disalurkan' || ($status==='disetujui' && $cur!=='disalurkan') || ($status==='diajukan' && $cur!=='disalurkan' && $cur!=='disetujui')) $perkebunanBantuanMap[$pid] = $status;
    }
}

$mapFeatures = [];
foreach ($allPerkebunan as $p) {
    $pid = intval($p['id']);
    $mapFeatures[] = ['id'=>$pid,'nama'=>$p['nama_perkebunan'],'komoditas'=>$p['jenis_komoditas'],'daerah'=>$p['daerah'],'pemilik'=>$p['pemilik_nama']??'-','lat'=>isset($p['latitude'])?floatval($p['latitude']):null,'lng'=>isset($p['longitude'])?floatval($p['longitude']):null,'status_bantuan'=>$perkebunanBantuanMap[$pid]??'none'];
}
$mapFeaturesJson = json_encode(array_values($mapFeatures));

// Stats
$totalBantuan   = count($allBantuan);
$totalDisalurkan= count(array_filter($allBantuan, fn($b)=>$b['status_penyaluran']==='disalurkan'));
$totalDisetujui = count(array_filter($allBantuan, fn($b)=>$b['status_penyaluran']==='disetujui'));
$totalDiajukan  = count(array_filter($allBantuan, fn($b)=>$b['status_penyaluran']==='diajukan'));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Usulan Bantuan Perkebunan – Dinas Perkebunan Sulut</title>
  <meta name="description" content="Dashboard penyaluran bantuan sarana produksi perkebunan Sulawesi Utara"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <style>
    /* ─── Base Reset & Root ─────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --green-900: #0a1f0f;
      --green-800: #122b18;
      --green-700: #1a3d23;
      --green-600: #236230;
      --green-500: #2f8f46;
      --green-400: #3fb05a;
      --green-300: #6dcb84;
      --green-200: #a8e6b8;
      --green-100: #e8f7ed;
      --green-50:  #f2fbf5;
      --emerald:   #10b981;
      --amber:     #f59e0b;
      --blue:      #3b82f6;
      --red:       #ef4444;
      --white:     #ffffff;
      --glass-bg:  rgba(255,255,255,0.06);
      --glass-border: rgba(255,255,255,0.12);
      --card-bg:   rgba(255,255,255,0.98);
      --text-dark: #0f1f13;
      --text-mid:  #344d37;
      --text-muted:#6b8f72;
      --border:    #d4e8da;
      --shadow-sm: 0 1px 3px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.04);
      --shadow-md: 0 4px 16px rgba(15,40,24,.10);
      --shadow-lg: 0 12px 40px rgba(15,40,24,.18);
      --shadow-xl: 0 24px 64px rgba(15,40,24,.28);
      --radius-sm: 8px;
      --radius-md: 14px;
      --radius-lg: 20px;
      --radius-xl: 28px;
      --duration:  0.25s;
      --ease:      cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      background: var(--green-900);
      color: var(--text-dark);
      line-height: 1.6;
      min-height: 100vh;
      overflow-x: hidden;
      max-width: 100vw;
    }

    .admin-layout {
      display: grid;
      grid-template-columns: 240px 1fr;
      min-height: 100vh;
      max-width: 100vw;
      overflow: hidden;
    }

    /* ─── Main Content Area ─────────────────────────────── */
    .admin-main {
      background:
        radial-gradient(ellipse 80% 60% at 5% 0%, rgba(47,143,70,.22) 0%, transparent 60%),
        radial-gradient(ellipse 60% 50% at 95% 100%, rgba(16,185,129,.12) 0%, transparent 55%),
        linear-gradient(160deg, var(--green-900) 0%, #0e2517 40%, #112419 100%);
      min-height: 100vh;
      padding: 16px 16px 40px;
      position: relative;
      min-width: 0;
      overflow-x: hidden;
    }

    .admin-main::before {
      content: '';
      position: fixed;
      inset: 0 0 0 240px;
      background:
        radial-gradient(circle 600px at 60% 20%, rgba(47,143,70,.06) 0%, transparent 70%);
      pointer-events: none;
      z-index: 0;
    }
    .admin-main > * { position: relative; z-index: 1; }

    /* ─── Page Header ───────────────────────────────────── */
    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 16px;
      gap: 14px;
      flex-wrap: wrap;
    }
    .page-header-left { display: flex; align-items: center; gap: 12px; }
    .page-icon {
      width: 44px; height: 44px;
      background: linear-gradient(135deg, var(--green-500), var(--emerald));
      border-radius: var(--radius-md);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.2rem;
      box-shadow: 0 6px 18px rgba(47,143,70,.4);
      flex-shrink: 0;
    }
    .page-header-text h1 {
      font-size: 1.3rem; font-weight: 800;
      color: var(--white);
      letter-spacing: -0.3px;
      line-height: 1.2;
    }
    .page-header-text p {
      color: rgba(255,255,255,.5);
      font-size: 0.875rem;
      margin-top: 3px;
      font-weight: 400;
    }

    /* ─── Alert Banners ─────────────────────────────────── */
    .alert {
      display: flex; align-items: center; gap: 12px;
      padding: 14px 18px; border-radius: var(--radius-md);
      font-size: 0.875rem; font-weight: 600;
      margin-bottom: 20px;
      border: 1px solid transparent;
      animation: slideDown 0.4s var(--ease);
    }
    @keyframes slideDown { from { opacity:0; transform: translateY(-12px); } to { opacity:1; transform: none; } }
    .alert-success { background: rgba(16,185,129,.15); border-color: rgba(16,185,129,.3); color: #6ee7b7; }
    .alert-danger  { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.3); color: #fca5a5; }
    .alert i { font-size: 1rem; }

    /* ─── Stats Row ─────────────────────────────────────── */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 28px;
    }
    @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2,1fr); } }
    @media (max-width: 640px)  { .stats-grid { grid-template-columns: 1fr; } }

    .stat-card {
      background: var(--glass-bg);
      border: 1px solid var(--glass-border);
      border-radius: var(--radius-lg);
      padding: 14px 16px;
      display: flex; align-items: center; gap: 12px;
      transition: transform var(--duration) var(--ease), background var(--duration) var(--ease);
      cursor: default;
      backdrop-filter: blur(12px);
    }
    .stat-card:hover { transform: translateY(-2px); background: rgba(255,255,255,.09); }
    .stat-icon {
      width: 40px; height: 40px; border-radius: var(--radius-sm);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; flex-shrink: 0;
    }
    .stat-icon.green  { background: rgba(47,143,70,.2);  color: var(--green-300); }
    .stat-icon.emerald{ background: rgba(16,185,129,.2); color: #34d399; }
    .stat-icon.amber  { background: rgba(245,158,11,.18);color: #fcd34d; }
    .stat-icon.blue   { background: rgba(59,130,246,.18);color: #93c5fd; }
    .stat-text {}
    .stat-value { font-size: 1.6rem; font-weight: 800; color: var(--white); line-height: 1.1; }
    .stat-label { font-size: 0.72rem; font-weight: 500; color: rgba(255,255,255,.5); margin-top: 1px; }

    /* ─── Main Grid ─────────────────────────────────────── */
    .content-grid {
      display: grid;
      grid-template-columns: 260px 1fr;
      gap: 16px;
      align-items: start;
    }
    @media (max-width: 1200px) { .content-grid { grid-template-columns: 1fr; } }

    /* ─── Cards ─────────────────────────────────────────── */
    .card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-xl);
      padding: 20px;
      margin-bottom: 16px;
      box-shadow: var(--shadow-md);
      transition: box-shadow var(--duration) var(--ease);
    }
    .card:hover { box-shadow: var(--shadow-lg); }
    .card:last-child { margin-bottom: 0; }

    .card-header {
      display: flex; align-items: center; gap: 12px;
      padding-bottom: 18px;
      border-bottom: 1px solid #eaf3ec;
      margin-bottom: 20px;
    }
    .card-header-icon {
      width: 38px; height: 38px;
      background: linear-gradient(135deg, var(--green-100), var(--green-200));
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: var(--green-500); font-size: 1rem;
    }
    .card-header h2 {
      font-size: 1.05rem; font-weight: 700; color: var(--text-dark);
    }
    .card-header p {
      font-size: 0.78rem; color: var(--text-muted); margin-top: 1px;
    }

    /* ─── Form Controls ─────────────────────────────────── */
    .form-group { margin-bottom: 14px; }
    .form-label {
      display: block; font-size: 0.8rem; font-weight: 600;
      color: var(--text-mid); margin-bottom: 6px;
    }
    .form-control {
      width: 100%;
      background: #f7fbf8;
      border: 1.5px solid var(--border);
      color: var(--text-dark);
      border-radius: var(--radius-sm);
      padding: 11px 14px;
      font-family: inherit; font-size: 0.88rem; font-weight: 500;
      outline: none;
      transition: border-color var(--duration) var(--ease), box-shadow var(--duration) var(--ease), background var(--duration) var(--ease);
      appearance: none;
    }
    .form-control:focus {
      border-color: var(--green-500);
      box-shadow: 0 0 0 4px rgba(47,143,70,.12);
      background: var(--white);
    }
    .form-control::placeholder { color: #9db8a2; }
    .form-control[readonly] { background: #f0f7f2; color: var(--text-muted); cursor: not-allowed; }

    /* ─── Buttons ───────────────────────────────────────── */
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      padding: 10px 18px; border: none; border-radius: var(--radius-sm);
      font-family: inherit; font-size: 0.85rem; font-weight: 700;
      cursor: pointer; transition: all var(--duration) var(--ease);
      white-space: nowrap; text-decoration: none;
    }
    .btn-primary {
      background: linear-gradient(135deg, var(--green-500) 0%, #1f7a38 100%);
      color: var(--white);
      box-shadow: 0 4px 14px rgba(47,143,70,.35);
    }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(47,143,70,.45); }
    .btn-primary:active { transform: translateY(0); }

    .btn-block { width: 100%; padding: 13px 18px; border-radius: var(--radius-md); font-size: 0.95rem; }

    .btn-outline {
      background: transparent;
      border: 1.5px solid var(--border);
      color: var(--text-mid);
    }
    .btn-outline:hover { background: var(--green-50); border-color: var(--green-300); color: var(--green-600); }

    .btn-ghost {
      background: rgba(0,0,0,.04);
      color: var(--text-muted);
      border: 1.5px solid rgba(0,0,0,.07);
    }
    .btn-ghost:hover { background: rgba(0,0,0,.08); }

    .btn-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    .btn-danger:hover { background: #fecaca; }

    .btn-success { background: linear-gradient(135deg, #059669, #047857); color: var(--white); box-shadow: 0 4px 14px rgba(5,150,105,.3); }
    .btn-success:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(5,150,105,.4); }

    .btn-amber { background: linear-gradient(135deg, #f59e0b, #d97706); color: var(--white); box-shadow: 0 4px 14px rgba(245,158,11,.3); }
    .btn-amber:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(245,158,11,.4); }

    .btn-sm { padding: 6px 12px; font-size: 0.78rem; border-radius: 6px; gap: 5px; }

    /* ─── Tabs ──────────────────────────────────────────── */
    .tabs-nav {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      background: var(--green-50);
      padding: 5px;
      border-radius: var(--radius-md);
      margin-bottom: 24px;
      border: 1px solid var(--border);
    }
    .tab-btn {
      flex: 1 1 auto;
      min-width: 120px;
      padding: 10px 16px;
      background: transparent; border: none;
      font-family: inherit; font-size: 0.855rem; font-weight: 600;
      color: var(--text-muted); cursor: pointer;
      border-radius: 9px;
      transition: all var(--duration) var(--ease);
      white-space: nowrap;
      display: flex; align-items: center; justify-content: center; gap: 7px;
    }
    .tab-btn:hover { background: rgba(47,143,70,.08); color: var(--green-600); }
    .tab-btn.active {
      background: var(--white);
      color: var(--green-500);
      box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }
    .tab-badge {
      display: inline-flex; align-items: center; justify-content: center;
      min-width: 20px; height: 20px; padding: 0 6px;
      background: rgba(47,143,70,.15); color: var(--green-600);
      border-radius: 99px; font-size: 0.7rem; font-weight: 700;
    }
    .tab-btn.active .tab-badge { background: var(--green-500); color: var(--white); }

    .tab-pane { display: none; animation: fadeIn .3s var(--ease); }
    .tab-pane.active { display: block; }
    @keyframes fadeIn { from { opacity:0; transform: translateY(6px); } to { opacity:1; transform: none; } }

    /* ─── Map Container ─────────────────────────────────── */
    .map-wrap {
      border-radius: var(--radius-lg);
      overflow: hidden;
      height: 380px;
      border: 1.5px solid var(--border);
      box-shadow: var(--shadow-sm);
      margin-bottom: 14px;
    }
    #spk-map { width: 100%; height: 100%; }

    .map-legend {
      display: flex; flex-wrap: wrap; gap: 12px;
      justify-content: center; font-size: 0.78rem;
      color: var(--text-muted); font-weight: 500;
      padding: 6px 0;
    }
    .map-legend-item { display: flex; align-items: center; gap: 6px; }
    .dot {
      width: 11px; height: 11px; border-radius: 50%;
      border: 1.5px solid rgba(255,255,255,.6);
      flex-shrink: 0;
    }

    /* ─── Table ─────────────────────────────────────────── */
    .table-wrap { overflow-x: auto; max-width: 100%; -webkit-overflow-scrolling: touch; }

    /* ─── Action Buttons in Table ───────────────────────── */
    .action-btn {
      display: inline-flex; align-items: center; justify-content: center;
      width: 32px; height: 32px; border-radius: 8px;
      border: none; cursor: pointer; font-size: 0.85rem;
      transition: all var(--duration) var(--ease);
      flex-shrink: 0;
    }
    .action-btn-approve {
      background: linear-gradient(135deg, #059669, #047857);
      color: #fff;
      box-shadow: 0 2px 8px rgba(5,150,105,.35);
    }
    .action-btn-approve:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(5,150,105,.5); }
    .action-btn-reject {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca;
    }
    .action-btn-reject:hover { background: #fca5a5; color: #7f1d1d; }
    .actions-cell { display: flex; gap: 6px; justify-content: center; align-items: center; flex-wrap: nowrap; }

    /* Hide scrollbar on table-wrap (Chrome/Safari/Opera) */
    .table-wrap::-webkit-scrollbar { display: none; }
    /* Hide scrollbar on table-wrap (Firefox) */
    .table-wrap { scrollbar-width: none; }
    /* Hide scrollbar on table-wrap (IE/Edge) */
    .table-wrap { -ms-overflow-style: none; }

    table.data-table {
      width: 100%; border-collapse: collapse; font-size: 0.8rem;
    }
    table.data-table th {
      background: #f5fbf6; border-bottom: 2px solid #daeee0;
      padding: 8px 10px; font-weight: 700; color: var(--text-dark);
      text-align: left; white-space: nowrap; font-size: 0.78rem;
    }
    table.data-table td {
      padding: 8px 10px; color: var(--text-mid);
      border-bottom: 1px solid #eef6ef;
      vertical-align: middle;
    }
    table.data-table tbody tr {
      transition: background var(--duration) var(--ease);
    }
    table.data-table tbody tr:hover { background: #f8fdf9; }

    .table-empty {
      text-align: center; padding: 40px 20px;
      color: var(--text-muted); font-size: 0.9rem;
    }
    .table-empty i { font-size: 2rem; opacity: .4; display: block; margin-bottom: 10px; }

    /* ─── Badges ─────────────────────────────────────────── */
    .badge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 4px 10px; border-radius: 99px; font-size: 0.72rem; font-weight: 700;
    }
    .badge-green   { background:#d1fae5; color:#065f46; border: 1px solid #a7f3d0; }
    .badge-blue    { background:#dbeafe; color:#1e40af; border: 1px solid #bfdbfe; }
    .badge-amber   { background:#fef3c7; color:#92400e; border: 1px solid #fde68a; }
    .badge-gray    { background:#f3f4f6; color:#6b7280; border: 1px solid #e5e7eb; }

    /* ─── Proof Photo Thumbnail ─────────────────────────── */
    .proof-thumb {
      width: 48px; height: 36px; object-fit: cover;
      border-radius: 6px; border: 1.5px solid var(--border);
      cursor: pointer; transition: transform .2s, box-shadow .2s;
    }
    .proof-thumb:hover { transform: scale(1.12); box-shadow: 0 4px 12px rgba(0,0,0,.2); }

    /* ─── Modal ──────────────────────────────────────────── */
    .modal-backdrop {
      position: fixed; inset: 0;
      background: rgba(8,22,13,.6);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      display: flex; align-items: center; justify-content: center;
      z-index: 1000; opacity: 0; pointer-events: none;
      transition: opacity .3s var(--ease);
    }
    .modal-backdrop.open { opacity: 1; pointer-events: auto; }

    .modal-box {
      background: var(--white);
      border-radius: var(--radius-xl);
      width: min(520px, 92vw);
      padding: 32px;
      box-shadow: var(--shadow-xl);
      transform: translateY(24px) scale(.97);
      transition: transform .35s var(--ease);
      max-height: 92vh; overflow-y: auto;
    }
    .modal-backdrop.open .modal-box { transform: translateY(0) scale(1); }

    .modal-header {
      display: flex; justify-content: space-between; align-items: center;
      margin-bottom: 24px; padding-bottom: 16px;
      border-bottom: 1px solid #eaf3ec;
    }
    .modal-title { font-size: 1.1rem; font-weight: 800; color: var(--text-dark); display: flex; align-items: center; gap: 8px; }
    .modal-close {
      width: 32px; height: 32px; border-radius: 8px;
      background: none; border: none; cursor: pointer;
      color: var(--text-muted); font-size: 1.1rem;
      display: flex; align-items: center; justify-content: center;
      transition: background .2s, color .2s;
    }
    .modal-close:hover { background: #fee2e2; color: var(--red); }

    .modal-form-group { margin-bottom: 16px; }
    .modal-form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--text-mid); margin-bottom: 6px; }
    .modal-form-group input, .modal-form-group select {
      width: 100%; padding: 11px 14px;
      border: 1.5px solid var(--border); border-radius: var(--radius-sm);
      font-family: inherit; font-size: 0.88rem; color: var(--text-dark);
      box-sizing: border-box; outline: none;
      transition: border-color .2s, box-shadow .2s; background: #f7fbf8;
    }
    .modal-form-group input:focus, .modal-form-group select:focus {
      border-color: var(--green-500); box-shadow: 0 0 0 4px rgba(47,143,70,.12); background: #fff;
    }
    .modal-form-group input[readonly] { background: #f0f7f2; color: var(--text-muted); cursor: not-allowed; }

    .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px; }

    /* ─── Info Panel (Super Admin) ──────────────────────── */
    .info-panel {
      background: linear-gradient(135deg, var(--green-50), #f0f9f3);
      border: 1.5px solid var(--green-200);
      border-radius: var(--radius-lg);
      padding: 20px;
      font-size: 0.85rem; color: var(--text-mid);
      line-height: 1.7;
    }
    .info-panel strong { color: var(--green-600); }

    /* ─── Divider ────────────────────────────────────────── */
    .divider { border: none; border-top: 1px solid #eaf3ec; margin: 20px 0; }

    /* ─── Responsive ─────────────────────────────────────── */
    @media (max-width: 900px) { .admin-main { padding: 20px 16px 40px; } }

    /* ─── Lightbox ────────────────────────────────────────── */
    #lightbox-bg {
      position: fixed; inset: 0; background: rgba(0,0,0,.85);
      display: flex; align-items: center; justify-content: center;
      z-index: 2000; opacity: 0; pointer-events: none; transition: opacity .3s;
    }
    #lightbox-bg.open { opacity: 1; pointer-events: auto; }
    #lightbox-img { max-width: 90vw; max-height: 88vh; border-radius: 12px; border: 3px solid rgba(255,255,255,.15); object-fit: contain; }
    #lightbox-close { position: absolute; top: 20px; right: 24px; color: #fff; font-size: 2rem; background: none; border: none; cursor: pointer; opacity: .7; transition: opacity .2s; }
    #lightbox-close:hover { opacity: 1; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

  <main class="admin-main">

    <!-- ─── Page Header ────────────────────────────────── -->
    <div class="page-header">
      <div class="page-header-left">
        <div class="page-icon">🚚</div>
        <div class="page-header-text">
          <h1>Usulan Bantuan Perkebunan</h1>
          <p>Kelola usulan, persetujuan, dan realisasi bantuan sarana produksi perkebunan Sulawesi Utara</p>
        </div>
      </div>
    </div>

    <!-- ─── Alert Banners ──────────────────────────────── -->
    <?php if (isset($_GET['success_bantuan'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Usulan bantuan berhasil diajukan! Menunggu persetujuan (ACC) dari Admin Provinsi.</div>
    <?php endif; ?>
    <?php if (isset($_GET['success_update'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Usulan bantuan berhasil disetujui (ACC) Provinsi! Silakan dinas daerah menyalurkan bantuan ke petani.</div>
    <?php endif; ?>
    <?php if (isset($_GET['success_salurkan'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Penyaluran bantuan berhasil dikonfirmasi beserta foto bukti serah terima!</div>
    <?php endif; ?>
    <?php if (isset($_GET['success_delete'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Usulan bantuan berhasil dibatalkan.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error_salurkan'])): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Gagal menyalurkan. Pastikan file berformat JPG/PNG/WEBP.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error_delete'])): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Gagal membatalkan usulan bantuan.</div>
    <?php endif; ?>

    <!-- ─── Stats Row ───────────────────────────────────── -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-layer-group"></i></div>
        <div class="stat-text">
          <div class="stat-value"><?= $totalBantuan ?></div>
          <div class="stat-label">Total Usulan Bantuan</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-text">
          <div class="stat-value"><?= $totalDiajukan ?></div>
          <div class="stat-label">Menunggu ACC Provinsi</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon emerald"><i class="fas fa-thumbs-up"></i></div>
        <div class="stat-text">
          <div class="stat-value"><?= $totalDisetujui ?></div>
          <div class="stat-label">Disetujui – Siap Salur</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-handshake"></i></div>
        <div class="stat-text">
          <div class="stat-value"><?= $totalDisalurkan ?></div>
          <div class="stat-label">Berhasil Disalurkan</div>
        </div>
      </div>
    </div>

    <!-- ─── Main Content Grid ─────────────────────────── -->
    <div class="content-grid">

      <!-- ══ LEFT COLUMN ═══════════════════════════════════ -->
      <aside>

        <?php if ($isAdminDaerah): ?>
        <!-- Form Usulan Baru -->
        <div class="card">
          <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-paper-plane"></i></div>
            <div>
              <h2>Ajukan Usulan Bantuan</h2>
              <p>Daftarkan usulan bantuan baru</p>
            </div>
          </div>

          <form method="post" action="spk-bantuan.php" onsubmit="return confirm('Kirim usulan bantuan ini?')">
            <input type="hidden" name="action" value="rekomendasi_bantuan">

            <div class="form-group">
              <label class="form-label">Pilih Perkebunan</label>
              <select name="perkebunan_id" id="usulan_perkebunan_id" class="form-control" required>
                <option value="">— Pilih Perkebunan —</option>
                <?php foreach ($allPerkebunan as $p): ?>
                  <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_perkebunan']) ?> &nbsp;(<?= htmlspecialchars($p['daerah']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Jenis Bantuan</label>
              <select name="jenis_bantuan" class="form-control" required>
                <option value="Bantuan Bibit Cengkeh Unggul">🌱 Bibit Cengkeh Unggul</option>
                <option value="Bantuan Bibit Pala Premium">🌿 Bibit Pala Premium</option>
                <option value="Bantuan Bibit Kelapa Dalam">🌴 Bibit Kelapa Dalam</option>
                <option value="Pupuk NPK & Kompos Organik">🧪 Pupuk NPK &amp; Kompos Organik</option>
                <option value="Mesin Pompa Air / Irigasi Lahan">💧 Mesin Pompa Air / Irigasi</option>
                <option value="Paket Gunting Pruning & Gergaji Kayu">✂️ Paket Pruning &amp; Gergaji</option>
                <option value="Peralatan Semprot Pestisida (Sprayer)">🌬️ Sprayer Pestisida</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Volume / Jumlah Paket</label>
              <input type="text" name="jumlah_bantuan" class="form-control" placeholder="Contoh: 150 Batang, 10 Karung, 1 Unit" required>
            </div>

            <div class="form-group">
              <label class="form-label">Tanggal Diusulkan</label>
              <input type="date" name="tanggal_bantuan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
              <i class="fas fa-paper-plane"></i> Kirim Usulan Bantuan
            </button>
          </form>
        </div>
        <?php endif; ?>

        <?php if ($isSuperAdmin): ?>
        <!-- Info Provinsi -->
        <div class="card">
          <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-user-shield"></i></div>
            <div>
              <h2>Otoritas Provinsi</h2>
              <p>Panel persetujuan (ACC)</p>
            </div>
          </div>
          <div class="info-panel">
            Anda login sebagai <strong>Super Admin Provinsi</strong>.<br>
            Tinjau tab <strong>Usulan Bantuan</strong> di sebelah kanan untuk menyetujui (ACC) atau menolak usulan program bantuan dari kabupaten/kota.
          </div>
        </div>
        <?php endif; ?>

        <!-- Filter Panel -->
        <div class="card">
          <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-sliders"></i></div>
            <div>
              <h2>Filter Data</h2>
              <p>Saring data berdasarkan daerah &amp; bulan</p>
            </div>
          </div>
          <form method="get" action="spk-bantuan.php">
            <div class="form-group">
              <label class="form-label">Wilayah / Kabupaten</label>
              <?php if ($isAdminDaerah): ?>
                <input type="text" class="form-control" value="<?= htmlspecialchars($userDaerah) ?>" readonly>
                <input type="hidden" name="filter_daerah" value="<?= htmlspecialchars($userDaerah) ?>">
              <?php else: ?>
                <select name="filter_daerah" class="form-control">
                  <option value="">— Semua Wilayah —</option>
                  <?php foreach(['Manado','Bitung','Tomohon','Minahasa','Minahasa Utara','Minahasa Tenggara','Minahasa Selatan','Kepulauan Sangihe','Kepulauan Talaud','Bolaang Mongondow','Bolaang Mongondow Selatan','Bolaang Mongondow Timur'] as $d): ?>
                    <option value="<?= $d ?>" <?= ($selectedDaerah===$d?'selected':'') ?>><?= $d ?></option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Bulan Pengusulan</label>
              <select name="filter_bulan" class="form-control">
                <option value="0">— Semua Bulan —</option>
                <?php foreach($bulans as $num=>$name): ?>
                  <option value="<?= $num ?>" <?= ($selectedBulan===$num?'selected':'') ?>><?= $name ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="display:flex; gap:8px;">
              <button type="submit" class="btn btn-primary" style="flex:1;"><i class="fas fa-check"></i> Terapkan</button>
              <?php if (!empty($selectedDaerah) || $selectedBulan > 0): ?>
                <a href="spk-bantuan.php" class="btn btn-ghost"><i class="fas fa-rotate-left"></i></a>
              <?php endif; ?>
            </div>
          </form>
        </div>

      </aside>

      <!-- ══ RIGHT COLUMN ══════════════════════════════════ -->
      <div>

        <!-- Map Card -->
        <div class="card">
          <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-map-location-dot"></i></div>
            <div>
              <h2>Visualisasi Geografis Penyaluran</h2>
              <p>Sebaran perkebunan berdasarkan status bantuan</p>
            </div>
          </div>
          <div class="map-wrap">
            <div id="spk-map"></div>
          </div>
          <div class="map-legend">
            <div class="map-legend-item"><span class="dot" style="background:#2f8f46"></span>Disalurkan</div>
            <div class="map-legend-item"><span class="dot" style="background:#3b82f6"></span>Disetujui</div>
            <div class="map-legend-item"><span class="dot" style="background:#f59e0b"></span>Diajukan</div>
            <div class="map-legend-item"><span class="dot" style="background:#9ca3af"></span>Belum Ada Bantuan</div>
          </div>
        </div>

        <!-- Tabs Card -->
        <div class="card">
          <div class="tabs-nav">
            <button class="tab-btn active" id="tab-btn-usulan" onclick="switchTab('usulan')">
              <i class="fas fa-clock"></i> Usulan (ACC)
              <span class="tab-badge"><?= $totalDiajukan ?></span>
            </button>
            <button class="tab-btn" id="tab-btn-realisasi" onclick="switchTab('realisasi')">
              <i class="fas fa-check-circle"></i> Realisasi &amp; Riwayat
              <span class="tab-badge"><?= $totalDisetujui + $totalDisalurkan ?></span>
            </button>
            <button class="tab-btn" id="tab-btn-perkebunan" onclick="switchTab('perkebunan')">
              <i class="fas fa-seedling"></i> Data Perkebunan
              <span class="tab-badge"><?= count($allPerkebunan) ?></span>
            </button>
          </div>

          <!-- TAB: Usulan Bantuan -->
          <div class="tab-pane active" id="tab-pane-usulan">
            <p style="font-size:.85rem; color:var(--text-muted); margin-bottom:14px;">Daftar usulan yang menunggu persetujuan (ACC) dari Admin Provinsi.</p>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:36px; text-align:center">No</th>
                    <th>Perkebunan</th>
                    <th>Kabupaten/Kota</th>
                    <th>Bantuan yang Diusulkan</th>
                    <th style="text-align:center; white-space:nowrap">Tgl Diajukan</th>
                    <th>Diusulkan Oleh</th>
                    <th style="text-align:center; width:80px">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $pendingList = array_filter($allBantuan, fn($h) => $h['status_penyaluran']==='diajukan');
                  if (empty($pendingList)):
                  ?>
                    <tr><td colspan="7"><div class="table-empty"><i class="fas fa-inbox"></i>Tidak ada usulan bantuan yang menunggu persetujuan.</div></td></tr>
                  <?php else: $idx=1; foreach($pendingList as $h): ?>
                    <tr>
                      <td style="text-align:center; font-weight:700; color:var(--text-muted)"><?= $idx++ ?></td>
                      <td><strong style="color:var(--text-dark)"><?= htmlspecialchars($h['nama_perkebunan']??'-') ?></strong></td>
                      <td><?= htmlspecialchars($h['daerah']??'-') ?></td>
                      <td>
                        <strong><?= htmlspecialchars($h['jenis_bantuan']??'-') ?></strong>
                        <br><small style="color:var(--text-muted)"><?= htmlspecialchars($h['jumlah_bantuan']??'-') ?></small>
                      </td>
                      <td style="text-align:center">
                        <span style="font-size:.8rem; font-weight:600"><?= htmlspecialchars($h['tanggal_bantuan']??'-') ?></span>
                      </td>
                      <td style="font-size:.82rem"><?= htmlspecialchars($h['diberikan_oleh']??'-') ?></td>
                      <td style="text-align:center">
                        <div class="actions-cell">
                          <?php if ($isSuperAdmin): ?>
                            <form method="post" action="spk-bantuan.php" style="margin:0;" onsubmit="return confirm('Setujui (ACC) usulan bantuan ini?')">
                              <input type="hidden" name="action" value="setujui_bantuan">
                              <input type="hidden" name="bantuan_id" value="<?= intval($h['id']) ?>">
                              <button type="submit" class="action-btn action-btn-approve" title="Setujui (ACC)"><i class="fas fa-check"></i></button>
                            </form>
                          <?php endif; ?>
                          <form method="post" action="spk-bantuan.php" style="margin:0;" onsubmit="return confirm('<?= $isSuperAdmin ? "Tolak" : "Batalkan" ?> usulan ini?')">
                            <input type="hidden" name="action" value="hapus_bantuan">
                            <input type="hidden" name="bantuan_id" value="<?= intval($h['id']) ?>">
                            <button type="submit" class="action-btn action-btn-reject" title="<?= $isSuperAdmin ? 'Tolak' : 'Batalkan' ?>"><i class="fas fa-xmark"></i></button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB: Realisasi -->
          <div class="tab-pane" id="tab-pane-realisasi">
            <p style="font-size:.85rem; color:var(--text-muted); margin-bottom:14px;">Bantuan yang disetujui dan siap disalurkan, serta riwayat bantuan yang telah berhasil disalurkan.</p>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:44px; text-align:center">No</th>
                    <th>Perkebunan</th>
                    <th>Jenis Bantuan</th>
                    <th style="text-align:center">Volume</th>
                    <th style="text-align:center">Tanggal</th>
                    <th style="text-align:center">Status</th>
                    <th style="text-align:center">Bukti Foto</th>
                    <th style="text-align:center; min-width:100px">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $realisasiList = array_filter($allBantuan, fn($h) => in_array($h['status_penyaluran'],['disetujui','disalurkan']));
                  if (empty($realisasiList)):
                  ?>
                    <tr><td colspan="8"><div class="table-empty"><i class="fas fa-box-open"></i>Belum ada realisasi bantuan perkebunan.</div></td></tr>
                  <?php else: $idx=1; foreach($realisasiList as $h):
                    $isSetujui = ($h['status_penyaluran']==='disetujui');
                    $badgeClass = $isSetujui ? 'badge-amber' : 'badge-green';
                    $badgeLabel = $isSetujui ? 'Siap Salur' : 'Disalurkan';
                  ?>
                    <tr>
                      <td style="text-align:center; font-weight:700; color:var(--text-muted)"><?= $idx++ ?></td>
                      <td>
                        <strong style="color:var(--text-dark)"><?= htmlspecialchars($h['nama_perkebunan']??'-') ?></strong>
                        <br><small style="color:var(--text-muted)"><?= htmlspecialchars($h['daerah']??'-') ?></small>
                      </td>
                      <td style="font-size:.82rem"><?= htmlspecialchars($h['jenis_bantuan']??'-') ?></td>
                      <td style="text-align:center; font-size:.82rem"><?= htmlspecialchars($h['jumlah_bantuan']??'-') ?></td>
                      <td style="text-align:center; font-size:.8rem; font-weight:600"><?= htmlspecialchars($h['tanggal_bantuan']??'-') ?></td>
                      <td style="text-align:center"><span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span></td>
                      <td style="text-align:center">
                        <?php if (!empty($h['bukti_foto'])): ?>
                          <img src="../<?= htmlspecialchars($h['bukti_foto']) ?>" class="proof-thumb" onclick="openLightbox('../<?= htmlspecialchars($h['bukti_foto']) ?>')" alt="Bukti">
                        <?php else: ?>
                          <span style="color:#ccc; font-size:.8rem">—</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center">
                        <?php if ($isSetujui && $isAdminDaerah): ?>
                          <button type="button" class="btn btn-amber btn-sm" onclick="openSalurkanModal(<?= intval($h['id']) ?>,'<?= htmlspecialchars($h['nama_perkebunan'],ENT_QUOTES) ?>','<?= htmlspecialchars($h['jenis_bantuan'],ENT_QUOTES) ?>')">
                            <i class="fas fa-truck"></i> Salurkan
                          </button>
                        <?php else: ?>
                          <span style="color:#bbb; font-size:.75rem">Terkunci</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB: Data Perkebunan -->
          <div class="tab-pane" id="tab-pane-perkebunan">
            <p style="font-size:.85rem; color:var(--text-muted); margin-bottom:14px;">Daftar perkebunan aktif dari database untuk pengusulan bantuan secara cepat.</p>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:44px; text-align:center">No</th>
                    <th>Nama Perkebunan</th>
                    <th>Komoditas</th>
                    <th>Luas</th>
                    <th>Kabupaten/Kota</th>
                    <th>Pemilik</th>
                    <th style="text-align:center; min-width:120px">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $idx=1; foreach($allPerkebunan as $p): ?>
                    <tr>
                      <td style="text-align:center; font-weight:700; color:var(--text-muted)"><?= $idx++ ?></td>
                      <td><strong style="color:var(--text-dark)"><?= htmlspecialchars($p['nama_perkebunan']??'-') ?></strong></td>
                      <td><?= htmlspecialchars($p['jenis_komoditas']??'-') ?></td>
                      <td><?= number_format($p['luas_area']??0,1) ?> ha</td>
                      <td><?= htmlspecialchars($p['daerah']??'-') ?></td>
                      <td style="font-size:.82rem"><?= htmlspecialchars($p['pemilik_nama']??'-') ?></td>
                      <td style="text-align:center">
                        <?php if ($isAdminDaerah): ?>
                          <button type="button" class="btn btn-primary btn-sm" onclick="selectPerkebunan(<?= intval($p['id']) ?>)">
                            <i class="fas fa-hand-holding-heart"></i> Usulkan
                          </button>
                        <?php else: ?>
                          <span style="color:#bbb; font-size:.75rem">Hak Daerah</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div><!-- /.card -->
      </div><!-- /.right column -->
    </div><!-- /.content-grid -->

  </main>
</div><!-- /.admin-layout -->

<!-- ─── Modal: Salurkan Bantuan ──────────────────────────── -->
<div class="modal-backdrop" id="modal-salurkan" onclick="if(event.target===this)closeSalurkan()">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title"><span style="font-size:1.3rem">🚚</span> Konfirmasi Penyaluran Bantuan</div>
      <button class="modal-close" onclick="closeSalurkan()"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="post" action="spk-bantuan.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="salurkan_bantuan">
      <input type="hidden" name="bantuan_id" id="s-id">
      <div class="modal-form-group">
        <label>Nama Perkebunan</label>
        <input type="text" id="s-nama" readonly>
      </div>
      <div class="modal-form-group">
        <label>Jenis Bantuan</label>
        <input type="text" id="s-jenis" readonly>
      </div>
      <div class="modal-form-group">
        <label for="s-jumlah">Volume Aktual yang Disalurkan</label>
        <input type="text" id="s-jumlah" name="jumlah_bantuan" placeholder="Contoh: 150 Pohon, 10 Karung…" required>
      </div>
      <div class="modal-form-group">
        <label for="s-tanggal">Tanggal Penyaluran</label>
        <input type="date" id="s-tanggal" name="tanggal_bantuan" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="modal-form-group">
        <label for="s-foto">Foto Bukti Serah Terima <span style="color:#f59e0b; font-size:.78rem">(wajib, JPG/PNG/WEBP)</span></label>
        <input type="file" id="s-foto" name="bukti_foto" accept="image/*" required style="padding:8px;">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="closeSalurkan()">Batal</button>
        <button type="submit" class="btn btn-amber"><i class="fas fa-truck"></i> Konfirmasi &amp; Salurkan</button>
      </div>
    </form>
  </div>
</div>

<!-- ─── Lightbox ─────────────────────────────────────────── -->
<div id="lightbox-bg" onclick="closeLightbox()">
  <button id="lightbox-close" onclick="closeLightbox()"><i class="fas fa-xmark"></i></button>
  <img id="lightbox-img" src="" alt="Bukti Foto">
</div>

<script>
/* ── Map Init ─────────────────────────────────────────── */
const map = L.map('spk-map', { center: [1.25, 124.9], zoom: 8, zoomControl: true });
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '© OpenStreetMap', maxZoom: 19
}).addTo(map);

const features = <?= $mapFeaturesJson ?>;
const markerGroup = L.featureGroup().addTo(map);

const colorMap = { disalurkan:'#2f8f46', disetujui:'#3b82f6', diajukan:'#f59e0b', none:'#9ca3af' };
const labelMap = { disalurkan:'Disalurkan', disetujui:'Disetujui (Siap Salur)', diajukan:'Diajukan (Menunggu ACC)', none:'Belum Ada Bantuan' };

features.forEach(f => {
  if (!f.lat || !f.lng) return;
  const color = colorMap[f.status_bantuan] || colorMap.none;
  const label = labelMap[f.status_bantuan] || labelMap.none;

  <?php if ($isAdminDaerah): ?>
  const actionBtn = `<button onclick="selectPerkebunan(${f.id})" style="margin-top:10px;width:100%;padding:6px;background:#2f8f46;color:#fff;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:inherit;">
    <i class='fas fa-hand-holding-heart'></i> Usulkan Bantuan
  </button>`;
  <?php else: ?>
  const actionBtn = '';
  <?php endif; ?>

  const marker = L.circleMarker([f.lat, f.lng], {
    radius: 10, fillColor: color, color: '#fff', weight: 2, fillOpacity: .9
  });

  marker.bindPopup(`
    <div style="font-family:'Plus Jakarta Sans',sans-serif;width:215px;font-size:.84rem;color:#344d37">
      <div style="font-weight:800;font-size:.92rem;color:#0f1f13;margin-bottom:6px;">${f.nama}</div>
      <div style="margin:2px 0"><b>Komoditas:</b> ${f.komoditas}</div>
      <div style="margin:2px 0"><b>Pemilik:</b> ${f.pemilik}</div>
      <div style="margin:2px 0"><b>Kab/Kota:</b> ${f.daerah}</div>
      <div style="margin:10px 0 2px;padding-top:8px;border-top:1px dashed #d4e8da">
        <b>Status:</b><br>
        <span style="display:inline-block;margin-top:4px;padding:3px 10px;border-radius:99px;background:${color}22;color:${color==='#f59e0b'?'#92400e':color};border:1px solid ${color};font-size:.72rem;font-weight:700">${label}</span>
      </div>
      ${actionBtn}
    </div>
  `);
  markerGroup.addLayer(marker);
});

if (markerGroup.getLayers().length > 0) {
  map.fitBounds(markerGroup.getBounds(), { padding: [30, 30] });
}

/* ── Tabs ───────────────────────────────────────────────── */
function switchTab(id) {
  ['usulan','realisasi','perkebunan'].forEach(t => {
    document.getElementById('tab-btn-' + t).classList.toggle('active', t === id);
    document.getElementById('tab-pane-' + t).classList.toggle('active', t === id);
  });
}

/* ── Perkebunan Quick-Select ────────────────────────────── */
function selectPerkebunan(id) {
  const sel = document.getElementById('usulan_perkebunan_id');
  if (!sel) return;
  sel.value = id;
  sel.scrollIntoView({ behavior:'smooth', block:'center' });
  sel.style.transition = 'box-shadow .4s';
  sel.style.boxShadow = '0 0 0 4px rgba(245,158,11,.5)';
  setTimeout(() => sel.style.boxShadow = '', 1800);
  // close popup
  map.closePopup();
}

/* ── Modal Salurkan ─────────────────────────────────────── */
function openSalurkanModal(id, nama, jenis) {
  document.getElementById('s-id').value    = id;
  document.getElementById('s-nama').value  = nama;
  document.getElementById('s-jenis').value = jenis;
  document.getElementById('s-jumlah').value= '';
  const m = document.getElementById('modal-salurkan');
  m.style.display = 'flex';
  requestAnimationFrame(() => m.classList.add('open'));
}
function closeSalurkan() {
  const m = document.getElementById('modal-salurkan');
  m.classList.remove('open');
  setTimeout(() => m.style.display = 'none', 300);
}

/* ── Lightbox ────────────────────────────────────────────── */
function openLightbox(src) {
  document.getElementById('lightbox-img').src = src;
  const lb = document.getElementById('lightbox-bg');
  lb.style.display = 'flex';
  requestAnimationFrame(() => lb.classList.add('open'));
}
function closeLightbox() {
  const lb = document.getElementById('lightbox-bg');
  lb.classList.remove('open');
  setTimeout(() => lb.style.display = 'none', 300);
}

/* ── Drag-to-Scroll for all .table-wrap ─────────────────── */
(function() {
  function enableDragScroll(el) {
    let isDown = false;
    let startX;
    let scrollLeft;

    el.style.cursor = 'grab';
    el.style.userSelect = 'none';

    el.addEventListener('mousedown', function(e) {
      // Jangan intercept klik pada tombol/form
      if (e.target.closest('button, a, input, select, form')) return;
      isDown = true;
      el.style.cursor = 'grabbing';
      startX = e.pageX - el.offsetLeft;
      scrollLeft = el.scrollLeft;
      e.preventDefault();
    });

    el.addEventListener('mouseleave', function() {
      isDown = false;
      el.style.cursor = 'grab';
    });

    el.addEventListener('mouseup', function() {
      isDown = false;
      el.style.cursor = 'grab';
    });

    el.addEventListener('mousemove', function(e) {
      if (!isDown) return;
      e.preventDefault();
      const x = e.pageX - el.offsetLeft;
      const walk = (x - startX) * 1.5;
      el.scrollLeft = scrollLeft - walk;
    });

    // Touch support (mobile swipe)
    let touchStartX = 0;
    let touchScrollLeft = 0;
    el.addEventListener('touchstart', function(e) {
      touchStartX = e.touches[0].pageX;
      touchScrollLeft = el.scrollLeft;
    }, { passive: true });

    el.addEventListener('touchmove', function(e) {
      const x = e.touches[0].pageX;
      const walk = touchStartX - x;
      el.scrollLeft = touchScrollLeft + walk;
    }, { passive: true });
  }

  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.table-wrap').forEach(function(wrap) {
      enableDragScroll(wrap);
    });

    // Re-apply setelah tab switch (karena konten bisa berubah)
    document.querySelectorAll('.tab-btn').forEach(function(btn) {
      btn.addEventListener('click', function() {
        setTimeout(function() {
          document.querySelectorAll('.table-wrap').forEach(function(wrap) {
            enableDragScroll(wrap);
          });
        }, 100);
      });
    });
  });
})();
</script>
</body>
</html>
