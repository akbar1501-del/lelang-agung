<?php
include 'koneksi.php';

// Cek login dan role admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: akun.php');
    exit;
}

$user_id = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'] ?? 'Admin';

// Ambil foto profil
$foto_profil = 'https://randomuser.me/api/portraits/lego/1.jpg';
try {
    $stmt_user = $pdo->prepare('SELECT foto FROM users WHERE id_user = ?');
    $stmt_user->execute([$user_id]);
    $u_data = $stmt_user->fetch();
    if (!empty($u_data['foto']) && file_exists('uploads/' . $u_data['foto'])) {
        $foto_profil = 'uploads/' . $u_data['foto'];
    }
} catch (PDOException $e) {
}

// Ambil filter dari URL
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : 'semua';
$filter_pemenang = isset($_GET['pemenang']) ? $_GET['pemenang'] : 'semua';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Ambil daftar tahun dari lelang yang sudah ditutup
$tahun_options = $pdo->query("
    SELECT DISTINCT strftime('%Y', created_at) as tahun 
    FROM lelang 
    WHERE status = 'ditutup' 
    ORDER BY tahun DESC
")->fetchAll();

// Ambil daftar pemenang
$pemenang_options = $pdo->query("
    SELECT DISTINCT u.id_user, u.nama 
    FROM lelang l 
    JOIN users u ON l.id_user_pemenang = u.id_user 
    WHERE l.status = 'ditutup' AND l.id_user_pemenang IS NOT NULL
    ORDER BY u.nama
")->fetchAll();

// Query utama untuk riwayat lelang selesai
$sql = "
    SELECT 
        l.*,
        b.nama_barang,
        b.deskripsi,
        b.gambar,
        b.harga_awal,
        u.nama as nama_pemenang,
        u.email as email_pemenang,
        u.foto as foto_pemenang,
        (SELECT COUNT(*) FROM history_lelang hl WHERE hl.id_lelang = l.id_lelang) as total_tawaran,
        (SELECT COUNT(DISTINCT id_user) FROM history_lelang hl WHERE hl.id_lelang = l.id_lelang) as total_peserta,
        (SELECT MAX(penawaran_harga) FROM history_lelang hl WHERE hl.id_lelang = l.id_lelang) as harga_tertinggi
    FROM lelang l
    JOIN barang b ON l.id_barang = b.id_barang
    LEFT JOIN users u ON l.id_user_pemenang = u.id_user
    WHERE l.status = 'ditutup'
";

$params = [];

// Filter tahun
if ($filter_tahun !== 'semua') {
    $sql .= " AND strftime('%Y', l.created_at) = ?";
    $params[] = $filter_tahun;
}

// Filter pemenang
if ($filter_pemenang !== 'semua') {
    $sql .= " AND l.id_user_pemenang = ?";
    $params[] = $filter_pemenang;
}

// Filter pencarian
if (!empty($search)) {
    $sql .= " AND (b.nama_barang LIKE ? OR u.nama LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lelang_selesai = $stmt->fetchAll();

// Statistik
$total_lelang = count($lelang_selesai);
$total_pendapatan = 0;
$total_pemenang_unique = [];

foreach ($lelang_selesai as $item) {
    if ($item['harga_akhir']) {
        $total_pendapatan += $item['harga_akhir'];
    }
    if ($item['id_user_pemenang']) {
        $total_pemenang_unique[$item['id_user_pemenang']] = true;
    }
}
$total_pemenang_count = count($total_pemenang_unique);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Riwayat Lelang Selesai | Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%);
            padding: 12px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-icon i {
            font-size: 20px;
            color: #1e1e2a;
        }

        .logo a {
            font-size: 1.2rem;
            font-weight: bold;
            text-decoration: none;
            color: #D4AF37;
        }

        .logo-tagline {
            font-size: 0.5rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: -2px;
        }

        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.1);
            padding: 6px 12px;
            border-radius: 50px;
            cursor: pointer;
        }

        .user-menu img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #D4AF37;
        }

        .user-name {
            color: white;
            font-weight: 500;
            font-size: 0.85rem;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dropdown-arrow {
            color: white;
            font-size: 0.65rem;
            transition: 0.3s;
        }

        .user-menu:hover .dropdown-arrow {
            transform: rotate(180deg);
        }

        .dropdown {
            position: absolute;
            top: 48px;
            right: 0;
            background: white;
            min-width: 200px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            display: none;
            z-index: 100;
            overflow: hidden;
        }

        .user-menu:hover .dropdown {
            display: block;
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-header {
            padding: 12px 15px;
            background: #faf9f8;
            border-bottom: 1px solid #eee;
        }

        .dropdown-header strong {
            color: #1e1e2a;
        }

        .dropdown-header .user-email {
            font-size: 0.7rem;
            color: #888;
            margin-top: 3px;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            color: #333;
            text-decoration: none;
            font-size: 0.85rem;
            transition: 0.2s;
        }

        .dropdown a i {
            width: 20px;
            color: #D4AF37;
        }

        .dropdown a:hover {
            background: #f5f5f5;
            color: #D4AF37;
        }

        .dropdown hr {
            margin: 5px 0;
            border: none;
            border-top: 1px solid #eee;
        }

        .dropdown .logout {
            color: #e74c3c;
        }

        .dropdown .logout i {
            color: #e74c3c;
        }

        /* MAIN CONTENT */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 5%;
        }

        /* Header */
        .page-header {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .page-header h1 {
            font-size: 1.5rem;
            color: #1e1e2a;
            margin-bottom: 10px;
        }

        .page-header h1 i {
            color: #D4AF37;
            margin-right: 10px;
        }

        .page-header p {
            color: #666;
            font-size: 0.85rem;
        }

        /* Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card i {
            font-size: 35px;
            color: #D4AF37;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #1e1e2a;
        }

        .stat-card .label {
            color: #888;
            font-size: 0.75rem;
            margin-top: 5px;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: bold;
            color: #888;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 0.85rem;
            outline: none;
            background: #fcfcfc;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            border-color: #D4AF37;
        }

        .btn-filter {
            background: #1e1e2a;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-filter:hover {
            background: #D4AF37;
            color: #1e1e2a;
        }

        .btn-reset {
            background: #e0e0e0;
            color: #666;
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-reset:hover {
            background: #ccc;
        }

        /* Tabel */
        .table-container {
            background: white;
            border-radius: 20px;
            overflow-x: auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .history-table th {
            padding: 15px;
            background: #faf9f8;
            color: #555;
            font-size: 0.75rem;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            border-bottom: 2px solid #eee;
        }

        .history-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }

        .history-table tr:hover {
            background: #fefaf5;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 10px;
            background: #f5f5f5;
        }

        .product-name {
            font-weight: bold;
            color: #1e1e2a;
        }

        .winner-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .winner-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #D4AF37;
        }

        .winner-name {
            font-weight: 600;
            color: #27ae60;
        }

        .no-winner {
            color: #999;
            font-style: italic;
        }

        .price {
            font-weight: bold;
            color: #D4AF37;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .badge-success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-warning {
            background: #fff3e0;
            color: #e67e22;
        }

        .empty-state {
            text-align: center;
            padding: 60px;
            color: #aaa;
        }

        .empty-state i {
            font-size: 60px;
            opacity: 0.3;
            margin-bottom: 15px;
        }

        .btn-detail {
            background: #1e1e2a;
            color: white;
            padding: 6px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.7rem;
            transition: 0.3s;
        }

        .btn-detail:hover {
            background: #D4AF37;
            color: #1e1e2a;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .logo a {
                font-size: 0.85rem;
            }
            .logo-icon {
                width: 30px;
                height: 30px;
            }
            .logo-icon i {
                font-size: 14px;
            }
            .logo-tagline {
                display: none;
            }
            .user-name {
                max-width: 70px;
                font-size: 0.65rem;
            }
            .user-menu img {
                width: 26px;
                height: 26px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .stat-card .number {
                font-size: 1.3rem;
            }
            .filter-form {
                flex-direction: column;
            }
            .filter-group {
                width: 100%;
            }
            .btn-filter, .btn-reset {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-gavel"></i></div>
        <div><a href="index.php">LELANG AGUNG</a><div class="logo-tagline">✦ Premier Auction House ✦</div></div>
    </div>

    <div class="user-menu">
        <img src="<?= $foto_profil ?>" alt="Foto">
        <span class="user-name"><?= htmlspecialchars($nama_user) ?></span>
        <i class="fas fa-chevron-down dropdown-arrow"></i>
        <div class="dropdown">
            <div class="dropdown-header"><strong><?= htmlspecialchars($nama_user) ?></strong><div class="user-email">ID: #<?= $user_id ?> | ADMIN</div></div>
            <a href="beranda.php"><i class="fas fa-home"></i> Beranda</a>
            <a href="index.php"><i class="fas fa-gavel"></i> Lelang Aktif</a>
            <a href="riwayat_admin.php"><i class="fas fa-history"></i> Riwayat Lelang</a>
            <a href="edit_profil.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
            <hr>
            <a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a>
            <hr>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1><i class="fas fa-history"></i> Riwayat Lelang Selesai</h1>
        <p>Daftar semua lelang yang telah ditutup beserta informasi pemenang</p>
    </div>

    <!-- Statistik -->
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-gavel"></i>
            <div class="number"><?= $total_lelang ?></div>
            <div class="label">Total Lelang Selesai</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-trophy"></i>
            <div class="number"><?= $total_pemenang_count ?></div>
            <div class="label">Total Pemenang Unik</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-chart-line"></i>
            <div class="number">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
            <div class="label">Total Pendapatan</div>
        </div>
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="number"><?= $total_lelang > 0 ? round(array_sum(array_column($lelang_selesai, 'total_peserta')) / $total_lelang, 1) : 0 ?></div>
            <div class="label">Rata-rata Peserta/Lelang</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-calendar"></i> Filter Tahun</label>
                <select name="tahun">
                    <option value="semua" <?= $filter_tahun == 'semua' ? 'selected' : '' ?>>Semua Tahun</option>
                    <?php foreach ($tahun_options as $t) { ?>
                        <option value="<?= $t['tahun'] ?>" <?= $filter_tahun == $t['tahun'] ? 'selected' : '' ?>>
                            <?= $t['tahun'] ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-trophy"></i> Filter Pemenang</label>
                <select name="pemenang">
                    <option value="semua" <?= $filter_pemenang == 'semua' ? 'selected' : '' ?>>Semua Pemenang</option>
                    <?php foreach ($pemenang_options as $p) { ?>
                        <option value="<?= $p['id_user'] ?>" <?= $filter_pemenang == $p['id_user'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nama']) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-search"></i> Cari Barang/Pemenang</label>
                <input type="text" name="search" placeholder="Nama barang atau pemenang..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="filter-group">
                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Terapkan Filter</button>
            </div>
            <div class="filter-group">
                <a href="riwayat_admin.php" class="btn-reset"><i class="fas fa-undo"></i> Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat -->
    <div class="table-container">
        <?php if (count($lelang_selesai) > 0) { ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Pemenang</th>
                        <th>Harga Terjual</th>
                        <th>Tawaran</th>
                        <th>Peserta</th>
                        <th>Tanggal Selesai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lelang_selesai as $item) { ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="<?= (strpos($item['gambar'], 'http') === 0) ? $item['gambar'] : 'uploads/' . $item['gambar'] ?>" 
                                         class="product-img" 
                                         onerror="this.src='https://via.placeholder.com/50x50?text=No+Image'">
                                    <div>
                                        <div class="product-name"><?= htmlspecialchars($item['nama_barang']) ?></div>
                                        <small style="color:#888;">Harga Awal: Rp <?= number_format($item['harga_awal'], 0, ',', '.') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($item['id_user_pemenang']) { ?>
                                    <div class="winner-info">
                                        <img src="<?= !empty($item['foto_pemenang']) && file_exists('uploads/' . $item['foto_pemenang']) ? 'uploads/' . $item['foto_pemenang'] : 'https://randomuser.me/api/portraits/lego/' . ($item['id_user_pemenang'] % 10) . '.jpg' ?>" 
                                             class="winner-avatar">
                                        <div>
                                            <div class="winner-name"><?= htmlspecialchars($item['nama_pemenang']) ?></div>
                                            <small style="color:#888;"><?= htmlspecialchars($item['email_pemenang']) ?></small>
                                        </div>
                                    </div>
                                <?php } else { ?>
                                    <span class="no-winner"><i class="fas fa-question-circle"></i> Tidak ada pemenang</span>
                                <?php } ?>
                            </td>
                            <td class="price">Rp <?= number_format($item['harga_akhir'] ?? $item['harga_awal'], 0, ',', '.') ?></td>
                            <td><span class="badge badge-warning"><i class="fas fa-gavel"></i> <?= $item['total_tawaran'] ?> tawaran</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-users"></i> <?= $item['total_peserta'] ?> peserta</span></td>
                            <td><i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($item['created_at'])) ?></td>
                            <td>
                                <a href="detail.php?id=<?= $item['id_lelang'] ?>" class="btn-detail">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>Belum ada lelang yang selesai.</p>
                <small>Lelang yang sudah ditutup akan muncul di sini</small>
            </div>
        <?php } ?>
    </div>
</div>

</body>
</html>