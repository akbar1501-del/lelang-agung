<?php
include 'koneksi.php';

// Jika belum login, redirect ke beranda
if (! isset($_SESSION['id_user'])) {
    header('Location: /legacy/beranda.php');
    exit;
}

$user_id = $_SESSION['id_user'];
$role = $_SESSION['role'] ?? 'user';
$nama_user = $_SESSION['nama'] ?? 'User';

// Ambil foto profil
$foto_profil = 'https://randomuser.me/api/portraits/lego/1.jpg';
try {
    $stmt_user = $pdo->prepare('SELECT foto FROM users WHERE id_user = ?');
    $stmt_user->execute([$user_id]);
    $u_data = $stmt_user->fetch();
    if (! empty($u_data['foto']) && file_exists('uploads/'.$u_data['foto'])) {
        $foto_profil = 'uploads/'.$u_data['foto'];
    }
} catch (PDOException $e) {
    // Abaikan
}

// Proses buka/tutup lelang (admin)
if ($role === 'admin' && isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id_lelang = $_GET['id'];
    $status_baru = $_GET['status_baru'] ?? 'ditutup';
    
    if ($status_baru == 'dibuka' || $status_baru == 'ditutup') {
        $stmt = $pdo->prepare("UPDATE lelang SET status = ? WHERE id_lelang = ?");
        $stmt->execute([$status_baru, $id_lelang]);
        
        if ($status_baru == 'dibuka') {
            $stmt2 = $pdo->prepare("UPDATE lelang SET id_user_pemenang = NULL WHERE id_lelang = ?");
            $stmt2->execute([$id_lelang]);
        }
        
        header('Location: /legacy/index.php');
        exit;
    }
}

// Reopen lelang (legacy)
if ($role === 'admin' && isset($_GET['reopen'])) {
    $stmt = $pdo->prepare("UPDATE lelang SET status = 'dibuka', id_user_pemenang = NULL WHERE id_lelang = ?");
    $stmt->execute([$_GET['reopen']]);
    header('Location: /legacy/index.php');
    exit;
}

// Ambil semua lelang
try {
    $stmt = $pdo->query('
        SELECT l.*, b.nama_barang, b.gambar, b.harga_awal 
        FROM lelang l 
        JOIN barang b ON l.id_barang = b.id_barang 
        ORDER BY l.id_lelang DESC
    ');
    $lelang_items = $stmt->fetchAll();
} catch (PDOException $e) {
    $lelang_items = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Dashboard | Lelang Agung</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        
        .navbar {
            background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%);
            padding: 12px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .logo { display: flex; align-items: center; gap: 10px; flex-shrink: 1; min-width: 0; }
        .logo-icon { width: 40px; height: 40px; background: #D4AF37; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .logo-icon i { font-size: 20px; color: #1e1e2a; }
        .logo a { font-size: 1.2rem; font-weight: bold; text-decoration: none; color: #D4AF37; }
        .logo-tagline { font-size: 0.5rem; color: rgba(255,255,255,0.6); margin-top: -2px; }
        
        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.1);
            padding: 6px 12px;
            border-radius: 50px;
            cursor: pointer;
            flex-shrink: 0;
            transition: 0.3s;
        }
        .user-menu:hover { background: rgba(255,255,255,0.2); }
        .user-menu img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #D4AF37; }
        .user-name { color: white; font-weight: 500; font-size: 0.85rem; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dropdown-arrow { color: white; font-size: 0.65rem; transition: 0.3s; }
        .user-menu:hover .dropdown-arrow { transform: rotate(180deg); }
        
        .dropdown {
            position: absolute;
            top: 48px;
            right: 0;
            background: white;
            min-width: 200px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            display: none;
            z-index: 100;
            overflow: hidden;
        }
        .user-menu:hover .dropdown { display: block; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .dropdown-header { padding: 12px 15px; background: #faf9f8; border-bottom: 1px solid #eee; }
        .dropdown-header strong { color: #1e1e2a; }
        .dropdown-header .user-email { font-size: 0.7rem; color: #888; margin-top: 3px; }
        .dropdown a { display: flex; align-items: center; gap: 12px; padding: 12px 18px; color: #333; text-decoration: none; font-size: 0.85rem; transition: 0.2s; }
        .dropdown a i { width: 20px; color: #D4AF37; }
        .dropdown a:hover { background: #f5f5f5; color: #D4AF37; }
        .dropdown hr { margin: 5px 0; border: none; border-top: 1px solid #eee; }
        .dropdown .logout { color: #e74c3c; }
        .dropdown .logout i { color: #e74c3c; }
        .dropdown .logout:hover { background: #fff5f5; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 20px 5%; }
        
        .dashboard-header {
            background: white;
            border-radius: 20px;
            padding: 20px 25px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .dashboard-header h1 { font-size: 1.3rem; color: #1e1e2a; }
        .dashboard-header h1 i { color: #D4AF37; margin-right: 10px; }
        .stats-info { display: flex; gap: 15px; flex-wrap: wrap; }
        .stat-badge { background: #f0f0f0; padding: 8px 15px; border-radius: 20px; font-size: 0.8rem; color: #555; }
        .stat-badge i { color: #D4AF37; margin-right: 5px; }
        
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        .card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.08); transition: 0.3s; position: relative; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
        .card-image { width: 100%; height: 200px; object-fit: contain; background: #faf9f8; padding: 15px; }
        .card-content { padding: 20px; }
        .card-title { font-size: 1rem; font-weight: bold; margin-bottom: 10px; color: #1e1e2a; }
        .price-box { background: #fdfaf5; padding: 10px; border-radius: 12px; text-align: center; margin: 10px 0; }
        .price-box small { color: #9b7b4c; font-size: 0.7rem; }
        .price-box .price { font-size: 1.1rem; font-weight: bold; color: #1e1e2a; }
        .status-badge { position: absolute; top: 15px; right: 15px; padding: 5px 12px; border-radius: 20px; font-size: 0.65rem; font-weight: bold; }
        .status-dibuka { background: #e8f5e9; color: #2e7d32; }
        .status-ditutup { background: #ffebee; color: #c62828; }
        
        .button-group { display: flex; gap: 10px; margin-top: 12px; flex-wrap: wrap; }
        .btn-detail { flex: 1; background: #1e1e2a; color: white; text-align: center; padding: 10px 8px; border-radius: 10px; text-decoration: none; font-weight: bold; font-size: 0.8rem; transition: 0.3s; }
        .btn-detail:hover { background: #333; }
        .btn-toggle { flex: 1; background: #9b7b4c; color: white; text-align: center; padding: 10px 8px; border-radius: 10px; text-decoration: none; font-weight: bold; font-size: 0.8rem; transition: 0.3s; }
        .btn-toggle:hover { background: #7d633d; }
        .btn-toggle-closed { background: #27ae60; }
        .btn-toggle-closed:hover { background: #219a52; }
        .empty-state { text-align: center; grid-column: 1/-1; padding: 60px 20px; background: white; border-radius: 20px; color: #888; }
        .empty-state i { font-size: 60px; opacity: 0.3; margin-bottom: 15px; display: block; }
        
        @media (max-width: 768px) {
            .logo a { font-size: 0.85rem; }
            .logo-icon { width: 30px; height: 30px; }
            .logo-icon i { font-size: 14px; }
            .logo-tagline { display: none; }
            .user-menu { padding: 4px 8px; gap: 4px; margin-left: auto; }
            .user-menu img { width: 26px; height: 26px; }
            .user-name { max-width: 70px; font-size: 0.65rem; }
            .dropdown { min-width: 160px; top: 40px; right: 0; }
            .dropdown a { padding: 8px 12px; font-size: 0.7rem; }
            .product-grid { grid-template-columns: 1fr; gap: 15px; }
            .button-group { flex-direction: column; gap: 8px; }
            .btn-detail, .btn-toggle { width: 100%; text-align: center; }
        }
        @media (min-width: 768px) and (max-width: 1024px) { .product-grid { grid-template-columns: repeat(2, 1fr); gap: 20px; } }
        @media (min-width: 1024px) { .product-grid { grid-template-columns: repeat(3, 1fr); gap: 30px; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-gavel"></i></div>
        <div><a href="index.php">LELANG AGUNG</a><div class="logo-tagline">✦ Premier Auction House ✦</div></div>
    </div>
    
    <div class="user-menu">
        <img src="<?= $foto_profil ?>" alt="Foto Profil">
        <span class="user-name"><?= htmlspecialchars($nama_user) ?></span>
        <i class="fas fa-chevron-down dropdown-arrow"></i>
        
        <div class="dropdown">
            <div class="dropdown-header">
                <strong><?= htmlspecialchars($nama_user) ?></strong>
                <div class="user-email">ID: #<?= $user_id ?> | <?= strtoupper($role) ?></div>
            </div>
            <a href="beranda.php"><i class="fas fa-home"></i> Beranda</a>
            <a href="index.php"><i class="fas fa-gavel"></i> Lelang Aktif</a>
            
            <?php if ($role === 'admin') { ?>
                <a href="riwayat_admin.php"><i class="fas fa-history"></i> Riwayat Admin</a>
            <?php } else { ?>
                <a href="riwayat.php"><i class="fas fa-list"></i> Riwayat Saya</a>
            <?php } ?>
            
            <a href="edit_profil.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
            
            <?php if ($role === 'admin') { ?>
                <hr>
                <a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a>
            <?php } ?>
            
            <hr>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1><i class="fas fa-gavel"></i> Daftar Lelang</h1>
        <div class="stats-info">
            <span class="stat-badge"><i class="fas fa-box"></i> Total: <?= count($lelang_items) ?> item</span>
        </div>
    </div>
    
    <div class="product-grid">
        <?php if (count($lelang_items) > 0) { ?>
            <?php foreach ($lelang_items as $item) { ?>
                <?php 
                $current_price = $item['harga_akhir'] ?? $item['harga_awal'];
                $is_open = ($item['status'] == 'dibuka');
                ?>
                <div class="card">
                    <span class="status-badge status-<?= $item['status'] ?>">
                        <i class="fas fa-<?= $is_open ? 'play' : 'lock' ?>"></i>
                        <?= strtoupper($item['status']) ?>
                    </span>
                    
                    <img class="card-image" 
                         src="<?= (strpos($item['gambar'], 'http') === 0) ? $item['gambar'] : 'uploads/'.$item['gambar'] ?>" 
                         onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">
                    
                    <div class="card-content">
                        <div class="card-title"><?= htmlspecialchars($item['nama_barang']) ?></div>
                        
                        <div class="price-box">
                            <small>HARGA TERTINGGI</small>
                            <div class="price">Rp <?= number_format($current_price, 0, ',', '.') ?></div>
                        </div>
                        
                        <div class="button-group">
                            <a href="detail.php?id=<?= $item['id_lelang'] ?>" class="btn-detail">
                                <i class="fas fa-<?= $is_open ? 'gavel' : 'info-circle' ?>"></i>
                                <?= $is_open ? 'IKUT LELANG' : 'LIHAT DETAIL' ?>
                            </a>
                            
                            <?php if ($role === 'admin') { ?>
                                <?php if ($is_open) { ?>
                                    <a href="index.php?toggle_status=1&status_baru=ditutup&id=<?= $item['id_lelang'] ?>" 
                                       class="btn-toggle"
                                       onclick="return confirm('Tutup lelang ini?')">
                                        <i class="fas fa-lock"></i> Tutup Lelang
                                    </a>
                                <?php } else { ?>
                                    <a href="index.php?toggle_status=1&status_baru=dibuka&id=<?= $item['id_lelang'] ?>" 
                                       class="btn-toggle btn-toggle-closed"
                                       onclick="return confirm('Buka kembali lelang ini?')">
                                        <i class="fas fa-unlock-alt"></i> Buka Lelang
                                    </a>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="empty-state">
                <i class="fas fa-gavel"></i>
                <p>Belum ada data lelang.</p>
            </div>
        <?php } ?>
    </div>
</div>

</body>
</html>