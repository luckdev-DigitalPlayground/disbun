<?php
require __DIR__ . '/../includes/config.php';
requireLogin();
redirect('dashboard.php');

// Get data untuk daerah spesifik
$perkebunan_list = USE_MYSQL ? DatabaseMySQL::getPerkebunanByDaerah($daerah) : [];
$observasi_list = USE_MYSQL ? DatabaseMySQL::getObservasiByDaerah($daerah, 10) : [];
$stats = USE_MYSQL ? DatabaseMySQL::getStatistikPerkebunanByDaerah($daerah) : [];

$pageTitle = 'Dashboard Admin Daerah ' . $daerah;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        body {
            background: #f7fbf4;
        }
        
        .admin-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }

        .admin-sidebar {
            background: #16311d;
            color: #e7f2e6;
            padding: 20px;
            position: sticky;
            top: 0;
            max-height: 100vh;
            overflow-y: auto;
        }

        .admin-sidebar h2 {
            font-size: 1.1rem;
            margin-bottom: 20px;
            border-bottom: 2px solid rgba(79, 195, 98, 0.3);
            padding-bottom: 12px;
            color: #fff;
        }

        .admin-sidebar nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border-radius: 8px;
            color: #cce0ce;
            margin-bottom: 8px;
            transition: all 0.2s ease;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .admin-sidebar nav a:hover,
        .admin-sidebar nav a.active {
            background: rgba(79, 195, 98, 0.3);
            color: #4fc362;
        }

        .sidebar-header {
            background: rgba(79, 195, 98, 0.1);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            border-left: 4px solid #4fc362;
        }

        .sidebar-header p {
            margin: 0 0 6px 0;
            font-size: 0.85rem;
            color: #a8c9a7;
        }

        .sidebar-header strong {
            display: block;
            color: #fff;
            font-size: 0.95rem;
        }

        .admin-main {
            padding: 24px;
            overflow-y: auto;
        }

        .page-header {
            background: linear-gradient(135deg, #0f2818 0%, #1a3a26 100%);
            color: #fff;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(31, 95, 47, 0.15);
        }

        .page-header h1 {
            margin: 0 0 8px 0;
            font-size: 1.8rem;
            font-weight: 800;
        }

        .page-header p {
            margin: 0;
            color: rgba(255, 255, 255, 0.8);
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #fff;
            border: 1px solid #dce9d7;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            box-shadow: 0 8px 24px rgba(31, 95, 47, 0.12);
            transform: translateY(-2px);
            border-color: #2f8f46;
        }

        .stat-card-icon {
            font-size: 2rem;
            color: #2f8f46;
            margin-bottom: 12px;
        }

        .stat-card-label {
            color: #5e6b5d;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }

        .stat-card-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f2818;
        }

        .content-section {
            background: #fff;
            border: 1px solid #dce9d7;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0f2818;
            margin: 0 0 16px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #2f8f46;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .table thead {
            background: #f5f5f5;
            border-bottom: 2px solid #dce9d7;
        }

        .table th {
            padding: 12px;
            text-align: left;
            font-weight: 700;
            color: #0f2818;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .table tbody tr:hover {
            background: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .badge-aktif {
            background: #d4edda;
            color: #155724;
        }

        .badge-idle {
            background: #fff3cd;
            color: #664d03;
        }

        .badge-rehabilitasi {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-group {
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 700;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #2f8f46;
            color: #fff;
        }

        .btn-primary:hover {
            background: #1f6230;
        }

        .btn-secondary {
            background: #dce9d7;
            color: #0f2818;
        }

        .btn-secondary:hover {
            background: #c8d9c5;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #5e6b5d;
        }

        .empty-state i {
            font-size: 3rem;
            color: #dce9d7;
            margin-bottom: 12px;
        }

        @media (max-width: 768px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }

            .admin-sidebar {
                position: fixed;
                left: 0;
                top: 0;
                width: 260px;
                height: 100vh;
                z-index: 1000;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .admin-sidebar.active {
                transform: translateX(0);
            }

            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <p>Logged in as:</p>
                <strong><?php echo htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8'); ?></strong>
                <small style="color: #7a9d77;"><?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?></small>
            </div>

            <h2><i class="fas fa-seedling"></i> Admin Daerah</h2>
            <nav>
                <a href="dashboard-daerah.php" class="active">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </a>
                <a href="perkebunan-manage.php?daerah=<?php echo urlencode($daerah); ?>">
                    <i class="fas fa-tree"></i>
                    Kelola Perkebunan
                </a>
                <a href="sig-peta.php">
                    <i class="fas fa-map"></i>
                    Visualisasi Peta
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="page-header">
                <h1><i class="fas fa-map-marked-alt"></i> Dashboard Admin Daerah <?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p>Kelola data perkebunan dan observasi lapangan di wilayah Anda</p>
            </div>

            <!-- Statistics -->
            <div class="cards-grid">
                <div class="stat-card">
                    <div class="stat-card-icon"><i class="fas fa-tree"></i></div>
                    <div class="stat-card-label">Total Perkebunan</div>
                    <div class="stat-card-value"><?php echo count($perkebunan_list); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon"><i class="fas fa-chart-area"></i></div>
                    <div class="stat-card-label">Total Luas (ha)</div>
                    <div class="stat-card-value"><?php echo isset($stats['total_luas']) ? number_format($stats['total_luas'], 1) : '0'; ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-card-label">Area Aktif</div>
                    <div class="stat-card-value"><?php echo isset($stats['status_aktif']) ? $stats['status_aktif'] : '0'; ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon"><i class="fas fa-eye"></i></div>
                    <div class="stat-card-label">Observasi Terbaru</div>
                    <div class="stat-card-value"><?php echo count($observasi_list); ?></div>
                </div>
            </div>

            <!-- Perkebunan List -->
            <div class="content-section">
                <h2 class="section-title">
                    <i class="fas fa-tree"></i>
                    Daftar Perkebunan di Daerah <?php echo htmlspecialchars($daerah, ENT_QUOTES, 'UTF-8'); ?>
                </h2>

                <?php if (count($perkebunan_list) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama Perkebunan</th>
                                    <th>Komoditas</th>
                                    <th>Luas (ha)</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($perkebunan_list, 0, 10) as $pk): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($pk['nama_perkebunan'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($pk['jenis_komoditas'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo number_format($pk['luas_area'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $pk['status_lahan']; ?>">
                                            <?php echo ucfirst($pk['status_lahan']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="perkebunan-form.php?id=<?php echo $pk['id']; ?>" class="btn btn-secondary">Edit</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($perkebunan_list) > 10): ?>
                        <p style="margin-top: 12px; color: #5e6b5d;">
                            <strong>Total:</strong> <?php echo count($perkebunan_list); ?> perkebunan | 
                            <a href="perkebunan-manage.php?daerah=<?php echo urlencode($daerah); ?>">Lihat semua →</a>
                        </p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada data perkebunan untuk daerah ini</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Observasi Terbaru -->
            <div class="content-section">
                <h2 class="section-title">
                    <i class="fas fa-binoculars"></i>
                    Observasi Lapangan Terbaru
                </h2>

                <?php if (count($observasi_list) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Perkebunan</th>
                                    <th>Tipe</th>
                                    <th>Deskripsi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($observasi_list as $obs): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($obs['tanggal_observasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($obs['nama_perkebunan'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($obs['tipe_observasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($obs['deskripsi'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>...</td>
                                    <td>
                                        <span class="badge badge-<?php echo $obs['status']; ?>">
                                            <?php echo ucfirst($obs['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Belum ada observasi lapangan untuk daerah ini</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
