<?php
require __DIR__ . '/../includes/config.php';
requireLogin();

require_once __DIR__ . '/../includes/database-mysql.php';

$userInfo = getUserInfo();
$role = $userInfo['role'] ?? '';
$daerah = $userInfo['daerah'] ?? '';
$isRestricted = ($role === 'admin_daerah' || $role === 'petugas') && !empty($daerah);

$pageTitle = 'Peta SIG Perkebunan';

// Get data untuk peta
$koordinat_geojson = DatabaseMySQL::getAllKoordinatGeoJSON();
$polygon_geojson = DatabaseMySQL::getAllPolygonGeoJSON();
$observasi_geojson = DatabaseMySQL::getObservasiGeoJSON();
$layers = DatabaseMySQL::getVisibleLayers();
$stats = $isRestricted ? DatabaseMySQL::getStatistikPerkebunanForDaerah($daerah) : DatabaseMySQL::getStatistikPerkebunan();
$petugas_list = DatabaseMySQL::getPetugasUsers();

// Filter data jika user memiliki hak akses terbatas (Admin Daerah & Petugas)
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

// Filter observasi untuk petugas tidak lagi dibatasi hanya tugas milik sendiri,
// agar layer indikator status (kritis & observasi lapangan) di peta petugas
// tampil sama dengan user lainnya.
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> – Disbunda Sulut</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../style.css" />
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-draw/1.0.4/leaflet.draw.css" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        /* ══ CUSTOM TRANSPARENT SCROLLBAR ═════════════════════════════ */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 99px;
            transition: background 0.2s ease;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.38);
        }
        ::-webkit-scrollbar-corner {
            background: transparent;
        }
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.18) transparent;
        }

        :root {
            --sidebar-w:  256px;
            --topbar-h:   64px;
            --bg:         #0b1e12;
            --bg-card:    rgba(255,255,255,0.035);
            --bg-card-h:  rgba(255,255,255,0.06);
            --border:     rgba(255,255,255,0.08);
            --border-g:   rgba(76,175,112,0.25);
            --green-400:  #4caf70;
            --green-500:  #2f8f46;
            --green-600:  #236b35;
            --green-700:  #1a5029;
            --gold:       #e8c55a;
            --red:        #ff6b6b;
            --text:       #e8f2e9;
            --text-muted: #7a957c;
            --radius:     16px;
            --radius-sm:  10px;
        }

        html, body {
            font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            height: 100%;
            margin: 0; padding: 0;
            overflow: hidden;
        }

        .sig-layout {
            display: grid;
            grid-template-columns: var(--sidebar-w) 1fr;
            height: 100vh;
            width: 100vw;
        }

        /* ══ TOPBAR ══════════════════════════════════ */
        .topbar {
            position: fixed;
            top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h);
            background: rgba(11,30,18,0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            z-index: 1000;
            gap: 16px;
        }

        .topbar-left { display: flex; flex-direction: column; gap: 2px; }
        .topbar-eyebrow {
            font-size: 0.7rem; font-weight: 600; letter-spacing: 0.1em;
            text-transform: uppercase; color: var(--green-400);
        }
        .topbar-title {
            font-size: 1rem; font-weight: 800; color: #fff; letter-spacing: -0.02em;
        }

        .topbar-right { display: flex; align-items: center; gap: 10px; }

        .topbar-btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 8px 16px; border-radius: var(--radius-sm);
            font-size: 0.83rem; font-weight: 600; text-decoration: none;
            cursor: pointer; transition: all 0.2s ease; border: none;
            font-family: inherit; white-space: nowrap;
        }

        .topbar-btn--primary {
            background: linear-gradient(135deg, var(--green-500), var(--green-700));
            color: #fff; box-shadow: 0 4px 14px rgba(47,143,70,0.3);
        }
        .topbar-btn--primary:hover {
            transform: translateY(-1px); box-shadow: 0 8px 20px rgba(47,143,70,0.4); filter: brightness(1.1);
        }

        .topbar-btn--ghost {
            background: rgba(255,255,255,0.05); border: 1px solid var(--border); color: var(--text);
        }
        .topbar-btn--ghost:hover {
            background: rgba(255,255,255,0.1); color: #fff;
        }

        /* ══ MAIN ════════════════════════════════════ */
        .sig-main {
            grid-column: 2;
            padding-top: var(--topbar-h);
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--bg);
            position: relative;
        }

        .sig-container {
            display: flex;
            flex: 1;
            gap: 16px;
            padding: 16px;
            overflow: hidden;
            position: relative;
        }

        /* ══ LEFT PANEL ══════════════════════════════ */
        .sig-panel {
            width: 320px;
            background: rgba(15, 38, 24, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .panel-header {
            background: linear-gradient(135deg, rgba(47,143,70,0.35) 0%, rgba(26,80,41,0.45) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            color: #fff;
            padding: 14px 18px;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
            letter-spacing: 0.01em;
        }

        .panel-content {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .stat-group {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 12px 14px;
        }

        .stat-section-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--green-400);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.88rem;
        }

        .stat-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .stat-item:first-child {
            padding-top: 0;
        }

        .stat-label {
            color: rgba(238, 248, 239, 0.85);
            font-weight: 500;
        }

        .stat-value {
            font-weight: 700;
            color: #4caf70;
            font-size: 0.92rem;
        }

        .stat-value.highlight-gold {
            color: var(--gold);
            font-size: 1rem;
        }

        .layer-item {
            padding: 7px 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.86rem;
            color: rgba(255, 255, 255, 0.9);
            transition: background 0.2s ease;
        }

        .layer-item:hover {
            background: rgba(255, 255, 255, 0.07);
        }

        .layer-toggle {
            width: 17px;
            height: 17px;
            accent-color: #4caf70;
            cursor: pointer;
        }

        .layer-color {
            width: 14px;
            height: 14px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            flex-shrink: 0;
        }

        #map {
            flex: 1;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: relative;
        }

        /* SIG Coordinates overlay box */
        .map-coords-box {
            position: absolute;
            bottom: 10px;
            left: 10px;
            background: rgba(22, 49, 29, 0.85);
            backdrop-filter: blur(4px);
            color: #fff;
            padding: 6px 12px;
            font-size: 0.78rem;
            font-family: 'Courier New', Courier, monospace;
            border-radius: 6px;
            border: 1px solid rgba(140, 235, 127, 0.25);
            z-index: 1000;
            pointer-events: none;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            transition: all 0.15s ease;
        }



        .leaflet-container {
            border-radius: 10px;
        }

        .map-toolbar {
            position: absolute;
            top: 12px;
            right: 12px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: 8px;
        }

        .map-toolbar button {
            background: #2F8F46;
            color: #fff;
            border: none;
            padding: 8px 12px;
            margin: 4px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.85rem;
            transition: background 0.2s ease;
        }

        .map-toolbar button:hover {
            background: #1f6230;
        }

        .popup-content {
            font-size: 0.9rem;
            min-width: 250px;
        }

        .popup-content h4 {
            margin: 0 0 8px 0;
            color: #16311d;
        }

        .popup-content p {
            margin: 4px 0;
            color: #666;
        }

        .popup-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .popup-actions button {
            flex: 1;
            padding: 6px 8px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .btn-view {
            background: #2F8F46;
            color: #fff;
        }

        .btn-edit {
            background: #ff9800;
            color: #fff;
        }

        .filter-section {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px;
            margin-top: 0;
        }

        .filter-section h4 {
            margin: 0 0 10px 0;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--green-400);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .filter-select {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 10px;
            background: rgba(11, 30, 18, 0.85);
            color: #ffffff;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .filter-select:focus {
            border-color: var(--green-400);
            box-shadow: 0 0 0 3px rgba(76, 175, 112, 0.2);
        }

        .filter-select option {
            background: #0f2818;
            color: #ffffff;
        }

        .filter-btn-group {
            display: flex;
            gap: 8px;
            margin-top: 4px;
        }

        .filter-button {
            flex: 1;
            padding: 9px 12px;
            background: linear-gradient(135deg, var(--green-500), var(--green-700));
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(47,143,70,0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .filter-button:hover {
            transform: translateY(-1px);
            filter: brightness(1.15);
            box-shadow: 0 6px 16px rgba(47,143,70,0.35);
        }

        .filter-button-reset {
            padding: 9px 12px;
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .filter-button-reset:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: 0.9rem;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
        }
        .btn-verify-action {
            background: linear-gradient(135deg, #2f8f46 0%, #1f5f2f 100%);
            color: #fff;
            border: none;
            padding: 4px 8px;
            font-size: 0.72rem;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 6px;
            transition: all 0.2s ease;
        }
        .btn-verify-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(47, 143, 70, 0.2);
        }
        .btn-report-action {
            width: 100%;
            background: #fff;
            color: #2f8f46;
            border: 1.5px solid #2f8f46;
            padding: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }
        .btn-report-action:hover {
            background: #2f8f46;
            color: #fff;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(22, 49, 29, 0.4);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-container {
            background: #fff;
            width: 500px;
            max-width: 90%;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(22, 49, 29, 0.15);
            overflow: hidden;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        .modal-overlay.active .modal-container {
            transform: scale(1);
        }
        .modal-header {
            background: linear-gradient(135deg, #16311d 0%, #2f8f46 100%);
            color: #fff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .modal-close {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.5rem;
            cursor: pointer;
            line-height: 1;
            padding: 0;
        }
        .modal-close:hover {
            color: #fff;
        }
        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            color: #16311d;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #dce9d7;
            border-radius: 8px;
            font-size: 0.9rem;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.2s ease;
        }
        .form-control:focus {
            border-color: #2f8f46;
        }
        .modal-footer {
            padding: 16px 20px;
            background: #f7fbf4;
            border-top: 1px solid #dce9d7;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        
        /* Detail Panel Styles */
        .detail-panel {
            width: 420px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1.5px solid #dce9d7;
            animation: slideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            flex-shrink: 0;
            height: 100%;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .detail-header {
            background: linear-gradient(135deg, #16311d 0%, #2f8f46 100%);
            color: #fff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .detail-header span {
            font-size: 1.1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .detail-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .detail-section-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: #16311d;
            border-bottom: 2px solid #e8f5e4;
            padding-bottom: 6px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        
        .detail-card {
            background: #f7fbf4;
            border: 1px solid #e8f5e4;
            border-radius: 8px;
            padding: 10px 12px;
        }
        
        .detail-card label {
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #5a7a5c;
            margin-bottom: 4px;
            font-weight: 700;
        }
        
        .detail-card span {
            font-size: 0.85rem;
            font-weight: 700;
            color: #142013;
        }
        
        .badge-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-status.aktif { background: #d4edda; color: #155724; }
        .badge-status.idle { background: #fff3cd; color: #856404; }
        .badge-status.rehabilitasi { background: #cce5ff; color: #004085; }
        
        /* Timeline for observations */
        .obs-timeline {
            position: relative;
            padding-left: 20px;
            margin-top: 10px;
        }
        .obs-timeline::before {
            content: '';
            position: absolute;
            left: 5px;
            top: 5px;
            bottom: 5px;
            width: 2px;
            background: #e8f5e4;
        }
        
        .obs-item {
            position: relative;
            margin-bottom: 20px;
        }
        .obs-item:last-child {
            margin-bottom: 0;
        }
        .obs-dot {
            position: absolute;
            left: -20px;
            top: 4px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #2f8f46;
            border: 3px solid #fff;
            box-shadow: 0 0 0 2px rgba(47, 143, 70, 0.2);
        }
        .obs-dot.hama_penyakit { background: #d32f2f; box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.2); }
        .obs-dot.iklim { background: #0288d1; box-shadow: 0 0 0 2px rgba(2, 136, 209, 0.2); }
        .obs-dot.panen { background: #fbc02d; box-shadow: 0 0 0 2px rgba(251, 192, 45, 0.2); }
        .obs-dot.kesuburan { background: #7b1fa2; box-shadow: 0 0 0 2px rgba(123, 31, 162, 0.2); }
        
        .obs-card {
            background: #fff;
            border: 1.5px solid #e8f5e4;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.2s ease;
        }
        .obs-card:hover {
            box-shadow: 0 4px 12px rgba(47, 143, 70, 0.08);
            border-color: #cce8c9;
        }
        
        .obs-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 12px;
        }
        .obs-type {
            font-size: 0.8rem;
            font-weight: 700;
            color: #16311d;
        }
        .obs-date {
            font-size: 0.72rem;
            color: #888;
            white-space: nowrap;
        }
        
        /* Highlight styling for active observation */
        .obs-card.highlight {
            border-color: #2f8f46;
            background: #f7fbf4;
            box-shadow: 0 0 12px rgba(47, 143, 70, 0.2);
            animation: pulse-border 1.5s infinite;
        }
        @keyframes pulse-border {
            0%, 100% { border-color: #2f8f46; }
            50% { border-color: #8ceb7f; }
        }
        
        /* Tabs styling for detail panel */
        .detail-tabs {
            display: flex;
            border-bottom: 2px solid #e2ebd5;
            margin-bottom: 16px;
            gap: 4px;
        }
        .tab-btn {
            flex: 1;
            background: none;
            border: none;
            padding: 10px 4px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #5a7a5c;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-bottom: 3px solid transparent;
            transition: all 0.2s ease;
        }
        .tab-btn:hover {
            color: #2f8f46;
            background: rgba(47, 143, 70, 0.03);
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
        }
        .tab-btn.active {
            color: #2f8f46;
            border-bottom-color: #2f8f46;
        }
        .tab-content {
            display: none;
            flex-direction: column;
            gap: 16px;
            animation: fadeInTab 0.25s ease-in-out;
        }
        .tab-content.active-content {
            display: flex;
        }
        @keyframes fadeInTab {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="sig-layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <div class="topbar-eyebrow">Sistem Informasi Geografis</div>
                <div class="topbar-title">Peta SIG Perkebunan</div>
            </div>
            <div class="topbar-right">
                <?php if ($role !== 'petugas'): ?>
                    <a href="perkebunan-form.php" class="topbar-btn topbar-btn--primary">
                        <i class="fas fa-plus"></i> Tambah Perkebunan
                    </a>
                    <a href="perkebunan-manage.php" class="topbar-btn topbar-btn--ghost">
                        <i class="fas fa-list"></i> Kelola Data
                    </a>
                <?php endif; ?>
                <a href="dashboard.php" class="topbar-btn topbar-btn--ghost">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="sig-main">
            <div class="sig-container">
                <!-- Left Panel: Statistics & Layers -->
                <div class="sig-panel">
                    <!-- Statistics Header -->
                    <div class="panel-header">
                        <i class="fas fa-chart-pie" style="color: var(--green-400);"></i> Statistik Perkebunan
                    </div>
                    <div class="panel-content">
                        <!-- Summary Card Group -->
                        <div class="stat-group">
                            <div class="stat-item">
                                <span class="stat-label">Total Perkebunan:</span>
                                <span class="stat-value highlight-gold"><?php echo $stats['total_perkebunan']; ?> Kebun</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Total Luas:</span>
                                <span class="stat-value highlight-gold"><?php echo number_format($stats['total_luas'], 2); ?> ha</span>
                            </div>
                        </div>

                        <!-- Per Status Group -->
                        <div class="stat-group">
                            <div class="stat-section-title">
                                <i class="fas fa-tasks"></i> Per Status
                            </div>
                            <?php foreach ($stats['per_status'] as $status => $count): ?>
                            <div class="stat-item">
                                <span class="stat-label"><?php echo ucfirst($status); ?>:</span>
                                <span class="stat-value"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Per Komoditas Group -->
                        <div class="stat-group">
                            <div class="stat-section-title">
                                <i class="fas fa-seedling"></i> Per Komoditas
                            </div>
                            <?php foreach ($stats['per_komoditas'] as $komoditas => $data): ?>
                            <div class="stat-item">
                                <span class="stat-label"><?php echo htmlspecialchars($komoditas); ?>:</span>
                                <span class="stat-value"><?php echo $data['jumlah']; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Layer Management -->
                        <div class="filter-section">
                            <h4><i class="fas fa-layer-group"></i> Layer Peta</h4>
                            <div id="layerControl">
                                <?php foreach ($layers as $layer): ?>
                                <div class="layer-item">
                                    <input type="checkbox" class="layer-toggle" id="layer-<?php echo $layer['id']; ?>" 
                                           data-layer-id="<?php echo $layer['id']; ?>" data-layer-type="<?php echo $layer['tipe_layer']; ?>"
                                           <?php echo $layer['is_visible'] ? 'checked' : ''; ?> />
                                    <div class="layer-color" style="background-color: <?php echo htmlspecialchars($layer['warna_layer']); ?>;"></div>
                                    <label for="layer-<?php echo $layer['id']; ?>" style="cursor: pointer; flex: 1; margin: 0;">
                                        <?php echo htmlspecialchars($layer['nama_layer']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Filter Section -->
                        <div class="filter-section">
                            <h4><i class="fas fa-filter"></i> Filter Perkebunan</h4>
                            <select id="filterDaerah" class="filter-select" <?php echo $isRestricted ? 'disabled' : ''; ?>>
                                <?php if ($isRestricted): ?>
                                    <option value="<?php echo htmlspecialchars($daerah); ?>" selected><?php echo htmlspecialchars($daerah); ?></option>
                                <?php else: ?>
                                    <option value="">-- Pilih Daerah --</option>
                                    <option value="Manado">Manado</option>
                                    <option value="Bitung">Bitung</option>
                                    <option value="Tomohon">Tomohon</option>
                                    <option value="Minahasa">Minahasa</option>
                                    <option value="Minahasa Utara">Minahasa Utara</option>
                                    <option value="Minahasa Tenggara">Minahasa Tenggara</option>
                                    <option value="Minahasa Selatan">Minahasa Selatan</option>
                                    <option value="Kepulauan Sangihe">Kepulauan Sangihe</option>
                                    <option value="Kepulauan Talaud">Kepulauan Talaud</option>
                                    <option value="Bolaang Mongondow">Bolaang Mongondow</option>
                                    <option value="Bolaang Mongondow Selatan">Bolaang Mongondow Selatan</option>
                                    <option value="Bolaang Mongondow Timur">Bolaang Mongondow Timur</option>
                                <?php endif; ?>
                            </select>
                            <select id="filterKomoditas" class="filter-select">
                                <option value="">-- Pilih Komoditas --</option>
                                <?php foreach ($stats['per_komoditas'] as $komoditas => $data): ?>
                                <option value="<?php echo htmlspecialchars($komoditas); ?>"><?php echo htmlspecialchars($komoditas); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="filterStatus" class="filter-select">
                                <option value="">-- Pilih Status --</option>
                                <option value="aktif">Aktif</option>
                                <option value="idle">Idle</option>
                                <option value="rehabilitasi">Rehabilitasi</option>
                            </select>
                            <select id="filterKepemilikan" class="filter-select">
                                <option value="">-- Pilih Kepemilikan --</option>
                                <option value="pemerintah">Pemerintah</option>
                                <option value="swasta">Swasta</option>
                                <option value="petani">Petani</option>
                            </select>
                            <div class="filter-btn-group">
                                <button class="filter-button" onclick="applyFilter()"><i class="fas fa-filter"></i> Terapkan</button>
                                <button class="filter-button-reset" onclick="resetFilter()"><i class="fas fa-undo"></i> Reset</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Map -->
                <div style="flex: 1; position: relative; display: flex; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <div id="map" style="flex: 1; border-radius: 0; box-shadow: none;"></div>
                    <!-- Coordinates overlay box -->
                    <div id="mapCoords" class="map-coords-box">Lat: - , Lng: -</div>
                </div>

                <!-- Right Panel: Detail Informasi Perkebunan (Sliding Sidebar) -->
                <div id="detailPanel" class="detail-panel" style="display: none;">
                    <div class="detail-header">
                        <span id="detailPanelTitle"><i class="fas fa-circle-info"></i> Detail Perkebunan</span>
                        <button class="modal-close" onclick="closeDetailPanel()" style="font-size: 1.5rem; font-weight: bold;">&times;</button>
                    </div>
                    <div id="detailPanelContent" style="flex: 1; display: flex; flex-direction: column; overflow: hidden;">
                        <!-- Content will be injected by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Observasi -->
    <div id="observasiModal" class="modal-overlay" style="display: none;">
        <div class="modal-container">
            <div class="modal-header">
                <h3><i class="fas fa-eye"></i> Laporkan Kondisi Kebun</h3>
                <button class="modal-close" onclick="closeObservationModal()">&times;</button>
            </div>
            <form id="observasiForm" onsubmit="submitObservation(event)">
                <input type="hidden" name="action" value="add_observasi">
                <input type="hidden" id="obs_report_id" name="id">
                <input type="hidden" id="obs_perkebunan_id" name="perkebunan_id">
                <input type="hidden" id="obs_latitude" name="latitude">
                <input type="hidden" id="obs_longitude" name="longitude">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Perkebunan</label>
                        <input type="text" id="obs_nama_perkebunan" class="form-control" readonly style="background: #f1f8f2;">
                    </div>
                    <div class="form-group">
                        <label>Tipe Observasi</label>
                        <select name="tipe_observasi" id="obs_tipe_observasi" class="form-control" required onchange="toggleTingkatKeparahan()">
                            <option value="kondisi_tanaman">Kondisi Tanaman</option>
                            <option value="hama_penyakit">Hama & Penyakit</option>
                            <option value="kesuburan">Kesuburan Tanah</option>
                            <option value="iklim">Iklim & Cuaca</option>
                            <option value="panen">Estimasi Panen</option>
                        </select>
                    </div>
                    <div class="form-group" id="group_tingkat_keparahan" style="display: none;">
                        <label>Tingkat Keparahan</label>
                        <select name="tingkat_keparahan" id="obs_tingkat_keparahan" class="form-control">
                            <option value="">-- Pilih Keparahan --</option>
                            <option value="rendah">Rendah (Gejala Ringan)</option>
                            <option value="sedang">Sedang (Butuh Penanganan Segera)</option>
                            <option value="tinggi">Tinggi (Kritis / Mewabah)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi Temuan Lapangan</label>
                        <textarea name="deskripsi" id="obs_deskripsi" class="form-control" rows="4" placeholder="Jelaskan kondisi tanaman, gejala hama, atau temuan lainnya secara detail..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Rekomendasi Tindakan</label>
                        <textarea name="rekomendasi" id="obs_rekomendasi" class="form-control" rows="2" placeholder="Saran tindakan (misal: pemberian pupuk NPK, penyemprotan pestisida)..."></textarea>
                    </div>
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <?php if ($role === 'petugas'): ?>
                            <input type="hidden" name="petugas_id" id="obs_petugas_id" value="<?php echo htmlspecialchars($userInfo['id'] ?? ''); ?>">
                            <input type="hidden" name="petugas_nama" id="obs_petugas_nama" value="<?php echo htmlspecialchars($userInfo['nama_lengkap'] ?? $userInfo['username'] ?? ''); ?>">
                            <input type="hidden" name="petugas_kontak" id="obs_petugas_kontak" value="<?php echo htmlspecialchars($userInfo['email'] ?? ''); ?>">

                            <div class="form-group" style="margin-top: 14px;">
                                <label style="font-weight: 700; color: #142013; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-camera" style="color: #2f8f46;"></i> Foto Real-Time Kondisi Kebun <span style="color:#ff6b6b;">*</span>
                                </label>
                                <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 10px;">
                                    <!-- Tombol Buka Kamera -->
                                    <button type="button" class="btn btn-ghost" id="btn_buka_kamera" style="border: 1.5px dashed #2f8f46; color: #2f8f46; padding: 14px; background: rgba(47,143,70,0.06); width: 100%; border-radius: 10px; font-weight: 700; cursor: pointer;" onclick="startCamera()">
                                        <i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i>
                                        Buka Kamera Saat Ini
                                    </button>

                                    <!-- Live Camera Stream Container -->
                                    <div id="camera_container" style="display:none; position:relative; border-radius:10px; overflow:hidden; border:2px solid #2f8f46; background:#000;">
                                        <video id="camera_feed" autoplay playsinline style="width: 100%; max-height: 350px; display: block; object-fit: cover;"></video>
                                        <button type="button" id="btn_snap_foto" onclick="snapPhoto()" style="position:absolute; bottom:15px; left:50%; transform:translateX(-50%); background:#2f8f46; color:#fff; border:none; border-radius:30px; padding:10px 22px; font-weight:700; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,0.4); font-size:0.95rem; display:flex; align-items:center; gap:8px;">
                                            <i class="fas fa-camera"></i> Jepret Foto
                                        </button>
                                        <button type="button" onclick="stopCamera()" style="position:absolute; top:10px; right:10px; background:rgba(0,0,0,0.65); color:#fff; border:none; border-radius:50%; width:34px; height:34px; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>

                                    <!-- Hidden input penampung Base64 foto -->
                                    <input type="hidden" name="foto" id="obs_foto_base64" required>

                                    <!-- Preview Hasil Foto -->
                                    <div id="foto_preview_container" style="display:none; position:relative; border-radius:10px; overflow:hidden; border:2px solid #2f8f46; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                        <img id="foto_preview" style="width: 100%; display: block;" alt="Preview Foto Lapangan">
                                        <button type="button" onclick="retakePhoto()" title="Ulangi Foto" style="position:absolute; top:10px; right:10px; background:rgba(0,0,0,0.65); color:#fff; border:none; border-radius:50%; width:34px; height:34px; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </div>

                                    <!-- Canvas tersembunyi untuk proses watermark -->
                                    <canvas id="foto_canvas" style="display:none;"></canvas>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="form-group" style="grid-column: span 2;">
                                <label>Tugaskan Petugas Lapangan (PPL)</label>
                                <select name="petugas_id" id="obs_petugas_id" class="form-control" required onchange="updatePetugasInfo()">
                                    <option value="">-- Pilih Petugas --</option>
                                    <?php foreach ($petugas_list as $ptg): ?>
                                        <option value="<?php echo $ptg['id']; ?>" data-nama="<?php echo htmlspecialchars($ptg['nama_lengkap']); ?>" data-kontak="<?php echo htmlspecialchars($ptg['email']); ?>">
                                            <?php echo htmlspecialchars($ptg['nama_lengkap'] . ' (' . $ptg['username'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="petugas_nama" id="obs_petugas_nama">
                                <input type="hidden" name="petugas_kontak" id="obs_petugas_kontak">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeObservationModal()">Batal</button>
                    <button type="submit" class="btn"><i class="fas fa-paper-plane"></i> Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-draw/1.0.4/leaflet.draw.js"></script>

    <script>
        const loggedInUser = <?php echo json_encode($userInfo); ?>;
        const isRestricted = <?php echo json_encode($isRestricted); ?>;
        const userDaerah = <?php echo json_encode($daerah); ?>;
        const isPetugas = <?php echo ($role === 'petugas') ? 'true' : 'false'; ?>;

        // Initialize Map
        const map = L.map('map').setView([-0.5, 123.5], 7); // Center on Sulawesi Utara

        // Add Base Layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        // Initialize FeatureGroups for different layer types
        const layerGroups = {
            perkebunan: L.featureGroup().addTo(map),
            observasi: L.featureGroup().addTo(map),
            polygon: L.featureGroup().addTo(map)
        };

        // Store all GeoJSON data
        let koordinatData = <?php echo json_encode($koordinat_geojson); ?>;
        let polygonData = <?php echo json_encode($polygon_geojson); ?>;
        let observasiData = <?php echo json_encode($observasi_geojson); ?>;

        // Marker colors matching sig-koordinat
        const markerColors = {
            'pusat': '#2F8F46', 'batas': '#0066cc', 'landmark': '#ff9800', 'akses': '#d32f2f'
        };

        // Marker icons dengan Font Awesome
        const markerIcons = {
            'pusat': 'fa-leaf',
            'batas': 'fa-mountain-sun',
            'landmark': 'fa-location-dot',
            'akses': 'fa-road'
        };

        // Function untuk membuat custom divIcon untuk koordinat
        function createCustomIcon(tipe, color = '#2F8F46') {
            const iconName = markerIcons[tipe] || 'fa-leaf';
            return L.divIcon({
                html: `
                    <div style="
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 44px;
                        height: 44px;
                        background: linear-gradient(135deg, ${color}, ${color}dd);
                        border: 3px solid #fff;
                        border-radius: 50%;
                        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3), 0 0 0 2px ${color}40;
                        cursor: pointer;
                        font-size: 22px;
                        color: #fff;
                        animation: pulse 2s infinite;
                    ">
                        <i class="fas ${iconName}"></i>
                    </div>
                    <style>
                        @keyframes pulse {
                            0%, 100% { transform: scale(1); }
                            50% { transform: scale(1.15); }
                        }
                    </style>
                `,
                iconSize: [44, 44],
                iconAnchor: [22, 44],
                popupAnchor: [0, -44],
                className: 'custom-marker'
            });
        }

        // Function untuk membuat custom divIcon untuk observasi dengan ikon sesuai tipe/status
        function createObservasiIcon(color = '#2F8F46', tipe = '', status = '') {
            let iconName = 'fa-eye'; // default
            
            if (status === 'selesai') {
                iconName = 'fa-leaf'; // Logo daun seperti biasa jika sudah terselesaikan
            } else {
                // Ikon sesuai jenis laporan kondisi yang dilaporkan
                if (tipe === 'hama_penyakit') {
                    iconName = 'fa-bug'; // Area kritis (hama & penyakit)
                } else if (tipe === 'kondisi_tanaman') {
                    iconName = 'fa-eye'; // Observasi lapangan
                } else if (tipe === 'kesuburan') {
                    iconName = 'fa-flask';
                } else if (tipe === 'iklim') {
                    iconName = 'fa-cloud-sun';
                } else if (tipe === 'panen') {
                    iconName = 'fa-wheat-awn';
                }
            }

            return L.divIcon({
                html: `
                    <div style="
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 40px;
                        height: 40px;
                        background: linear-gradient(135deg, ${color}, ${color}dd);
                        border: 3px solid #fff;
                        border-radius: 50%;
                        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3), 0 0 0 2px ${color}40;
                        cursor: pointer;
                        font-size: 20px;
                        color: #fff;
                        animation: ${status === 'selesai' ? 'none' : 'pulse 2s infinite'};
                    ">
                        <i class="fas ${iconName}"></i>
                    </div>
                    <style>
                        @keyframes pulse {
                            0%, 100% { transform: scale(1); }
                            50% { transform: scale(1.15); }
                        }
                    </style>
                `,
                iconSize: [40, 40],
                iconAnchor: [20, 40],
                popupAnchor: [0, -40],
                className: 'custom-marker-observasi'
            });
        }

        // Helper function to find active (unresolved) observations for a plantation
        function getActiveObservationForPerkebunan(perkebunanId) {
            if (!observasiData || !observasiData.features) return null;
            const activeObs = observasiData.features.filter(f => 
                parseInt(f.properties.perkebunan_id) === parseInt(perkebunanId) && 
                f.properties.status !== 'selesai'
            );
            
            if (activeObs.length === 0) {
                return null;
            }
            
            // Prioritize higher severity
            activeObs.sort((a, b) => {
                const severityRank = { 'tinggi': 3, 'sedang': 2, 'rendah': 1 };
                const rankA = severityRank[a.properties.tingkat_keparahan] || 0;
                const rankB = severityRank[b.properties.tingkat_keparahan] || 0;
                return rankB - rankA;
            });
            
            return activeObs[0].properties;
        }

        // Helper function to get color based on observation status & severity
        function getObservationColor(obsProps) {
            if (!obsProps) return null;
            if (obsProps.status === 'selesai') {
                return '#2F8F46'; // Hijau
            }
            if (obsProps.tipe_observasi === 'hama_penyakit' && obsProps.tingkat_keparahan === 'tinggi') {
                return '#d32f2f'; // Merah untuk tingkat keparahan tinggi
            }
            if (obsProps.tipe_observasi === 'hama_penyakit') {
                return '#ff9800'; // Orange untuk sedang/rendah
            }
            return '#1e88e5'; // Biru untuk tipe lainnya
        }

        // Helper function for case-insensitive trim comparison
        function matchString(str1, str2) {
            if (!str1 || !str2) return false;
            return str1.toString().trim().toLowerCase() === str2.toString().trim().toLowerCase();
        }

        // Add Koordinat Markers (Perkebunan Points)
        function addKoordinatMarkers(filterOpts = {}) {
            const { daerah, komoditas, status, kepemilikan } = filterOpts;
            layerGroups.perkebunan.clearLayers();
            const matchingIds = new Set();

            koordinatData.features.forEach(feature => {
                const props = feature.properties;
                
                // Check filters
                const matchDaerah = !daerah || matchString(props.daerah, daerah);
                const matchKomoditas = !komoditas || matchString(props.jenis_komoditas, komoditas) || matchString(props.komoditas, komoditas);
                const matchStatus = !status || matchString(props.status, status);
                const matchKepemilikan = !kepemilikan || matchString(props.kepemilikan, kepemilikan);

                if (matchDaerah && matchKomoditas && matchStatus && matchKepemilikan) {
                    matchingIds.add(parseInt(props.perkebunan_id || props.id));

                    let bantuanHtml = '';
                    if (props.bantuan && props.bantuan.length > 0) {
                        bantuanHtml += `
                            <div style="margin-top:10px; border-top:1px dashed #dce9d7; padding-top:8px;">
                                <strong style="display:block; font-size:0.8rem; color:#142013; margin-bottom:4px;"><i class="fas fa-hand-holding-heart" style="color:#2f8f46"></i> Histori Bantuan:</strong>
                                <ul style="margin:0; padding-left:14px; font-size:0.75rem; color:#5a7a5c; list-style-type:circle;">
                        `;
                        props.bantuan.forEach(b => {
                            let statusBadge = '';
                            let actionBtn = '';
                            if (b.status_penyaluran === 'diterima') {
                                statusBadge = '<span style="background:#d4edda; color:#155724; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Diterima</span>';
                            } else if (b.status_penyaluran === 'dikirim') {
                                statusBadge = '<span style="background:#fff3cd; color:#856404; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Dikirim</span>';
                                actionBtn = `<button class="btn-verify-action" onclick="confirmAidReceipt(${b.id}, '${props.nama_perkebunan.replace(/'/g, "\\'")}')">✓ Diterima</button>`;
                            } else {
                                statusBadge = '<span style="background:#e2e3e5; color:#383d41; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Rencana</span>';
                                actionBtn = `<button class="btn-verify-action" onclick="confirmAidReceipt(${b.id}, '${props.nama_perkebunan.replace(/'/g, "\\'")}')">✓ Diterima</button>`;
                            }
                            bantuanHtml += `<li style="margin-bottom:5px;"><strong>${b.jenis_bantuan}</strong> (${b.jumlah_bantuan}) - ${statusBadge} ${actionBtn}</li>`;
                        });
                        bantuanHtml += `</ul></div>`;
                    }

                    const lat = feature.geometry.coordinates[1];
                    const lng = feature.geometry.coordinates[0];
                    let canReport = true;
                    if (isPetugas) {
                        if (!props.kepemilikan || props.kepemilikan.toLowerCase() !== 'pemerintah') {
                            canReport = false;
                        }
                    }
                    const reportBtn = canReport ? `<button class="btn-report-action" onclick="openObservationModal(${props.perkebunan_id}, '${props.nama_perkebunan.replace(/'/g, "\\'")}', ${lat}, ${lng})"><i class="fas fa-eye"></i> Laporkan Kondisi Kebun</button>` : '';

                    const popup = `
                        <div class="popup-content" data-daerah="${props.daerah || ''}" data-lat="${lat}" data-lng="${lng}">
                            <h4>🌿 ${props.nama_perkebunan}</h4>
                            <p><strong>Komoditas:</strong> ${props.jenis_komoditas}</p>
                            <p><strong>Tipe Titik:</strong> ${props.tipe_titik}</p>
                            <p><strong>Koordinat:</strong> Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}</p>
                            <p>${props.deskripsi || ''}</p>
                            ${bantuanHtml}
                            ${reportBtn}
                            <div class="weather-info" style="margin-top: 10px; border-top: 1px solid #eee; padding-top: 8px;">
                                <small style="color: #888;"><i class="fas fa-spinner fa-spin"></i> Memuat cuaca...</small>
                            </div>
                        </div>
                    `;
                    
                    const activeObs = getActiveObservationForPerkebunan(props.perkebunan_id);
                    const color = activeObs ? getObservationColor(activeObs) : (markerColors[props.tipe_titik] || '#2F8F46');
                    const marker = L.marker(
                        [lat, lng],
                        {
                            icon: createCustomIcon(props.tipe_titik, color)
                        }
                    );
                    
                    marker.on('click', function() {
                        showPerkebunanDetail(props.perkebunan_id, lat, lng);
                    });

                    layerGroups.perkebunan.addLayer(marker);
                }
            });

            return matchingIds;
        }

        // Add Polygon (Digitalized Areas)
        function addPolygons(filterOpts = {}, matchingPerkebunanIds = null) {
            const { daerah } = filterOpts;
            layerGroups.polygon.clearLayers();

            polygonData.features.forEach(feature => {
                const props = feature.properties;
                const matchDaerah = !daerah || matchString(props.daerah, daerah);
                const matchId = !matchingPerkebunanIds || matchingPerkebunanIds.has(parseInt(props.perkebunan_id));

                if (matchDaerah && matchId) {
                    const activeObs = getActiveObservationForPerkebunan(props.perkebunan_id);
                    const polyColor = activeObs ? getObservationColor(activeObs) : '#9c27b0';

                    const polygon = L.geoJSON(feature, {
                        style: {
                            color: polyColor,
                            weight: 2,
                            opacity: 0.5,
                            fillOpacity: 0.2
                        }
                    });

                    polygon.on('click', function(e) {
                        const center = polygon.getBounds().getCenter();
                        showPerkebunanDetail(props.perkebunan_id, center.lat, center.lng);
                    });

                    layerGroups.polygon.addLayer(polygon);
                }
            });
        }

        // Add Observasi (Field Observations)
        function addObservasi(filterOpts = {}, matchingPerkebunanIds = null) {
            const { daerah } = filterOpts;
            layerGroups.observasi.clearLayers();
            if (!observasiData || !observasiData.features) return;

            // Filter to show only the latest observation for each plantation to prevent marker stacking/overlap
            const latestObservasiMap = {};
            observasiData.features.forEach(feature => {
                const props = feature.properties;
                const matchDaerah = !daerah || matchString(props.daerah, daerah);
                const matchId = !matchingPerkebunanIds || matchingPerkebunanIds.has(parseInt(props.perkebunan_id));

                if (matchDaerah && matchId) {
                    const perkebunanId = props.perkebunan_id;
                    const currentId = parseInt(props.id);
                    
                    if (!latestObservasiMap[perkebunanId]) {
                        latestObservasiMap[perkebunanId] = feature;
                    } else {
                        const existingId = parseInt(latestObservasiMap[perkebunanId].properties.id);
                        if (currentId > existingId) {
                            latestObservasiMap[perkebunanId] = feature;
                        }
                    }
                }
            });

            const uniqueFeatures = Object.values(latestObservasiMap);

            uniqueFeatures.forEach(feature => {
                const props = feature.properties;
                let iconColor = '#2F8F46'; // default
                
                // Color based on status and severity
                if (props.status === 'selesai') {
                    iconColor = '#2F8F46'; // Hijau untuk selesai
                } else if (props.tipe_observasi === 'hama_penyakit' && props.tingkat_keparahan === 'tinggi') {
                    iconColor = '#d32f2f'; // Merah untuk kritis
                } else if (props.tipe_observasi === 'hama_penyakit') {
                    iconColor = '#ff9800'; // Orange untuk sedang
                } else {
                    iconColor = '#1e88e5'; // Biru untuk baru/proses lainnya
                }

                let statusBadge = '';
                if (props.status === 'selesai') {
                    statusBadge = '<span style="background:#d4edda; color:#155724; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Selesai</span>';
                } else if (props.status === 'proses') {
                    statusBadge = '<span style="background:#fff3cd; color:#856404; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Proses</span>';
                } else {
                    statusBadge = '<span style="background:#f8d7da; color:#721c24; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Baru</span>';
                }

                let completionHtml = '';
                let reportBtn = '';
                if (props.status === 'selesai') {
                    completionHtml = `
                        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #ccc; font-size:0.75rem;">
                            <p style="margin: 2px 0;"><strong>Tgl Selesai:</strong> ${props.tanggal_selesai}</p>
                            <p style="margin: 2px 0; color: #8ceb7f;"><strong>Hasil:</strong> ${props.keterangan_selesai || '-'}</p>
                        </div>
                    `;
                    
                    if (!isPetugas) {
                        const lat = feature.geometry.coordinates[1];
                        const lng = feature.geometry.coordinates[0];
                        reportBtn = `
                            <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid rgba(0,0,0,0.1);">
                                <button class="btn-report-action" style="width:100%; display:inline-flex; align-items:center; justify-content:center; gap:6px; background:#2f8f46; border:none; color:#fff; padding:8px 12px; border-radius:6px; font-size:0.75rem; font-weight:600; cursor:pointer;" onclick="openObservationModal(${props.perkebunan_id}, '${props.nama_perkebunan.replace(/'/g, "\\'")}', ${lat}, ${lng})">
                                    <i class="fas fa-rotate-left"></i> Laporkan Lagi Kondisi Kebun
                                </button>
                            </div>
                        `;
                    }
                }

                const marker = L.marker(
                    [feature.geometry.coordinates[1], feature.geometry.coordinates[0]],
                    {
                        icon: createObservasiIcon(iconColor, props.tipe_observasi, props.status)
                    }
                );
                
                marker.on('click', function() {
                    showPerkebunanDetail(props.perkebunan_id, feature.geometry.coordinates[1], feature.geometry.coordinates[0], props.id);
                });

                layerGroups.observasi.addLayer(marker);
            });
        }

        // Initial load
        addKoordinatMarkers();
        addPolygons();
        addObservasi();

        // Layer toggle
        document.querySelectorAll('.layer-toggle').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const layerType = this.dataset.layerType;
                if (this.checked) {
                    map.addLayer(layerGroups[layerType]);
                } else {
                    map.removeLayer(layerGroups[layerType]);
                }
            });
        });

        // Filter functions
        function applyFilter() {
            const daerah = document.getElementById('filterDaerah').value;
            const komoditas = document.getElementById('filterKomoditas').value;
            const status = document.getElementById('filterStatus').value;
            const kepemilikan = document.getElementById('filterKepemilikan').value;

            const filterOpts = { daerah, komoditas, status, kepemilikan };

            // Apply filter to all layer groups
            const matchingIds = addKoordinatMarkers(filterOpts);
            addPolygons(filterOpts, matchingIds);
            addObservasi(filterOpts, matchingIds);

            // Calculate combined bounds to zoom to filtered features
            const combinedGroup = L.featureGroup();
            if (layerGroups.perkebunan.getLayers().length > 0) combinedGroup.addLayer(layerGroups.perkebunan);
            if (layerGroups.polygon.getLayers().length > 0) combinedGroup.addLayer(layerGroups.polygon);
            if (layerGroups.observasi.getLayers().length > 0) combinedGroup.addLayer(layerGroups.observasi);

            if (combinedGroup.getLayers().length > 0) {
                map.fitBounds(combinedGroup.getBounds(), { padding: [40, 40], maxZoom: 14 });
            } else {
                alert('Tidak ada hasil yang sesuai dengan filter yang dipilih');
            }
        }

        function resetFilter() {
            document.getElementById('filterDaerah').value = isRestricted ? userDaerah : '';
            document.getElementById('filterKomoditas').value = '';
            document.getElementById('filterStatus').value = '';
            document.getElementById('filterKepemilikan').value = '';

            addKoordinatMarkers();
            addPolygons();
            addObservasi();

            map.setView([-0.5, 123.5], 7);
        }

        // Observation & Aid Handlers
        function openObservationModal(perkebunanId, namaPerkebunan, lat, lng) {
            document.querySelector('#observasiForm input[name="action"]').value = 'add_observasi';
            document.getElementById('obs_report_id').value = '';
            
            document.getElementById('obs_perkebunan_id').value = perkebunanId;
            document.getElementById('obs_nama_perkebunan').value = namaPerkebunan;
            document.getElementById('obs_latitude').value = lat;
            document.getElementById('obs_longitude').value = lng;
            
            // reset form fields
            document.getElementById('obs_tipe_observasi').value = 'kondisi_tanaman';
            document.getElementById('obs_deskripsi').value = '';
            document.getElementById('obs_rekomendasi').value = '';
            
            if (!isPetugas) {
                if (document.getElementById('obs_petugas_id')) {
                    document.getElementById('obs_petugas_id').value = '';
                }
                document.getElementById('obs_petugas_nama').value = '';
                document.getElementById('obs_petugas_kontak').value = '';
            }
            
            toggleTingkatKeparahan();
            
            // Reset title & button text to default
            document.querySelector('#observasiModal .modal-header h3').innerHTML = '<i class="fas fa-eye"></i> Laporkan Kondisi Kebun';
            document.querySelector('#observasiForm button[type="submit"]').innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Laporan';
            
            const modal = document.getElementById('observasiModal');
            modal.style.display = 'flex';
            setTimeout(() => {
                modal.classList.add('active');
            }, 10);
        }

        function openEditObservationModal(obs) {
            document.querySelector('#observasiForm input[name="action"]').value = 'edit_observasi';
            
            document.getElementById('obs_report_id').value = obs.id;
            document.getElementById('obs_perkebunan_id').value = obs.perkebunan_id;
            document.getElementById('obs_nama_perkebunan').value = document.getElementById('detailPanelTitle').innerText.replace('🌿 ', '');
            document.getElementById('obs_latitude').value = obs.latitude;
            document.getElementById('obs_longitude').value = obs.longitude;
            
            document.getElementById('obs_tipe_observasi').value = obs.tipe_observasi;
            document.getElementById('obs_deskripsi').value = obs.deskripsi;
            document.getElementById('obs_rekomendasi').value = obs.rekomendasi || '';
            
            if (document.getElementById('obs_petugas_id')) {
                document.getElementById('obs_petugas_id').value = obs.petugas_id || '';
            }
            document.getElementById('obs_petugas_nama').value = obs.petugas_nama || '';
            document.getElementById('obs_petugas_kontak').value = obs.petugas_kontak || '';
            
            toggleTingkatKeparahan();
            if (obs.tipe_observasi === 'hama_penyakit') {
                document.getElementById('obs_tingkat_keparahan').value = obs.tingkat_keparahan || '';
            }
            
            // Change title & button text
            document.querySelector('#observasiModal .modal-header h3').innerHTML = '<i class="fas fa-edit"></i> Edit Laporan Kondisi Kebun';
            document.querySelector('#observasiForm button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
            
            const modal = document.getElementById('observasiModal');
            modal.style.display = 'flex';
            setTimeout(() => {
                modal.classList.add('active');
            }, 10);
        }

        function closeObservationModal() {
            stopCamera();
            if (document.getElementById('obs_foto_base64')) {
                document.getElementById('obs_foto_base64').value = '';
            }
            if (document.getElementById('foto_preview_container')) {
                document.getElementById('foto_preview_container').style.display = 'none';
            }
            if (document.getElementById('btn_buka_kamera')) {
                document.getElementById('btn_buka_kamera').style.display = 'block';
                document.getElementById('btn_buka_kamera').disabled = false;
                document.getElementById('btn_buka_kamera').innerHTML = '<i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Buka Kamera Saat Ini';
            }
            const modal = document.getElementById('observasiModal');
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }

        // WebRTC Real-Time Camera Functions for Petugas Observasi
        let obsCameraStream = null;

        async function startCamera() {
            const btnBuka = document.getElementById('btn_buka_kamera');
            const container = document.getElementById('camera_container');
            const video = document.getElementById('camera_feed');

            if (!btnBuka || !video) return;

            btnBuka.disabled = true;
            btnBuka.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Mengakses Kamera...';

            try {
                obsCameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: "environment" }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
                
                video.srcObject = obsCameraStream;
                await video.play();
                
                btnBuka.style.display = 'none';
                container.style.display = 'block';
            } catch (err) {
                console.error("Akses kamera gagal: ", err);
                alert('Gagal mengakses kamera. Pastikan izin kamera diberikan.');
                btnBuka.innerHTML = '<i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Coba Buka Kamera Lagi';
                btnBuka.disabled = false;
            }
        }

        function stopCamera() {
            if (obsCameraStream) {
                obsCameraStream.getTracks().forEach(track => track.stop());
                obsCameraStream = null;
            }
            const container = document.getElementById('camera_container');
            if (container) container.style.display = 'none';
            
            const fotoInput = document.getElementById('obs_foto_base64');
            const btnBuka = document.getElementById('btn_buka_kamera');
            if (btnBuka && fotoInput && !fotoInput.value) {
                btnBuka.style.display = 'block';
                btnBuka.innerHTML = '<i class="fas fa-camera-retro" style="font-size: 1.5rem; display: block; margin-bottom: 6px;"></i> Buka Kamera Saat Ini';
                btnBuka.disabled = false;
            }
        }

        function snapPhoto() {
            const video = document.getElementById('camera_feed');
            const canvas = document.getElementById('foto_canvas');
            if (!video || !canvas || !video.videoWidth) return;

            const ctx = canvas.getContext('2d');
            const width = video.videoWidth;
            const height = video.videoHeight;
            canvas.width = width;
            canvas.height = height;

            ctx.drawImage(video, 0, 0, width, height);

            const now = new Date();
            const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const dateStr = now.toLocaleDateString('id-ID', optionsDate);
            const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const timestamp = `${dateStr} - ${timeStr} WITA`;

            const scale = Math.max(1, width / 800); 
            const barHeight = 80 * scale;
            
            ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
            ctx.fillRect(0, height - barHeight, width, barHeight);

            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'left';
            ctx.shadowColor = "rgba(0,0,0,0.8)";
            ctx.shadowBlur = 4 * scale;
            
            ctx.font = `bold ${24 * scale}px "Segoe UI", Arial, sans-serif`;
            ctx.fillText('📷 Laporan Kondisi Kebun (Real-Time)', 20 * scale, height - (44 * scale));
            
            ctx.font = `${18 * scale}px "Segoe UI", Arial, sans-serif`;
            ctx.fillStyle = '#8ceb7f';
            ctx.fillText('🕒 ' + timestamp, 20 * scale, height - (15 * scale));

            const dataUrl = canvas.toDataURL('image/jpeg', 0.88);
            
            document.getElementById('obs_foto_base64').value = dataUrl;
            document.getElementById('foto_preview').src = dataUrl;
            document.getElementById('foto_preview_container').style.display = 'block';

            stopCamera();
            document.getElementById('btn_buka_kamera').style.display = 'none';
        }

        function retakePhoto() {
            document.getElementById('obs_foto_base64').value = '';
            document.getElementById('foto_preview_container').style.display = 'none';
            startCamera();
        }

        function toggleTingkatKeparahan() {
            const tipe = document.getElementById('obs_tipe_observasi').value;
            const group = document.getElementById('group_tingkat_keparahan');
            if (tipe === 'hama_penyakit') {
                group.style.display = 'block';
                document.getElementById('obs_tingkat_keparahan').setAttribute('required', 'required');
            } else {
                group.style.display = 'none';
                document.getElementById('obs_tingkat_keparahan').removeAttribute('required');
                document.getElementById('obs_tingkat_keparahan').value = '';
            }
        }

        function updatePetugasInfo() {
            const select = document.getElementById('obs_petugas_id');
            const selectedOption = select.options[select.selectedIndex];
            if (selectedOption && selectedOption.value) {
                document.getElementById('obs_petugas_nama').value = selectedOption.getAttribute('data-nama');
                document.getElementById('obs_petugas_kontak').value = selectedOption.getAttribute('data-kontak');
            } else {
                document.getElementById('obs_petugas_nama').value = '';
                document.getElementById('obs_petugas_kontak').value = '';
            }
        }

        function submitObservation(event) {
            event.preventDefault();
            const form = document.getElementById('observasiForm');
            const formData = new FormData(form);
            const action = formData.get('action');
            
            fetch('sig-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const msg = (action === 'edit_observasi') ? 'Laporan observasi berhasil diperbarui!' : 'Laporan observasi berhasil dikirim!';
                    alert(msg);
                    closeObservationModal();
                    refreshMapData();
                } else {
                    alert('Gagal mengirim laporan: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan koneksi.');
            });
        }

        function confirmAidReceipt(bantuanId, namaPerkebunan) {
            if (!confirm(`Apakah Anda yakin ingin mengkonfirmasi bantuan untuk perkebunan "${namaPerkebunan}" telah diterima di lokasi?`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'update_bantuan_status');
            formData.append('id', bantuanId);
            formData.append('status_penyaluran', 'diterima');
            
            fetch('sig-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status bantuan berhasil dikonfirmasi diterima!');
                    refreshMapData();
                } else {
                    alert('Gagal mengkonfirmasi bantuan: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan koneksi.');
            });
        }

        function refreshMapData() {
            fetch('sig-handler.php?action=get_all_geojson')
            .then(response => response.json())
            .then(res => {
                if (res.success && res.data) {
                    koordinatData = res.data.koordinat;
                    polygonData = res.data.polygon;
                    observasiData = res.data.observasi;
                    
                    // Clear existing
                    layerGroups.perkebunan.clearLayers();
                    layerGroups.polygon.clearLayers();
                    layerGroups.observasi.clearLayers();
                    
                    // Re-add
                    addKoordinatMarkers();
                    addPolygons();
                    addObservasi();
                    
                    // Refresh detailed side panel if open for this plantation
                    if (currentSelectedPerkebunanId) {
                        const targetKebun = koordinatData.features.find(f => parseInt(f.properties.perkebunan_id) === parseInt(currentSelectedPerkebunanId));
                        if (targetKebun) {
                            showPerkebunanDetail(currentSelectedPerkebunanId, targetKebun.geometry.coordinates[1], targetKebun.geometry.coordinates[0]);
                        } else {
                            showPerkebunanDetail(currentSelectedPerkebunanId);
                        }
                    }
                }
            })
            .catch(err => console.error('Error refreshing map data:', err));
        }

        // Update Coordinates overlay on mousemove
        const coordsBox = document.getElementById('mapCoords');
        map.on('mousemove', function(e) {
            coordsBox.innerHTML = `Lat: ${e.latlng.lat.toFixed(6)} , Lng: ${e.latlng.lng.toFixed(6)}`;
        });
        
        map.on('mouseout', function() {
            coordsBox.innerHTML = `Lat: - , Lng: -`;
        });



        // Detailed Side Panel Logic
        let currentSelectedPerkebunanId = null;

        function showPerkebunanDetail(perkebunanId, lat, lng, highlightObsId = null) {
            currentSelectedPerkebunanId = perkebunanId;
            
            // Show the detail panel
            const panel = document.getElementById('detailPanel');
            panel.style.display = 'flex';
            
            // Re-render Leaflet boundaries
            map.invalidateSize();
            
            if (lat && lng) {
                map.setView([lat, lng], 14);
            }
            
            const contentDiv = document.getElementById('detailPanelContent');
            contentDiv.innerHTML = `
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 300px; color: #5a7a5c;">
                    <i class="fas fa-spinner fa-spin fa-2x" style="margin-bottom: 12px; color: #2f8f46;"></i>
                    <span>Memuat informasi lengkap...</span>
                </div>
            `;
            
            // Fetch detailed JSON
            fetch(`sig-handler.php?action=get_perkebunan_json&id=${perkebunanId}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        renderPerkebunanDetail(res.data, lat, lng, highlightObsId);
                    } else {
                        contentDiv.innerHTML = `
                            <div style="padding: 20px; color: #ff5252; text-align: center;">
                                <i class="fas fa-exclamation-triangle fa-2x" style="margin-bottom: 8px;"></i>
                                <p>Gagal memuat data perkebunan: ${res.message || 'Error tidak diketahui'}</p>
                            </div>
                        `;
                    }
                })
                .catch(err => {
                    console.error(err);
                    contentDiv.innerHTML = `
                        <div style="padding: 20px; color: #ff5252; text-align: center;">
                            <i class="fas fa-wifi fa-2x" style="margin-bottom: 8px;"></i>
                            <p>Terjadi kesalahan koneksi.</p>
                        </div>
                    `;
                });
        }

        function closeDetailPanel() {
            currentSelectedPerkebunanId = null;
            document.getElementById('detailPanel').style.display = 'none';
            map.invalidateSize();
        }

        function renderPerkebunanDetail(data, lat, lng, highlightObsId = null) {
            const p = data.perkebunan;
            const obsList = data.observasi || [];
            const contentDiv = document.getElementById('detailPanelContent');
            
            // Set title
            document.getElementById('detailPanelTitle').innerHTML = `🌿 ${p.nama_perkebunan}`;
            
            // Image card (dikosongkan sesuai permintaan)
            let imageHtml = '';
            
            // Badges
            const statusClass = p.status_lahan === 'aktif' ? 'aktif' : (p.status_lahan === 'idle' ? 'idle' : 'rehabilitasi');
            const statusLabel = p.status_lahan.charAt(0).toUpperCase() + p.status_lahan.slice(1);
            const kepemilikanLabel = p.kepemilikan ? p.kepemilikan.charAt(0).toUpperCase() + p.kepemilikan.slice(1) : '-';
            
            // Owner Info
            let ownerHtml = `
                <div style="background: #f7fbf4; border: 1.5px solid #e8f5e4; border-radius: 10px; padding: 14px;">
                    <div style="font-weight: 700; color: #16311d; margin-bottom: 8px; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-user-tie" style="color: #2f8f46;"></i> Informasi Pemilik / Pengelola
                    </div>
                    <div style="font-size: 0.85rem; color: #3f5842; display: flex; flex-direction: column; gap: 6px;">
                        <div><strong>Nama:</strong> ${p.pemilik_nama || '-'}</div>
                        <div><strong>Kontak:</strong> ${p.pemilik_kontak || '-'}</div>
                        <div><strong>Email:</strong> ${p.pemilik_email || '-'}</div>
                    </div>
            `;
            if (p.pemilik_kontak) {
                let waPhone = p.pemilik_kontak.replace(/\D/g, '');
                if (waPhone.startsWith('0')) {
                    waPhone = '62' + waPhone.substring(1);
                }
                ownerHtml += `
                    <a href="https://wa.me/${waPhone}" target="_blank" style="
                        margin-top: 10px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 6px;
                        background: #25d366;
                        color: #fff;
                        border: none;
                        border-radius: 8px;
                        padding: 8px;
                        font-size: 0.8rem;
                        font-weight: 700;
                        text-decoration: none;
                        transition: background 0.2s ease;
                        box-shadow: 0 4px 8px rgba(37, 211, 102, 0.15);
                    " onmouseover="this.style.background='#1ebd5c'" onmouseout="this.style.background='#25d366'">
                        <i class="fab fa-whatsapp"></i> Hubungi via WhatsApp
                    </a>
                `;
            }
            ownerHtml += `</div>`;
            
            // Description Info
            const descHtml = `
                <div>
                    <div class="detail-section-title">
                        <i class="fas fa-file-lines"></i> Deskripsi Perkebunan
                    </div>
                    <p style="margin: 0; font-size: 0.85rem; color: #555; line-height: 1.5; text-align: justify;">
                        ${p.deskripsi || 'Tidak ada deskripsi tambahan.'}
                    </p>
                </div>
            `;
            

            
            // Aid History
            let aidHtml = '';
            if (p.bantuan && Array.isArray(p.bantuan) && p.bantuan.length > 0) {
                aidHtml += `
                    <div>
                        <div class="detail-section-title">
                            <i class="fas fa-hand-holding-heart"></i> Histori Distribusi Bantuan
                        </div>
                        <ul style="margin:0; padding-left:16px; font-size:0.8rem; color:#5a7a5c; list-style-type:square;">
                `;
                p.bantuan.forEach(b => {
                    let statusBadge = '';
                    let actionBtn = '';
                    if (b.status_penyaluran === 'diterima') {
                        statusBadge = '<span style="background:#d4edda; color:#155724; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Diterima</span>';
                    } else if (b.status_penyaluran === 'dikirim') {
                        statusBadge = '<span style="background:#fff3cd; color:#856404; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Dikirim</span>';
                        actionBtn = `<button class="btn-verify-action" onclick="confirmAidReceipt(${b.id}, '${p.nama_perkebunan.replace(/'/g, "\\'")}')">✓ Diterima</button>`;
                    } else {
                        statusBadge = '<span style="background:#e2e3e5; color:#383d41; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">Rencana</span>';
                        actionBtn = `<button class="btn-verify-action" onclick="confirmAidReceipt(${b.id}, '${p.nama_perkebunan.replace(/'/g, "\\'")}')">✓ Diterima</button>`;
                    }
                    aidHtml += `<li style="margin-bottom:6px;"><strong>${b.jenis_bantuan}</strong> (${b.jumlah_bantuan}) - ${statusBadge} ${actionBtn}</li>`;
                });
                aidHtml += `</ul></div>`;
            }
            
            // Observations/Crop Conditions
            let obsHtml = `
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e8f5e4; padding-bottom: 6px; margin-bottom: 12px;">
                        <div style="font-weight: 800; color: #16311d; font-size: 0.95rem; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-clipboard-list" style="color: #2f8f46;"></i> Laporan Kondisi Tanaman
                        </div>
                        ${(!isPetugas || (p.kepemilikan && p.kepemilikan.toLowerCase() === 'pemerintah')) ? `
                        <button onclick="openObservationModal(${p.id}, '${p.nama_perkebunan.replace(/'/g, "\\'")}', ${lat}, ${lng})" style="
                            background: #2f8f46;
                            color: #fff;
                            border: none;
                            border-radius: 6px;
                            padding: 4px 10px;
                            font-size: 0.72rem;
                            font-weight: 700;
                            cursor: pointer;
                            display: flex;
                            align-items: center;
                            gap: 4px;
                            box-shadow: 0 2px 4px rgba(47, 143, 70, 0.15);
                        ">
                            <i class="fas fa-plus"></i> Lapor Baru
                        </button>
                        ` : ''}
                    </div>
            `;
            
            if (obsList.length === 0) {
                obsHtml += `
                    <div style="text-align: center; padding: 24px; border: 1.5px dashed #dce9d7; border-radius: 10px; color: #888; font-size: 0.8rem;">
                        <i class="fas fa-clipboard-question fa-2x" style="margin-bottom: 8px; color: #c2dec5;"></i>
                        <p style="margin: 0;">Belum ada laporan kondisi / observasi lapangan.</p>
                    </div>
                `;
            } else {
                obsHtml += `<div class="obs-timeline">`;
                obsList.forEach(obs => {
                    let obsTypeLabel = '';
                    let obsDotClass = '';
                    
                    if (obs.tipe_observasi === 'kondisi_tanaman') {
                        obsTypeLabel = '🌱 Kondisi Tanaman';
                        obsDotClass = 'kondisi_tanaman';
                    } else if (obs.tipe_observasi === 'hama_penyakit') {
                        obsTypeLabel = '🪱 Hama & Penyakit';
                        obsDotClass = 'hama_penyakit';
                    } else if (obs.tipe_observasi === 'kesuburan') {
                        obsTypeLabel = '🧪 Kesuburan Tanah';
                        obsDotClass = 'kesuburan';
                    } else if (obs.tipe_observasi === 'iklim') {
                        obsTypeLabel = '☁️ Iklim & Cuaca';
                        obsDotClass = 'iklim';
                    } else if (obs.tipe_observasi === 'panen') {
                        obsTypeLabel = '🌾 Estimasi Panen';
                        obsDotClass = 'panen';
                    } else {
                        obsTypeLabel = obs.tipe_observasi;
                    }
                    
                    let severityBadge = '';
                    if (obs.tingkat_keparahan === 'tinggi') {
                        severityBadge = '<span style="background:#f8d7da; color:#721c24; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Tinggi</span>';
                    } else if (obs.tingkat_keparahan === 'sedang') {
                        severityBadge = '<span style="background:#fff3cd; color:#856404; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Sedang</span>';
                    } else if (obs.tingkat_keparahan === 'rendah') {
                        severityBadge = '<span style="background:#d4edda; color:#155724; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700; margin-left:6px;">Rendah</span>';
                    }
                    
                    let statusBadge = '';
                    if (obs.status === 'selesai') {
                        statusBadge = '<span style="background:#e2f6e9; color:#155724; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">✓ Selesai</span>';
                    } else if (obs.status === 'proses') {
                        statusBadge = '<span style="background:#fff3cd; color:#856404; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">⚠ Proses</span>';
                    } else {
                        statusBadge = '<span style="background:#f8d7da; color:#721c24; padding:2px 6px; border-radius:4px; font-size:0.65rem; font-weight:700;">⚠ Baru</span>';
                    }
                    
                    let completionDetails = '';
                    if (obs.status === 'selesai' && obs.tanggal_selesai) {
                        completionDetails = `
                            <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #dce9d7; font-size: 0.72rem; color: #2e7d32; background: #f1f8f2; padding: 6px; border-radius: 4px;">
                                <strong>Hasil Penyelesaian (${obs.tanggal_selesai}):</strong><br>
                                ${obs.keterangan_selesai || 'Selesai ditangani'}
                            </div>
                        `;
                    }
                    
                    const isHighlight = parseInt(obs.id) === parseInt(highlightObsId) ? 'highlight' : '';

                    obsHtml += `
                        <div class="obs-item" id="obs-card-${obs.id}">
                            <div class="obs-dot ${obsDotClass}"></div>
                            <div class="obs-card ${isHighlight}">
                                <div class="obs-card-header">
                                    <span class="obs-type">${obsTypeLabel} ${severityBadge}</span>
                                    <span class="obs-date">${obs.tanggal_observasi}</span>
                                </div>
                                <div style="font-size: 0.8rem; color: #555; line-height: 1.4; margin-bottom: 6px;">
                                    ${obs.deskripsi}
                                </div>
                                ${obs.rekomendasi ? `
                                <div style="font-size: 0.75rem; color: #721c24; background: #fff8f8; border: 1px solid #fbd8d8; border-radius: 6px; padding: 6px 8px; margin-bottom: 6px; font-style: italic;">
                                    <strong>Rekomendasi:</strong> ${obs.rekomendasi}
                                </div>
                                ` : ''}
                                <div style="display:flex; justify-content:space-between; align-items:center; font-size: 0.7rem; color: #777;">
                                    <span>Petugas: <strong>${obs.petugas_nama || 'Umum'}</strong></span>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        ${(loggedInUser.role !== 'petugas' && obs.status === 'baru') ? `
                                        <button class="btn-edit-obs" onclick="openEditObservationModal(${JSON.stringify(obs).replace(/"/g, '&quot;')})" style="
                                            background: none;
                                            border: 1px solid #2f8f46;
                                            color: #2f8f46;
                                            border-radius: 4px;
                                            padding: 2px 6px;
                                            font-size: 0.68rem;
                                            font-weight: 700;
                                            cursor: pointer;
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 4px;
                                            transition: all 0.2s ease;
                                        ">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        ` : ''}
                                        ${statusBadge}
                                    </div>
                                </div>
                                ${completionDetails}
                            </div>
                        </div>
                    `;
                });
                obsHtml += `</div>`;
            }
            obsHtml += `</div>`;
            
            // Assemble panel layout
            contentDiv.innerHTML = `
                <div class="detail-body">
                    ${imageHtml}
                    
                    <div class="detail-tabs">
                        <button class="tab-btn active" onclick="switchDetailTab('profil')">
                            <i class="fas fa-tree"></i> Data Perkebunan
                        </button>
                        <button class="tab-btn" onclick="switchDetailTab('laporan')">
                            <i class="fas fa-clipboard-list"></i> Laporan & Kondisi
                        </button>
                    </div>

                    <div id="tab-content-profil" class="tab-content active-content">
                        <div>
                            <div class="detail-section-title">
                                <i class="fas fa-circle-info"></i> Identitas Perkebunan
                            </div>
                            <div class="detail-grid">
                                <div class="detail-card">
                                    <label>Nama Kebun</label>
                                    <span>${p.nama_perkebunan}</span>
                                </div>
                                <div class="detail-card">
                                    <label>Komoditas</label>
                                    <span>${p.jenis_komoditas}</span>
                                </div>
                                <div class="detail-card">
                                    <label>Daerah</label>
                                    <span>${p.daerah}</span>
                                </div>
                                <div class="detail-card">
                                    <label>Luas Lahan</label>
                                    <span>${Number(p.luas_area).toLocaleString('id')} ha</span>
                                </div>
                                <div class="detail-card">
                                    <label>Status Lahan</label>
                                    <div><span class="badge-status ${statusClass}">${statusLabel}</span></div>
                                </div>
                                <div class="detail-card">
                                    <label>Kepemilikan</label>
                                    <span>${kepemilikanLabel}</span>
                                </div>
                                <div class="detail-card">
                                    <label>Tahun Tanam</label>
                                    <span>${p.tahun_tanam || '-'}</span>
                                </div>
                                <div class="detail-card">
                                    <label>Varietas</label>
                                    <span>${p.varietas || '-'}</span>
                                </div>
                            </div>
                        </div>
                        ${ownerHtml}
                        ${descHtml}
                        ${aidHtml}
                    </div>

                    <div id="tab-content-laporan" class="tab-content">
                        ${obsHtml}
                    </div>
                </div>
            `;
            
            // If highlightObsId is specified, switch to 'laporan' tab, and scroll to it
            if (highlightObsId) {
                switchDetailTab('laporan');
                setTimeout(() => {
                    const card = document.getElementById(`obs-card-${highlightObsId}`);
                    if (card) {
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }, 400);
            } else {
                switchDetailTab('profil');
            }
        }

        function switchDetailTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active-content'));
            
            if (tabName === 'profil') {
                const btn = document.querySelector('.tab-btn[onclick*="profil"]');
                if (btn) btn.classList.add('active');
                const content = document.getElementById('tab-content-profil');
                if (content) content.classList.add('active-content');
            } else if (tabName === 'laporan') {
                const btn = document.querySelector('.tab-btn[onclick*="laporan"]');
                if (btn) btn.classList.add('active');
                const content = document.getElementById('tab-content-laporan');
                if (content) content.classList.add('active-content');
            }
        }



        // Fit bounds to all layers
        if (layerGroups.perkebunan.getLayers().length > 0) {
            map.fitBounds(layerGroups.perkebunan.getBounds(), {padding: [50, 50]});
        }
    </script>
</body>
</html>
