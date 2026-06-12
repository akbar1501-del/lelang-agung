<?php
include 'koneksi.php';

// Cek apakah user sudah login
$is_login = isset($_SESSION['id_user']);
$user_id = $_SESSION['id_user'] ?? 0;
$role = $_SESSION['role'] ?? 'guest';
$nama_user = $_SESSION['nama'] ?? 'Pengunjung';

// Ambil foto profil (jika login)
$foto_profil = 'https://randomuser.me/api/portraits/lego/1.jpg';
if ($is_login && $user_id > 0) {
    try {
        $stmt_user = $pdo->prepare('SELECT foto FROM users WHERE id_user = ?');
        $stmt_user->execute([$user_id]);
        $u_data = $stmt_user->fetch();
        if (! empty($u_data['foto']) && file_exists('uploads/'.$u_data['foto'])) {
            $foto_profil = 'uploads/'.$u_data['foto'];
        }
    } catch (PDOException $e) {
    }
}

// Ambil data statistik
try {
    $total_lelang = $pdo->query("SELECT COUNT(*) FROM lelang WHERE status = 'dibuka'")->fetchColumn();
    $total_terjual = $pdo->query("SELECT COUNT(*) FROM lelang WHERE status = 'ditutup'")->fetchColumn();
    $stmt_aktif = $pdo->query("SELECT l.*, b.nama_barang, b.gambar, b.harga_awal FROM lelang l JOIN barang b ON l.id_barang = b.id_barang WHERE l.status = 'dibuka' ORDER BY l.id_lelang DESC LIMIT 4");
    $lelang_aktif = $stmt_aktif->fetchAll();
} catch (PDOException $e) {
    $total_lelang = 0;
    $total_terjual = 0;
    $lelang_aktif = [];
}

$menang_count = 0;
$total_tawaran = 0;
if ($is_login && $user_id > 0) {
    try {
        $stmt_menang = $pdo->prepare("SELECT COUNT(*) FROM lelang WHERE id_user_pemenang = ? AND status = 'ditutup'");
        $stmt_menang->execute([$user_id]);
        $menang_count = $stmt_menang->fetchColumn();
        $stmt_tawaran = $pdo->prepare('SELECT COUNT(*) FROM history_lelang WHERE id_user = ?');
        $stmt_tawaran->execute([$user_id]);
        $total_tawaran = $stmt_tawaran->fetchColumn();
    } catch (PDOException $e) {
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Beranda | Lelang Agung</title>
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
        .logo { display: flex; align-items: center; gap: 10px; }
        .logo-icon { width: 40px; height: 40px; background: #D4AF37; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .logo-icon i { font-size: 20px; color: #1e1e2a; }
        .logo a { font-size: 1.2rem; font-weight: bold; text-decoration: none; color: #D4AF37; }
        .logo-tagline { font-size: 0.5rem; color: rgba(255,255,255,0.6); margin-top: -2px; }
        
        .user-menu { position: relative; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); padding: 6px 12px; border-radius: 50px; cursor: pointer; flex-shrink: 0; }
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
        
        .login-btn { background: #D4AF37; color: #1e1e2a; padding: 8px 20px; border-radius: 50px; text-decoration: none; font-weight: bold; font-size: 0.85rem; flex-shrink: 0; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 20px 5%; }
        .hero { background: linear-gradient(135deg, rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://images.unsplash.com/photo-1606326608606-aa0b62935f2b?w=1200'); background-size: cover; background-position: center; border-radius: 25px; padding: 50px 30px; text-align: center; color: white; margin-bottom: 40px; }
        .hero h1 { font-size: 1.8rem; margin-bottom: 15px; }
        .hero p { font-size: 1rem; margin-bottom: 25px; }
        .btn-hero { background: #D4AF37; color: #1e1e2a; padding: 12px 30px; border-radius: 40px; text-decoration: none; font-weight: bold; display: inline-block; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px 15px; border-radius: 20px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .stat-card i { font-size: 35px; color: #D4AF37; margin-bottom: 12px; }
        .stat-card .number { font-size: 1.8rem; font-weight: bold; color: #1e1e2a; }
        .stat-card .label { color: #888; font-size: 0.75rem; }
        
        .section { background: white; border-radius: 25px; padding: 25px; margin-bottom: 35px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .section-header h2 { font-size: 1.2rem; color: #1e1e2a; }
        .section-header h2 i { color: #D4AF37; margin-right: 10px; }
        .section-header a { color: #D4AF37; text-decoration: none; font-weight: bold; }
        
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
        .product-card { background: #fafafa; border-radius: 15px; padding: 15px; border: 1px solid #eee; }
        .product-card img { width: 100%; height: 150px; object-fit: contain; border-radius: 10px; background: white; }
        .product-card h4 { margin: 10px 0; font-size: 0.95rem; }
        .product-card .price { color: #D4AF37; font-weight: bold; }
        .btn-small { display: block; background: #1e1e2a; color: white; padding: 8px; border-radius: 8px; text-decoration: none; text-align: center; margin-top: 10px; }
        
        footer { text-align: center; padding: 30px; color: rgba(255,255,255,0.7); font-size: 0.8rem; }
        .empty-state { text-align: center; padding: 40px; color: #888; }
        
        @media (max-width: 768px) {
            .navbar { padding: 8px 4%; gap: 8px; }
            .logo a { font-size: 0.85rem; }
            .logo-icon { width: 30px; height: 30px; }
            .logo-icon i { font-size: 14px; }
            .logo-tagline { display: none; }
            .user-menu { padding: 4px 8px; gap: 4px; margin-left: auto; }
            .user-menu img { width: 26px; height: 26px; }
            .user-name { max-width: 70px; font-size: 0.65rem; }
            .dropdown { min-width: 160px; top: 40px; right: 0; }
            .dropdown a { padding: 8px 12px; font-size: 0.7rem; }
            .hero { padding: 30px 20px; }
            .hero h1 { font-size: 1.3rem; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 15px 10px; }
            .stat-card i { font-size: 28px; }
            .stat-card .number { font-size: 1.4rem; }
            .product-grid { grid-template-columns: 1fr; gap: 15px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-gavel"></i></div>
        <div><a href="beranda.php">LELANG AGUNG</a><div class="logo-tagline">✦ Premier Auction House ✦</div></div>
    </div>
    
    <?php if ($is_login) { ?>
    <div class="user-menu">
        <img src="<?= $foto_profil ?>" alt="Foto">
        <span class="user-name"><?= htmlspecialchars($nama_user) ?></span>
        <i class="fas fa-chevron-down dropdown-arrow"></i>
        <div class="dropdown">
            <div class="dropdown-header"><strong><?= htmlspecialchars($nama_user) ?></strong><div class="user-email">ID: #<?= $user_id ?> | <?= strtoupper($role) ?></div></div>
            <a href="beranda.php"><i class="fas fa-home"></i> Beranda</a>
            <a href="index.php"><i class="fas fa-gavel"></i> Lelang</a>
            
            <?php if ($role === 'admin') { ?>
                <a href="riwayat_admin.php"><i class="fas fa-history"></i> Riwayat Admin</a>
            <?php } else { ?>
                <a href="riwayat.php"><i class="fas fa-history"></i> Riwayat Saya</a>
            <?php } ?>
            
            <a href="edit_profil.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
            <?php if ($role === 'admin') { ?><hr><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a><?php } ?>
            <hr><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </div>
    <?php } else { ?>
    <a href="akun.php" class="login-btn"><i class="fas fa-sign-in-alt"></i> Masuk</a>
    <?php } ?>
</nav>

<div class="container">
    <div class="hero">
        <h1>Selamat Datang di Lelang Agung! 🎉</h1>
        <p>Temukan dan menangkan koleksi eksklusif dari berbagai penjuru dunia</p>
        <a href="#catalog" class="btn-hero">Lihat Koleksi →</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><i class="fas fa-gavel"></i><div class="number"><?= $total_lelang ?></div><div class="label">Lelang Aktif</div></div>
        <div class="stat-card"><i class="fas fa-check-circle"></i><div class="number"><?= $total_terjual ?></div><div class="label">Lelang Selesai</div></div>
        <?php if ($is_login) { ?>
        <div class="stat-card"><i class="fas fa-trophy"></i><div class="number"><?= $menang_count ?></div><div class="label">Kemenangan</div></div>
        <div class="stat-card"><i class="fas fa-chart-line"></i><div class="number"><?= $total_tawaran ?></div><div class="label">Total Tawaran</div></div>
        <?php } else { ?>
        <div class="stat-card"><i class="fas fa-users"></i><div class="number">500+</div><div class="label">Kolektor Aktif</div></div>
        <div class="stat-card"><i class="fas fa-gem"></i><div class="number">200+</div><div class="label">Koleksi Terjual</div></div>
        <?php } ?>
    </div>

    <div class="section" id="catalog">
        <div class="section-header"><h2><i class="fas fa-clock"></i> Lelang Aktif</h2><a href="index.php">Lihat Semua →</a></div>
        <div class="product-grid">
            <?php if (count($lelang_aktif) > 0) { ?>
                <?php foreach ($lelang_aktif as $item) { ?>
                <div class="product-card">
                    <img src="<?= (strpos($item['gambar'], 'http') === 0) ? $item['gambar'] : 'uploads/'.$item['gambar'] ?>" onerror="this.src='https://via.placeholder.com/200x150'">
                    <h4><?= htmlspecialchars($item['nama_barang']) ?></h4>
                    <div class="price">Rp <?= number_format($item['harga_akhir'] ?? $item['harga_awal'], 0, ',', '.') ?></div>
                    <a href="detail.php?id=<?= $item['id_lelang'] ?>" class="btn-small">Detail →</a>
                </div>
                <?php } ?>
            <?php } else { ?>
                <div class="empty-state"><i class="fas fa-gavel"></i><p>Belum ada lelang aktif saat ini.</p></div>
            <?php } ?>
        </div>
    </div>
</div>

<footer><p>© 2024 Lelang Agung | Premier Auction House</p></footer>

</body>
</html>