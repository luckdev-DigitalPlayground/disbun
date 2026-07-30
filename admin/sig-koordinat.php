<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah' || $role === 'petugas') && !empty($daerah);

if ($role === 'petugas') {
    header('Location: sig-peta.php');
    exit();
}

require_once __DIR__ . '/../includes/database-mysql.php';

$pageTitle = 'Manajemen Titik Koordinat SIG';

// Get all data
$koordinat_geojson = DatabaseMySQL::getAllKoordinatGeoJSON();
$daerah_list = DatabaseMySQL::getAllDaerah();
$perkebunan_list = DatabaseMySQL::getAllPerkebunan();

// Filter data awal jika user restricted (Admin Daerah)
if ($isRestricted) {
    // Filter koordinat
    $koordinat_geojson['features'] = array_values(array_filter($koordinat_geojson['features'], function($f) use ($daerah) {
        return strcasecmp($f['properties']['daerah'] ?? '', $daerah) === 0;
    }));

    // Filter daftar daerah agar hanya menampilkan daerah user
    $daerah_list = [$daerah];

    // Filter daftar perkebunan agar hanya menampilkan perkebunan daerah user
    $perkebunan_list = array_values(array_filter($perkebunan_list, function($p) use ($daerah) {
        return strcasecmp($p['daerah'] ?? '', $daerah) === 0;
    }));
}

// Filter options dari parameter GET
$filter_daerah = isset($_GET['daerah']) ? $_GET['daerah'] : '';
$filter_perkebunan = isset($_GET['perkebunan_id']) ? intval($_GET['perkebunan_id']) : 0;
$filter_tipe = isset($_GET['tipe_titik']) ? $_GET['tipe_titik'] : '';

// Jika user restricted, paksa daerah filternya ke daerah user tersebut
if ($isRestricted) {
    $filter_daerah = $daerah;
}

// Get filtered koordinat
if ($filter_daerah || $filter_perkebunan || $filter_tipe) {
    $filtered_features = [];
    foreach ($koordinat_geojson['features'] as $feature) {
        $props = $feature['properties'];
        
        $match_daerah = !$filter_daerah || strcasecmp($props['daerah'] ?? '', $filter_daerah) === 0;
        $match_perkebunan = !$filter_perkebunan || ($props['perkebunan_id'] ?? 0) == $filter_perkebunan;
        $match_tipe = !$filter_tipe || $props['tipe_titik'] === $filter_tipe;
        
        if ($match_daerah && $match_perkebunan && $match_tipe) {
            $filtered_features[] = $feature;
        }
    }
    $koordinat_geojson['features'] = $filtered_features;
}

$total_koordinat = count($koordinat_geojson['features']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        * { box-sizing: border-box; }

        body { margin: 0; font-family: 'Outfit', sans-serif; }

        .koordinat-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }

        /* ── Dark glass sidebar ── */
        .sig-sidebar {
            background: linear-gradient(180deg, #0d1e13 0%, #15321f 100%);
            color: #e7f2e6;
            padding: 24px 20px;
            position: sticky;
            top: 0;
            max-height: 100vh;
            overflow-y: auto;
            border-right: 1px solid rgba(255,255,255,0.06);
        }
        .sig-sidebar .brand {
            font-size: 1rem; font-weight: 700; color: #fff;
            margin-bottom: 24px; padding-bottom: 16px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex; align-items: center; gap: 8px;
        }
        .sig-sidebar nav a {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 12px; border-radius: 8px;
            color: rgba(255,255,255,0.6); margin-bottom: 4px;
            transition: all 0.2s ease; text-decoration: none; font-size: 0.88rem;
        }
        .sig-sidebar nav a:hover,
        .sig-sidebar nav a.active {
            background: rgba(90,184,108,0.15); color: #fff;
        }
        .sig-sidebar nav a.active { color: #8ceb7f; }

        /* Filter section in sidebar */
        .sidebar-section-title {
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: rgba(255,255,255,0.3);
            margin: 20px 0 10px; padding-left: 4px;
        }
        .filter-group { margin-bottom: 12px; }
        .filter-group label {
            display: block; font-size: 0.78rem; font-weight: 600;
            color: rgba(255,255,255,0.5); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .filter-group select {
            width: 100%; padding: 8px 10px;
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);
            color: #fff; border-radius: 8px; font-size: 0.85rem; font-family: inherit;
            outline: none; cursor: pointer;
        }
        .filter-group select option { background: #112618; color: #fff; }
        .filter-buttons { display: flex; gap: 8px; margin-top: 14px; }
        .btn-filter {
            flex: 1; padding: 8px; border: none; border-radius: 8px;
            font-weight: 600; cursor: pointer; font-size: 0.82rem; font-family: inherit;
            background: #2f8f46; color: #fff; transition: all 0.2s ease;
        }
        .btn-filter:hover { background: #3fa658; }
        .btn-reset {
            flex: 1; padding: 8px; border: 1px solid rgba(255,255,255,0.2); border-radius: 8px;
            font-weight: 600; cursor: pointer; font-size: 0.82rem; font-family: inherit;
            background: transparent; color: rgba(255,255,255,0.6);
            text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center;
            transition: all 0.2s ease;
        }
        .btn-reset:hover { background: rgba(255,255,255,0.08); color: #fff; }



        /* ── Main content area ── */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 28px;
            background: linear-gradient(135deg, #0d1e13 0%, #15321f 100%);
            overflow-y: auto;
            min-height: 100vh;
        }

        .content-panel {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; overflow: hidden;
            display: flex; flex-direction: column;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .panel-header {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            font-weight: 600; font-size: 0.92rem; color: #fff;
            display: flex; align-items: center; gap: 8px;
        }
        .panel-header .count-badge {
            margin-left: auto;
            font-size: 0.75rem; padding: 2px 10px; border-radius: 99px;
            background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.7);
        }
        .panel-body { flex: 1; overflow-y: auto; }

        /* Stats row */
        .stats-row {
            padding: 12px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            font-size: 0.82rem; color: rgba(255,255,255,0.5);
        }
        .stats-row strong { color: #8ceb7f; }

        /* Table */
        .table { width: 100%; border-collapse: collapse; text-align: left; }
        .table th {
            padding: 12px 20px; font-size: 0.72rem; font-weight: 600;
            color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .table td {
            padding: 12px 20px; font-size: 0.82rem;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            color: rgba(255,255,255,0.8); vertical-align: middle;
        }
        .table tbody tr:hover { background: rgba(255,255,255,0.02); }
        .table code {
            font-family: 'Courier New', monospace; font-size: 0.78rem;
            color: #8ceb7f; background: rgba(140,235,127,0.06);
            padding: 2px 6px; border-radius: 4px;
        }

        /* Tipe badges */
        /* Tipe badges matching map markers */
        .tipe-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.15);
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }
        .tipe-badge i {
            font-size: 0.8rem;
        }
        .tipe-badge.pusat {
            background: linear-gradient(135deg, #2F8F46, #2F8F46cc);
            box-shadow: 0 0 0 2px rgba(47, 143, 70, 0.25);
        }
        .tipe-badge.batas {
            background: linear-gradient(135deg, #0066cc, #0066cccc);
            box-shadow: 0 0 0 2px rgba(0, 102, 204, 0.25);
        }
        .tipe-badge.landmark {
            background: linear-gradient(135deg, #ff9800, #ff9800cc);
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.25);
        }
        .tipe-badge.akses {
            background: linear-gradient(135deg, #d32f2f, #d32f2fcc);
            box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.25);
        }

        .no-data { padding: 40px 20px; text-align: center; color: rgba(255,255,255,0.3); font-size: 0.88rem; }

        /* Map */
        #map { flex: 1; min-height: 500px; }

        @media (max-width: 1200px) {
            .main-content { grid-template-columns: 1fr; }
            .koordinat-layout { grid-template-columns: 1fr; }
            .sig-sidebar { position: relative; max-height: none; }
        }
    </style>
</head>
<body>
    <div class="koordinat-layout">
        <!-- Dark Glass Sidebar -->
        <div class="sig-sidebar">
            <div class="brand">
                <i class="fas fa-map-marked-alt" style="color:#8ceb7f"></i>
                SIG Perkebunan
            </div>
            <nav>
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="sig-peta.php"><i class="fas fa-map"></i> Peta SIG</a>
                <a href="perkebunan-form.php"><i class="fas fa-plus"></i> Tambah Perkebunan</a>
                <a href="perkebunan-manage.php"><i class="fas fa-seedling"></i> Data Perkebunan</a>
                <a href="sig-koordinat.php" class="active"><i class="fas fa-map-pin"></i> Titik Koordinat</a>
            </nav>

            <div class="sidebar-section-title">Filter Data</div>
            <form method="GET" action="">
                <div class="filter-group">
                    <label>Daerah</label>
                    <select name="daerah" <?php echo $isRestricted ? 'disabled' : ''; ?>>
                        <?php if ($isRestricted): ?>
                            <option value="<?php echo htmlspecialchars($daerah); ?>" selected><?php echo htmlspecialchars($daerah); ?></option>
                        <?php else: ?>
                            <option value="">Semua Daerah</option>
                            <?php foreach ($daerah_list as $d): ?>
                            <option value="<?php echo htmlspecialchars($d); ?>" <?php echo $filter_daerah === $d ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($d); ?>
                            </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php if ($isRestricted): ?>
                        <input type="hidden" name="daerah" value="<?php echo htmlspecialchars($daerah); ?>" />
                    <?php endif; ?>
                </div>
                <div class="filter-group">
                    <label>Perkebunan</label>
                    <select name="perkebunan_id">
                        <option value="">Semua Perkebunan</option>
                        <?php foreach ($perkebunan_list as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $filter_perkebunan == $p['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(mb_substr($p['nama_perkebunan'], 0, 22) . (mb_strlen($p['nama_perkebunan']) > 22 ? '…' : '')); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tipe Titik</label>
                    <select name="tipe_titik">
                        <option value="">Semua Tipe</option>
                        <option value="pusat" <?php echo $filter_tipe === 'pusat' ? 'selected' : ''; ?>>Pusat</option>
                        <option value="batas" <?php echo $filter_tipe === 'batas' ? 'selected' : ''; ?>>Batas</option>
                        <option value="landmark" <?php echo $filter_tipe === 'landmark' ? 'selected' : ''; ?>>Landmark</option>
                        <option value="akses" <?php echo $filter_tipe === 'akses' ? 'selected' : ''; ?>>Akses</option>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                    <a href="sig-koordinat.php" class="btn-reset">Reset</a>
                </div>
            </form>


        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Table Panel -->
            <div class="content-panel">
                <div class="panel-header">
                    <i class="fas fa-map-pin" style="color:#8ceb7f"></i>
                    Daftar Titik Koordinat
                    <span class="count-badge"><?php echo $total_koordinat; ?> titik</span>
                </div>
                <div class="stats-row">
                    Total: <strong><?php echo $total_koordinat; ?></strong> titik koordinat ditemukan
                </div>
                <div class="panel-body">
                    <?php if ($total_koordinat > 0): ?>
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Perkebunan</th>
                                        <th>Daerah</th>
                                        <th>Tipe</th>
                                        <th>Latitude</th>
                                        <th>Longitude</th>
                                        <th>Deskripsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($koordinat_geojson['features'] as $feature): ?>
                                    <?php $props = $feature['properties']; $coords = $feature['geometry']['coordinates']; ?>
                                    <tr>
                                        <td><strong style="color:#fff"><?php echo htmlspecialchars($props['nama_perkebunan']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($props['daerah'] ?? '-'); ?></td>
                                        <td>
                                            <?php
                                            $tipe = $props['tipe_titik'];
                                            $icon = 'fa-leaf';
                                            if ($tipe === 'batas') $icon = 'fa-mountain-sun';
                                            elseif ($tipe === 'landmark') $icon = 'fa-location-dot';
                                            elseif ($tipe === 'akses') $icon = 'fa-road';
                                            ?>
                                            <span class="tipe-badge <?php echo htmlspecialchars($tipe); ?>">
                                                <i class="fas <?php echo $icon; ?>"></i>
                                                <?php echo ucfirst($tipe); ?>
                                            </span>
                                        </td>
                                        <td><code><?php echo number_format($coords[1], 6); ?></code></td>
                                        <td><code><?php echo number_format($coords[0], 6); ?></code></td>
                                        <td style="color:rgba(255,255,255,0.5); font-size:0.78rem;"><?php echo htmlspecialchars($props['deskripsi'] ?? '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-map-pin" style="font-size:2rem;margin-bottom:12px;display:block;opacity:0.3"></i>
                            Tidak ada data koordinat yang sesuai filter
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Map Panel -->
            <div class="content-panel">
                <div class="panel-header">
                    <i class="fas fa-map" style="color:#64b5f6"></i>
                    Visualisasi Peta
                </div>
                <div id="map"></div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
        const map = L.map('map').setView([0.8, 124.5], 9);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors', maxZoom: 19
        }).addTo(map);

        const markerColors = {
            'pusat': '#2F8F46', 'batas': '#0066cc', 'landmark': '#ff9800', 'akses': '#d32f2f'
        };
        const markerIcons = {
            'pusat': 'fa-leaf', 'batas': 'fa-mountain-sun', 'landmark': 'fa-location-dot', 'akses': 'fa-road'
        };

        function createCustomIcon(tipe, color) {
            const iconName = markerIcons[tipe] || 'fa-leaf';
            return L.divIcon({
                html: `<div style="display:flex;align-items:center;justify-content:center;width:40px;height:40px;background:linear-gradient(135deg,${color},${color}cc);border:2px solid rgba(255,255,255,0.8);border-radius:50%;box-shadow:0 4px 12px rgba(0,0,0,0.3),0 0 0 3px ${color}40;font-size:18px;color:#fff;"><i class="fas ${iconName}"></i></div>`,
                iconSize: [40, 40], iconAnchor: [20, 40], popupAnchor: [0, -40], className: 'custom-marker'
            });
        }

        const koordinatData = <?php echo json_encode($koordinat_geojson); ?>;
        const markerGroup = L.featureGroup();

        koordinatData.features.forEach(feature => {
            const props = feature.properties;
            const coords = feature.geometry.coordinates;
            const color = markerColors[props.tipe_titik] || '#2F8F46';
            const popup = `<div style="min-width:200px;font-family:'Outfit',sans-serif;">
                <h4 style="margin:0 0 8px;color:#16311d;font-size:0.95rem;">${props.nama_perkebunan}</h4>
                <p style="margin:3px 0;font-size:0.82rem;color:#555;"><strong>Daerah:</strong> ${props.daerah}</p>
                <p style="margin:3px 0;font-size:0.82rem;color:#555;"><strong>Komoditas:</strong> ${props.jenis_komoditas}</p>
                <p style="margin:3px 0;font-size:0.82rem;color:#555;"><strong>Tipe:</strong> ${props.tipe_titik}</p>
                <p style="margin:3px 0;font-size:0.82rem;color:#555;"><strong>Koordinat:</strong> ${coords[1].toFixed(6)}, ${coords[0].toFixed(6)}</p>
                ${props.deskripsi ? `<p style="margin:6px 0 0;font-size:0.8rem;color:#777;font-style:italic;">${props.deskripsi}</p>` : ''}
            </div>`;
            markerGroup.addLayer(L.marker([coords[1], coords[0]], { icon: createCustomIcon(props.tipe_titik, color) }).bindPopup(popup));
        });

        markerGroup.addTo(map);
        if (markerGroup.getLayers().length > 0) {
            map.fitBounds(markerGroup.getBounds(), { padding: [40, 40] });
        }
        window.addEventListener('resize', () => map.invalidateSize());
    </script>
</body>
</html>
