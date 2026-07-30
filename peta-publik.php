<?php
require __DIR__ . '/includes/config.php';
$pageTitle = 'Disbunda Sulut - Peta Perkebunan';
$activePage = 'peta';
require __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
  .peta-hero {
    background: linear-gradient(135deg, #0f2818 0%, #1a3a26 25%, #0d2817 50%, #1f4a33 75%, #0f2818 100%);
    background-attachment: fixed;
    color: #fff;
    padding: 60px 0 40px;
    position: relative;
    overflow: hidden;
  }
  .peta-hero::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0; bottom: 0;
    background: radial-gradient(circle at 20% 50%, rgba(79,195,98,.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(47,143,70,.1) 0%, transparent 50%);
    pointer-events: none; z-index: 1;
  }
  .peta-hero .container { position: relative; z-index: 2; }
  .peta-hero h1 {
    color: #fff; font-size: clamp(2rem, 5vw, 3.2rem); font-weight: 800; margin-bottom: 12px;
    background: linear-gradient(135deg, #fff 0%, #d4f5d4 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
  }
  .peta-hero p { color: rgba(255,255,255,.85); font-size: 1.05rem; max-width: 650px; }

  .peta-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 0;
    height: calc(100vh - 280px);
    min-height: 560px;
    background: #f0f9ed;
  }
  .peta-sidebar {
    background: #fff;
    border-right: 1px solid #dce9d7;
    overflow-y: auto;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 16px;
  }
  .peta-sidebar h3 {
    font-size: 1rem; font-weight: 700; color: #142013;
    margin: 0 0 10px; padding-bottom: 8px;
    border-bottom: 2px solid #dce9d7;
    display: flex; align-items: center; gap: 8px;
  }
  .stat-mini {
    display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 4px;
  }
  .stat-mini-card {
    background: linear-gradient(135deg, #f0f9ed, #e8f5e4);
    border: 1px solid #dce9d7;
    border-radius: 10px; padding: 12px; text-align: center;
  }
  .stat-mini-card strong {
    display: block; font-size: 1.5rem; font-weight: 800;
    background: linear-gradient(135deg, #2f8f46, #4fc362);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
  }
  .stat-mini-card span { font-size: 0.75rem; color: #5a7a5c; font-weight: 500; }

  .filter-group { display: flex; flex-direction: column; gap: 6px; }
  .filter-group label { font-size: 0.85rem; font-weight: 600; color: #304a33; }
  .filter-group select {
    padding: 8px 10px; border: 1px solid #dce9d7; border-radius: 8px;
    font-family: inherit; font-size: 0.9rem; color: #142013;
    background: #fff; cursor: pointer;
    transition: border-color .2s ease;
  }
  .filter-group select:focus { outline: none; border-color: #2f8f46; }

  .legend-item {
    display: flex; align-items: center; gap: 8px;
    font-size: 0.85rem; color: #3f5842; margin-bottom: 6px;
  }
  .legend-dot {
    width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0;
    border: 2px solid rgba(0,0,0,.1);
  }
  .btn-reset-filter {
    background: linear-gradient(135deg, #2f8f46, #4fc362);
    color: #fff; border: none; border-radius: 8px;
    padding: 9px 14px; font-weight: 600; font-size: 0.9rem;
    cursor: pointer; width: 100%; margin-top: 4px;
    transition: all .3s ease;
  }
  .btn-reset-filter:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(47,143,70,.3); }

  #peta-publik {
    width: 100%; height: 100%;
    z-index: 0;
  }

  .info-popup .popup-title {
    font-weight: 700; font-size: 1rem; color: #142013; margin-bottom: 6px;
  }
  .info-popup .popup-badge {
    display: inline-block; padding: 2px 8px; border-radius: 99px;
    font-size: 0.75rem; font-weight: 700; margin-bottom: 8px;
  }
  .popup-badge.aktif { background: #d4edda; color: #155724; }
  .popup-badge.idle { background: #fff3cd; color: #856404; }
  .popup-badge.rehabilitasi { background: #cce5ff; color: #004085; }
  .info-popup table { width: 100%; font-size: 0.82rem; border-collapse: collapse; }
  .info-popup table td { padding: 3px 4px; color: #3f5842; }
  .info-popup table td:first-child { font-weight: 600; color: #142013; width: 40%; }

  .komoditas-list { list-style: none; padding: 0; margin: 0; }
  .komoditas-list li {
    display: flex; justify-content: space-between; align-items: center;
    padding: 5px 0; border-bottom: 1px solid #f0f0f0; font-size: 0.85rem;
  }
  .komoditas-list li:last-child { border-bottom: none; }
  .komoditas-badge {
    background: #2f8f46; color: #fff; padding: 1px 7px;
    border-radius: 99px; font-size: 0.75rem; font-weight: 700;
  }

  @media (max-width: 768px) {
    .peta-layout { grid-template-columns: 1fr; height: auto; }
    .peta-sidebar { max-height: 260px; }
    #peta-publik { height: 400px; }
  }
</style>

<main>
  <section class="peta-hero">
    <div class="container">
      <p class="breadcrumb" style="color:rgba(255,255,255,.6)">Beranda / Peta Perkebunan</p>
      <h1>🗺️ Peta Sebaran Perkebunan Sulawesi Utara</h1>
      <p>Visualisasi geografis lokasi perkebunan rakyat dan perkebunan dinas di seluruh wilayah Provinsi Sulawesi Utara secara interaktif.</p>
    </div>
  </section>

  <div class="peta-layout">
    <!-- Sidebar -->
    <aside class="peta-sidebar">

      <!-- Statistik Ringkas -->
      <div>
        <h3>📊 Statistik</h3>
        <div class="stat-mini" id="stat-container">
          <div class="stat-mini-card"><strong id="stat-total">—</strong><span>Total Perkebunan</span></div>
          <div class="stat-mini-card"><strong id="stat-luas">—</strong><span>Total Luas (ha)</span></div>
          <div class="stat-mini-card"><strong id="stat-aktif">—</strong><span>Lahan Aktif</span></div>
          <div class="stat-mini-card"><strong id="stat-komoditas">—</strong><span>Jenis Komoditas</span></div>
        </div>
      </div>

      <!-- Filter -->
      <div>
        <h3>🔍 Filter Peta</h3>
        <div class="filter-group">
          <label for="filter-komoditas">Komoditas</label>
          <select id="filter-komoditas">
            <option value="">Semua Komoditas</option>
            <option value="Kelapa">Kelapa</option>
            <option value="Cengkeh">Cengkeh</option>
            <option value="Pala">Pala</option>
            <option value="Kelapa Sawit">Kelapa Sawit</option>
            <option value="Vanili">Vanili</option>
            <option value="Kakao">Kakao</option>
          </select>
        </div>
        <div class="filter-group" style="margin-top:8px">
          <label for="filter-status">Status Lahan</label>
          <select id="filter-status">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="idle">Idle</option>
            <option value="rehabilitasi">Rehabilitasi</option>
          </select>
        </div>
        <div class="filter-group" style="margin-top:8px">
          <label for="filter-kabupaten">Kabupaten/Kota</label>
          <select id="filter-kabupaten">
            <option value="">Semua Kabupaten/Kota</option>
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
          </select>
        </div>
        <button class="btn-reset-filter" onclick="resetFilter()">🔄 Reset Filter</button>
      </div>

      <!-- Analisis Radius Spasial -->
      <div>
        <h3>🛰️ Analisis Radius</h3>
        <div class="filter-group">
          <label for="radius-select">Radius Jangkauan</label>
          <select id="radius-select">
            <option value="1">1 Kilometer</option>
            <option value="3">3 Kilometer</option>
            <option value="5" selected>5 Kilometer</option>
            <option value="10">10 Kilometer</option>
          </select>
        </div>
        <div style="font-size:0.8rem; color:#5a7a5c; margin-top:8px; line-height:1.45;">
          <i class="fas fa-info-circle" style="color:#2f8f46;"></i> Klik lokasi manapun di peta untuk melihat wilayah sebaran dan mengukur radius area perkebunan.
        </div>
        <div id="radius-result-box" style="display:none; margin-top:12px; font-size:0.85rem; background:rgba(47,143,70,0.06); padding:12px; border-radius:10px; border:1px dashed rgba(47,143,70,0.3)">
          <strong>Titik Pusat:</strong> <br><span id="radius-center-coord" style="font-family:monospace; color:#2f8f46;">-</span><br>
          <strong>Ditemukan:</strong> <strong id="radius-count-result" style="color:#2f8f46; font-size:1.1rem;">0</strong> perkebunan terdekat.
        </div>
      </div>

      <!-- Legenda -->
      <div>
        <h3>🔰 Legenda</h3>
        <div class="legend-item"><div class="legend-dot" style="background:#2f8f46"></div> Lahan Aktif</div>
        <div class="legend-item"><div class="legend-dot" style="background:#f0a300"></div> Lahan Idle</div>
        <div class="legend-item"><div class="legend-dot" style="background:#2196f3"></div> Rehabilitasi</div>
        <div class="legend-item">
          <div style="
            width: 12px; height: 12px; border-radius: 50%;
            background: radial-gradient(circle, #fff7bd 0%, #ffd700 70%, #ff8c00 100%);
            border: 1.5px solid #fff; box-shadow: 0 0 6px #ffd700;
            display: inline-block; margin-right: 4px;
          "></div> 
          Penerima Bantuan 2026
        </div>
        <div class="legend-item"><div class="legend-dot" style="background:#9c27b0;width:14px;height:3px;border-radius:2px;"></div> Area Polygon</div>
      </div>

      <!-- Top Komoditas -->
      <div>
        <h3>🌿 Top / Detail Komoditas</h3>
        <ul class="komoditas-list" id="komoditas-list">
          <li><span>Memuat...</span></li>
        </ul>
      </div>
    </aside>

    <!-- Map -->
    <div id="peta-publik"></div>
  </div>
</main>

<script>


// Inisialisasi peta
const map = L.map('peta-publik', {
  center: [1.2, 124.8],
  zoom: 8,
  zoomControl: true
});

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a> contributors',
  maxZoom: 19
}).addTo(map);

let markerLayer = L.layerGroup().addTo(map);
let polygonLayer = L.layerGroup().addTo(map);
let allData = { koordinat: { features: [] }, polygon: { features: [] } };
let statsData = {};
let currentCircle = null;
let lastClickedLatLng = null;

function getMarkerColor(status) {
  const colors = { aktif: '#2f8f46', idle: '#f0a300', rehabilitasi: '#2196f3' };
  return colors[status] || '#888';
}

function createMarker(lat, lng, color) {
  return L.circleMarker([lat, lng], {
    radius: 8, fillColor: color, color: '#fff',
    weight: 2, opacity: 1, fillOpacity: 0.9
  });
}

function createGoldGlowingIcon() {
  return L.divIcon({
    html: `
      <div class="gold-pulse-container" style="
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
      ">
        <div class="gold-pulse-ring" style="
          position: absolute;
          width: 36px;
          height: 36px;
          background-color: rgba(255, 215, 0, 0.4);
          border-radius: 50%;
          animation: gold-pulse 1.8s infinite ease-in-out;
        "></div>
        <div style="
          width: 16px;
          height: 16px;
          background: radial-gradient(circle, #fff7bd 0%, #ffd700 70%, #ff8c00 100%);
          border: 2px solid #fff;
          border-radius: 50%;
          box-shadow: 0 0 10px #ffd700, 0 0 20px #ffd700;
          z-index: 2;
        "></div>
      </div>
      <style>
        @keyframes gold-pulse {
          0% { transform: scale(0.6); opacity: 1; }
          100% { transform: scale(1.6); opacity: 0; }
        }
      </style>
    `,
    iconSize: [32, 32],
    iconAnchor: [16, 16],
    popupAnchor: [0, -10],
    className: 'gold-glow-marker'
  });
}

function renderMarkers(komoditas = '', status = '', kabupaten = '') {
  markerLayer.clearLayers();
  polygonLayer.clearLayers();

  let filtered = allData.koordinat.features.filter(f => {
    const p = f.properties;
    if (komoditas && p.jenis_komoditas !== komoditas) return false;
    if (status && p.status !== status) return false;
    if (kabupaten && p.daerah !== kabupaten) return false;
    return true;
  });

  filtered.forEach(f => {
    const [lng, lat] = f.geometry.coordinates;
    const p = f.properties;
    
    // Check if received aid in 2026
    let isGoldRecipient = false;
    if (p.bantuan && Array.isArray(p.bantuan)) {
      isGoldRecipient = p.bantuan.some(b => {
        return b.status_penyaluran === 'diterima' && b.tanggal_bantuan && b.tanggal_bantuan.substring(0, 4) === '2026';
      });
    }

    let marker;
    if (isGoldRecipient) {
      marker = L.marker([lat, lng], { icon: createGoldGlowingIcon() });
    } else {
      const color = getMarkerColor(p.status);
      marker = createMarker(lat, lng, color);
    }
    
    let recipientBadge = '';
    if (isGoldRecipient) {
      recipientBadge = `
        <div style="background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%); color: #16311d; padding: 4px 10px; border-radius: 8px; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; box-shadow: 0 2px 6px rgba(255, 215, 0, 0.4);">
          <i class="fas fa-award"></i> Penerima Bantuan 2026
        </div>
      `;
    }

    let bantuanHtml = '';
    if (p.bantuan && p.bantuan.length > 0) {
      bantuanHtml += `
        <div style="margin-top:10px; border-top:1px dashed #dce9d7; padding-top:8px;">
          <strong style="display:block; font-size:0.8rem; color:#142013; margin-bottom:4px;"><i class="fas fa-hand-holding-heart" style="color:#2f8f46"></i> Histori Bantuan:</strong>
          <ul style="margin:0; padding-left:14px; font-size:0.75rem; color:#5a7a5c; list-style-type:circle;">
      `;
      p.bantuan.forEach(b => {
        let statusBadge = '';
        if (b.status_penyaluran === 'diterima') {
          statusBadge = '<span style="background:#d4edda; color:#155724; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Diterima</span>';
        } else if (b.status_penyaluran === 'dikirim') {
          statusBadge = '<span style="background:#fff3cd; color:#856404; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Dikirim</span>';
        } else {
          statusBadge = '<span style="background:#e2e3e5; color:#383d41; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Rencana</span>';
        }
        bantuanHtml += `<li style="margin-bottom:3px;"><strong>${b.jenis_bantuan}</strong> (${b.jumlah_bantuan}) - ${statusBadge}</li>`;
      });
      bantuanHtml += `</ul></div>`;
    }

    marker.bindPopup(`
      <div class="info-popup" data-daerah="${p.daerah || ''}" data-lat="${lat}" data-lng="${lng}">
        ${recipientBadge}
        <div class="popup-title">🌿 ${p.nama_perkebunan || 'Perkebunan'}</div>
        <span class="popup-badge ${p.status || ''}">${p.status || '-'}</span>
        <table>
          <tr><td>Komoditas</td><td>${p.jenis_komoditas || '-'}</td></tr>
          <tr><td>Luas</td><td>${p.luas_area ? Number(p.luas_area).toLocaleString('id') + ' ha' : '-'}</td></tr>
          <tr><td>Daerah</td><td>${p.daerah || '-'}</td></tr>
          <tr><td>Titik</td><td>${p.tipe_titik || '-'}</td></tr>
        </table>
        ${bantuanHtml}
        <hr style="margin:8px 0; border:0; border-top:1px solid #dce9d7;" />
        <a href="cetak-profil.php?id=${p.perkebunan_id}" target="_blank" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.75rem; text-decoration: none; color: white; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-print"></i> Cetak Profil</a>

      </div>
    `, { maxWidth: 260 });
    marker.addTo(markerLayer);
  });

  // Polygon
  if (allData.polygon && allData.polygon.features) {
    allData.polygon.features.forEach(f => {
      if (!f.geometry) return;
      const p = f.properties || {};
      if (komoditas && p.jenis_komoditas !== komoditas) return;
      if (status && p.status !== status) return;
      if (kabupaten && p.daerah !== kabupaten) return;

      let isGoldRecipient = false;
      if (p.bantuan && Array.isArray(p.bantuan)) {
        isGoldRecipient = p.bantuan.some(b => {
          return b.status_penyaluran === 'diterima' && b.tanggal_bantuan && b.tanggal_bantuan.substring(0, 4) === '2026';
        });
      }

      let recipientBadge = '';
      if (isGoldRecipient) {
        recipientBadge = `
          <div style="background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%); color: #16311d; padding: 4px 10px; border-radius: 8px; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; box-shadow: 0 2px 6px rgba(255, 215, 0, 0.4);">
            <i class="fas fa-award"></i> Penerima Bantuan 2026
          </div>
        `;
      }

      let polyBantuanHtml = '';
      if (p.bantuan && p.bantuan.length > 0) {
        polyBantuanHtml += `
          <div style="margin-top:10px; border-top:1px dashed #dce9d7; padding-top:8px;">
            <strong style="display:block; font-size:0.8rem; color:#142013; margin-bottom:4px;"><i class="fas fa-hand-holding-heart" style="color:#2f8f46"></i> Histori Bantuan:</strong>
            <ul style="margin:0; padding-left:14px; font-size:0.75rem; color:#5a7a5c; list-style-type:circle;">
        `;
        p.bantuan.forEach(b => {
          let statusBadge = '';
          if (b.status_penyaluran === 'diterima') {
            statusBadge = '<span style="background:#d4edda; color:#155724; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Diterima</span>';
          } else if (b.status_penyaluran === 'dikirim') {
            statusBadge = '<span style="background:#fff3cd; color:#856404; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Dikirim</span>';
          } else {
            statusBadge = '<span style="background:#e2e3e5; color:#383d41; padding:0 4px; border-radius:4px; font-size:0.65rem; font-weight:700;">Rencana</span>';
          }
          polyBantuanHtml += `<li style="margin-bottom:3px;"><strong>${b.jenis_bantuan}</strong> (${b.jumlah_bantuan}) - ${statusBadge}</li>`;
        });
        polyBantuanHtml += `</ul></div>`;
      }

      const poly = L.geoJSON(f, {
        style: isGoldRecipient ? { color: '#ffa500', weight: 3, fillOpacity: 0.25, fillColor: '#ffd700' } : { color: '#9c27b0', weight: 2, fillOpacity: 0.15, fillColor: '#9c27b0' }
      });
      const bounds = poly.getBounds();
      const center = bounds.isValid() ? bounds.getCenter() : { lat: 1.2, lng: 124.8 };
      poly.bindPopup(`
        <div class="info-popup" data-daerah="${p.daerah || ''}" data-lat="${center.lat}" data-lng="${center.lng}">
          ${recipientBadge}
          <div class="popup-title">📍 ${p.nama_perkebunan || 'Area'}</div>
          <table>
            <tr><td>Luas Terukur</td><td>${p.luas_terukur ? Number(p.luas_terukur).toLocaleString('id') + ' ha' : '-'}</td></tr>
          </table>
          ${polyBantuanHtml}

        </div>
      `);
      poly.addTo(polygonLayer);
    });
  }

  // Auto fit bounds
  const allMarkers = [...markerLayer.getLayers(), ...polygonLayer.getLayers()];
  if (allMarkers.length > 0 && !lastClickedLatLng) {
    const group = L.featureGroup(allMarkers);
    map.fitBounds(group.getBounds().pad(0.1));
  }
}

function updateStats() {
  document.getElementById('stat-total').textContent = statsData.total_perkebunan ?? '—';
  document.getElementById('stat-luas').textContent = statsData.total_luas
    ? Number(statsData.total_luas).toLocaleString('id', {maximumFractionDigits: 0}) : '—';
  const aktif = (statsData.per_status && statsData.per_status.aktif) ? statsData.per_status.aktif.jumlah ?? 0 : '—';
  document.getElementById('stat-aktif').textContent = aktif;
  const komoditasCount = statsData.per_komoditas ? Object.keys(statsData.per_komoditas).length : '—';
  document.getElementById('stat-komoditas').textContent = komoditasCount;

  // Top komoditas list
  const list = document.getElementById('komoditas-list');
  if (statsData.per_komoditas && Object.keys(statsData.per_komoditas).length > 0) {
    const sorted = Object.entries(statsData.per_komoditas)
      .sort((a, b) => (b[1].luas || 0) - (a[1].luas || 0));
    list.innerHTML = sorted.map(([k, v]) =>
      `<li><span>${k}</span><span class="komoditas-badge">${v.jumlah || 0}</span></li>`
    ).join('');
  } else {
    list.innerHTML = '<li><span style="color:#888">Belum ada data</span></li>';
  }
}

async function loadData() {
  try {
    // Load GeoJSON data
    const geoRes = await fetch('admin/sig-handler.php?action=get_all_geojson&json=1');
    const geoData = await geoRes.json();
    if (geoData.success) {
      allData = geoData.data;
    }

    // Load statistics
    const statRes = await fetch('admin/sig-handler.php?action=get_statistics&json=1');
    const statData = await statRes.json();
    if (statData.success) {
      statsData = statData.data;
      updateStats();
    }
    renderMarkers();
  } catch (e) {
    console.log('Data SIG tidak tersedia atau belum ada di database:', e);
    markerLayer.clearLayers();
    document.getElementById('stat-total').textContent = '0';
    document.getElementById('stat-luas').textContent = '0';
    document.getElementById('stat-aktif').textContent = '0';
    document.getElementById('stat-komoditas').textContent = '0';
    document.getElementById('komoditas-list').innerHTML = '<li><span style="color:#888">Belum ada data perkebunan</span></li>';
  }
}

// Analisis Radius / Proximity
async function searchByRadius(lat, lng, radius) {
  document.getElementById('radius-center-coord').textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
  document.getElementById('radius-result-box').style.display = 'block';

  if (currentCircle) {
    map.removeLayer(currentCircle);
  }

  currentCircle = L.circle([lat, lng], {
    radius: radius * 1000,
    color: '#e53935',
    fillColor: '#ff8a80',
    fillOpacity: 0.15,
    weight: 2
  }).addTo(map);

  try {
    const res = await fetch(`admin/sig-handler.php?action=search_by_distance&lat=${lat}&lng=${lng}&radius=${radius}`);
    const result = await res.json();
    if (result.success) {
      const listData = result.data || [];
      document.getElementById('radius-count-result').textContent = listData.length;

      // Render khusus data radius
      markerLayer.clearLayers();
      polygonLayer.clearLayers();

      listData.forEach(p => {
        const plat = parseFloat(p.latitude);
        const plng = parseFloat(p.longitude);
        if (!plat || !plng) return;

        // Find if this perkebunan is a gold recipient from allData
        let isGoldRecipient = false;
        if (allData && allData.koordinat && allData.koordinat.features) {
          const matchingFeature = allData.koordinat.features.find(f => Number(f.properties.perkebunan_id) === Number(p.id));
          if (matchingFeature && matchingFeature.properties.bantuan) {
            isGoldRecipient = matchingFeature.properties.bantuan.some(b => {
              return b.status_penyaluran === 'diterima' && b.tanggal_bantuan && b.tanggal_bantuan.substring(0, 4) === '2026';
            });
          }
        }

        let marker;
        if (isGoldRecipient) {
          marker = L.marker([plat, plng], { icon: createGoldGlowingIcon() });
        } else {
          const color = getMarkerColor(p.status_lahan);
          marker = createMarker(plat, plng, color);
        }

        let recipientBadge = '';
        if (isGoldRecipient) {
          recipientBadge = `
            <div style="background: linear-gradient(135deg, #ffd700 0%, #ffa500 100%); color: #16311d; padding: 4px 10px; border-radius: 8px; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 8px; box-shadow: 0 2px 6px rgba(255, 215, 0, 0.4);">
              <i class="fas fa-award"></i> Penerima Bantuan 2026
            </div>
          `;
        }

        marker.bindPopup(`
          <div class="info-popup" data-daerah="${p.daerah || ''}" data-lat="${plat}" data-lng="${plng}">
            ${recipientBadge}
            <div class="popup-title">🌿 ${p.nama_perkebunan}</div>
            <span class="popup-badge ${p.status_lahan}">${p.status_lahan}</span>
            <table>
              <tr><td>Komoditas</td><td>${p.jenis_komoditas}</td></tr>
              <tr><td>Luas</td><td>${p.luas_area} ha</td></tr>
              <tr><td>Daerah</td><td>${p.daerah}</td></tr>
              <tr><td>Jarak</td><td><strong>${Number(p.jarak_km).toFixed(2)} km</strong> dari pusat</td></tr>
            </table>
            <hr style="margin:8px 0; border:0; border-top:1px solid #dce9d7;" />
            <a href="cetak-profil.php?id=${p.id}" target="_blank" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.75rem; text-decoration: none; color: white; display: inline-flex; align-items: center; gap: 4px;"><i class="fas fa-print"></i> Cetak Profil</a>

          </div>
        `, { maxWidth: 260 });
        marker.addTo(markerLayer);
      });

      // Update sidebar listing
      const list = document.getElementById('komoditas-list');
      if (listData.length > 0) {
        list.innerHTML = '<li><span style="color:#2f8f46; font-weight:800;"><i class="fas fa-compass"></i> Terdekat (' + radius + ' km)</span></li>' + 
          listData.slice(0, 8).map(p => `<li><span>${p.nama_perkebunan}</span><span class="komoditas-badge" style="background:#e53935">${Number(p.jarak_km).toFixed(1)} km</span></li>`).join('');
      } else {
        list.innerHTML = '<li><span style="color:#888">Tidak ada perkebunan dalam radius ini</span></li>';
      }
    }
  } catch (e) {
    console.error("Gagal melakukan pencarian spasial:", e);
  }
}

function resetFilter() {
  document.getElementById('filter-komoditas').value = '';
  document.getElementById('filter-status').value = '';
  document.getElementById('filter-kabupaten').value = '';
  
  if (currentCircle) {
    map.removeLayer(currentCircle);
    currentCircle = null;
  }
  lastClickedLatLng = null;
  document.getElementById('radius-result-box').style.display = 'none';

  loadData();
}

function applyAllFilters() {
  // Clear radius search when applying custom filters
  if (currentCircle) {
    map.removeLayer(currentCircle);
    currentCircle = null;
  }
  lastClickedLatLng = null;
  document.getElementById('radius-result-box').style.display = 'none';

  const komoditas = document.getElementById('filter-komoditas').value;
  const status = document.getElementById('filter-status').value;
  const kabupaten = document.getElementById('filter-kabupaten').value;
  renderMarkers(komoditas, status, kabupaten);
}

document.getElementById('filter-komoditas').addEventListener('change', applyAllFilters);
document.getElementById('filter-status').addEventListener('change', applyAllFilters);
document.getElementById('filter-kabupaten').addEventListener('change', applyAllFilters);

// Click Map Event untuk Radius
map.on('click', function(e) {
  lastClickedLatLng = e.latlng;
  const radius = parseFloat(document.getElementById('radius-select').value);
  searchByRadius(e.latlng.lat, e.latlng.lng, radius);
});

// Update Radius Select Event
document.getElementById('radius-select').addEventListener('change', function() {
  if (lastClickedLatLng) {
    searchByRadius(lastClickedLatLng.lat, lastClickedLatLng.lng, parseFloat(this.value));
  }
});



loadData();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
