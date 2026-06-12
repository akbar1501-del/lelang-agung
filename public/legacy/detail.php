<?php
include 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id_lelang = $_GET['id'] ?? header('Location: index.php');
$user_id = $_SESSION['id_user'] ?? 0;
$role = $_SESSION['role'] ?? 'user';
$nama_user = $_SESSION['nama'] ?? 'User';

// Ambil foto profil
$foto_profil = 'https://randomuser.me/api/portraits/lego/1.jpg';
if ($user_id > 0) {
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
}

// Proses tawar, terjual, hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['tawar']) && $user_id != 0) {
        $harga_tawar = $_POST['harga_tawar'];
        $cek = $pdo->prepare('SELECT harga_akhir, harga_awal FROM lelang l JOIN barang b ON l.id_barang = b.id_barang WHERE id_lelang = ?');
        $cek->execute([$id_lelang]);
        $harga = $cek->fetch();
        $harga_sekarang = $harga['harga_akhir'] ?? $harga['harga_awal'];

        if ($harga_tawar > $harga_sekarang) {
            $update = $pdo->prepare('UPDATE lelang SET harga_akhir = ?, id_user_pemenang = ? WHERE id_lelang = ?');
            $update->execute([$harga_tawar, $user_id, $id_lelang]);

            $history = $pdo->prepare('INSERT INTO history_lelang (id_lelang, id_user, penawaran_harga) VALUES (?, ?, ?)');
            $history->execute([$id_lelang, $user_id, $harga_tawar]);

            header("Location: detail.php?id=$id_lelang&status=sukses");
            exit;
        } else {
            $error_tawar = 'Tawaran harus lebih tinggi dari harga saat ini!';
        }
    }

    if ($role === 'admin' && isset($_POST['action'])) {
        if ($_POST['action'] == 'set_terjual') {
            $pdo->prepare("UPDATE lelang SET status='ditutup' WHERE id_lelang=?")->execute([$id_lelang]);
            header("Location: detail.php?id=$id_lelang");
            exit;
        } elseif ($_POST['action'] == 'hapus') {
            $pdo->prepare('DELETE FROM lelang WHERE id_lelang=?')->execute([$id_lelang]);
            header('Location: index.php');
            exit;
        }
        header("Location: detail.php?id=$id_lelang");
        exit;
    }
}

// Ambil data
$stmt = $pdo->prepare('SELECT l.*, b.nama_barang, b.deskripsi, b.gambar, b.harga_awal, b.id_barang
                       FROM lelang l JOIN barang b ON l.id_barang = b.id_barang 
                       WHERE l.id_lelang = ?');
$stmt->execute([$id_lelang]);
$data = $stmt->fetch();

if (! $data) {
    exit('Data tidak ditemukan');
}

// Ambil history
$history_stmt = $pdo->prepare('SELECT h.*, u.nama as user_nama, u.foto as user_foto
                               FROM history_lelang h 
                               JOIN users u ON h.id_user = u.id_user
                               WHERE h.id_lelang = ? 
                               ORDER BY h.penawaran_harga DESC');
$history_stmt->execute([$id_lelang]);
$list_history = $history_stmt->fetchAll();

$total_bids = count($list_history);
$unique_bidders = count(array_unique(array_column($list_history, 'id_user')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Detail | <?= htmlspecialchars($data['nama_barang']) ?></title>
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
        
        .user-menu { position: relative; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); padding: 6px 12px; border-radius: 50px; cursor: pointer; }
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
        
        .login-btn { background: #D4AF37; color: #1e1e2a; padding: 8px 20px; border-radius: 50px; text-decoration: none; font-weight: bold; font-size: 0.85rem; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 20px 5%; }
        
        .detail-grid { background: white; border-radius: 25px; overflow: hidden; display: grid; grid-template-columns: 1fr 1fr; gap: 0; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .image-section { background: #faf9f8; padding: 40px; display: flex; align-items: center; justify-content: center; }
        .main-image { width: 100%; max-height: 400px; object-fit: contain; }
        .info-section { padding: 30px; }
        .status-badge { display: inline-block; padding: 6px 16px; border-radius: 30px; font-size: 0.75rem; font-weight: bold; margin-bottom: 15px; }
        .status-dibuka { background: #e8f5e9; color: #2e7d32; }
        .status-ditutup { background: #ffebee; color: #c62828; }
        .item-name { font-size: 1.5rem; color: #1e1e2a; margin-bottom: 15px; }
        
        .price-card { background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%); border-radius: 20px; padding: 20px; margin: 20px 0; color: white; }
        .price-label { font-size: 0.7rem; text-transform: uppercase; opacity: 0.7; }
        .price-value { font-size: 1.8rem; font-weight: bold; color: #D4AF37; }
        .price-stats { display: flex; gap: 20px; margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1); }
        .stat-item { text-align: center; }
        .stat-number { font-size: 1.2rem; font-weight: bold; }
        .stat-label { font-size: 0.65rem; opacity: 0.6; }
        
        .bid-section { background: #fdfaf5; border-radius: 20px; padding: 20px; margin: 20px 0; border: 1px solid #f3ece0; }
        .bid-input-group { display: flex; gap: 15px; margin-top: 10px; flex-wrap: wrap; }
        .bid-input { flex: 1; padding: 14px; border: 2px solid #eee; border-radius: 15px; font-size: 1rem; text-align: right; }
        .bid-input:focus { border-color: #D4AF37; outline: none; }
        .btn-bid { background: linear-gradient(135deg, #D4AF37 0%, #C59B27 100%); color: #1e1e2a; border: none; padding: 14px 25px; border-radius: 15px; font-weight: bold; cursor: pointer; }
        .error-msg { color: #e74c3c; font-size: 0.8rem; margin-top: 10px; }
        
        .description { background: #faf9f8; padding: 15px; border-radius: 15px; margin: 20px 0; line-height: 1.6; }
        
        .admin-buttons { display: flex; gap: 12px; margin-top: 20px; flex-wrap: wrap; }
        .btn-admin { flex: 1; padding: 12px 16px; border-radius: 12px; text-align: center; text-decoration: none; font-weight: bold; border: none; cursor: pointer; font-size: 0.85rem; transition: all 0.3s ease; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-sold { background: #27ae60; color: white; }
        .btn-sold:hover { background: #219a52; transform: translateY(-2px); }
        .btn-edit { background: #3498db; color: white; }
        .btn-edit:hover { background: #2980b9; transform: translateY(-2px); }
        .btn-delete { background: #e74c3c; color: white; }
        .btn-delete:hover { background: #c0392b; transform: translateY(-2px); }
        
        .history-section { background: white; border-radius: 25px; padding: 25px; margin-top: 30px; }
        .history-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .history-header h3 { font-size: 1.2rem; color: #1e1e2a; }
        .history-header h3 i { color: #D4AF37; margin-right: 10px; }
        
        .history-table { width: 100%; border-collapse: collapse; }
        .history-table th { text-align: left; padding: 12px; background: #faf9f8; color: #888; font-size: 0.7rem; }
        .history-table td { padding: 12px; border-bottom: 1px solid #f0f0f0; }
        .bidder-info { display: flex; align-items: center; gap: 12px; }
        .bidder-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #D4AF37; }
        .bidder-name { font-weight: 600; }
        .bid-amount { font-weight: bold; color: #D4AF37; }
        .highest-bid { background: #fdfaf5; }
        .crown-icon { color: #D4AF37; margin-left: 5px; }
        .empty-history { text-align: center; padding: 40px; color: #aaa; }
        
        @media (max-width: 768px) {
            .detail-grid { grid-template-columns: 1fr; }
            .image-section { padding: 20px; }
            .info-section { padding: 20px; }
            .item-name { font-size: 1.2rem; }
            .price-value { font-size: 1.4rem; }
            .price-stats { flex-wrap: wrap; gap: 10px; }
            .bid-input-group { flex-direction: column; }
            .btn-bid { width: 100%; }
            .admin-buttons { flex-direction: column; }
            .btn-admin { width: 100%; }
            .user-name { max-width: 90px; font-size: 0.7rem; }
            .user-menu img { width: 28px; height: 28px; }
            .dropdown { min-width: 180px; right: -5px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-gavel"></i></div>
        <div><a href="index.php">LELANG AGUNG</a><div class="logo-tagline">✦ Premier Auction House ✦</div></div>
    </div>
    
    <?php if ($user_id > 0) { ?>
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
    <div class="detail-grid">
        <div class="image-section">
            <img src="<?= (strpos($data['gambar'], 'http') === 0) ? $data['gambar'] : 'uploads/'.$data['gambar'] ?>" class="main-image" onerror="this.src='https://via.placeholder.com/500x400?text=No+Image'">
        </div>
        
        <div class="info-section">
            <span class="status-badge status-<?= $data['status'] ?>">
                <i class="fas fa-<?= $data['status'] == 'dibuka' ? 'play' : 'lock' ?>"></i> 
                <?= strtoupper($data['status']) ?>
            </span>
            <h1 class="item-name"><?= htmlspecialchars($data['nama_barang']) ?></h1>
            
            <div class="price-card">
                <div class="price-label">HARGA TERTINGGI SAAT INI</div>
                <div class="price-value">Rp <?= number_format($data['harga_akhir'] ?? $data['harga_awal'], 0, ',', '.') ?></div>
                <div class="price-stats">
                    <div class="stat-item"><div class="stat-number"><?= $total_bids ?></div><div class="stat-label">Total Tawaran</div></div>
                    <div class="stat-item"><div class="stat-number"><?= $unique_bidders ?></div><div class="stat-label">Peserta</div></div>
                    <div class="stat-item"><div class="stat-number">Rp <?= number_format($data['harga_awal'], 0, ',', '.') ?></div><div class="stat-label">Harga Awal</div></div>
                </div>
            </div>
            
            <?php if ($role === 'user' && $data['status'] === 'dibuka') { ?>
            <div class="bid-section">
                <div class="bid-title"><i class="fas fa-gavel"></i> Masukkan Penawaran Anda</div>
                <form method="POST" class="bid-input-group">
                    <span style="align-self: center; font-weight: bold;">Rp</span>
                    <input type="number" name="harga_tawar" class="bid-input" placeholder="Masukkan nominal" min="<?= ($data['harga_akhir'] ?? $data['harga_awal']) + 1000 ?>" required>
                    <button type="submit" name="tawar" class="btn-bid"><i class="fas fa-paper-plane"></i> Kirim Tawaran</button>
                </form>
                <?php if (isset($error_tawar)) { ?><div class="error-msg"><?= $error_tawar ?></div><?php } ?>
                <small style="color:#888;">💡 Minimal tawaran: Rp <?= number_format(($data['harga_akhir'] ?? $data['harga_awal']) + 1000, 0, ',', '.') ?></small>
            </div>
            <?php } elseif ($data['status'] === 'ditutup') { ?>
            <div class="bid-section" style="background:#ffebee; text-align:center; color:#c62828;">
                <i class="fas fa-lock"></i> Lelang ini telah ditutup
            </div>
            <?php } ?>
            
            <div class="description">
                <strong><i class="fas fa-align-left"></i> Deskripsi Barang:</strong>
                <p style="margin-top:8px;"><?= nl2br(htmlspecialchars($data['deskripsi'])) ?></p>
            </div>
            
            <?php if ($role === 'admin') { ?>
            <div class="admin-buttons">
                <?php if ($data['status'] === 'dibuka') { ?>
                <form method="POST" style="flex:1">
                    <input type="hidden" name="action" value="set_terjual">
                    <button type="submit" class="btn-admin btn-sold" onclick="return confirm('Konfirmasi lelang ini terjual?')">
                        <i class="fas fa-check-circle"></i> Set Terjual
                    </button>
                </form>
                <?php } ?>
                <a href="edit_barang.php?id=<?= $data['id_barang'] ?>" class="btn-admin btn-edit">
                    <i class="fas fa-edit"></i> Edit Barang
                </a>
                <form method="POST" style="flex:1">
                    <input type="hidden" name="action" value="hapus">
                    <button type="submit" class="btn-admin btn-delete" onclick="return confirm('Yakin hapus lelang ini?')">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </form>
            </div>
            <?php } ?>
        </div>
    </div>
    
    <div class="history-section">
        <div class="history-header">
            <h3><i class="fas fa-history"></i> Riwayat Penawaran</h3>
            <span style="color:#888;"><i class="fas fa-users"></i> <?= $total_bids ?> tawaran dari <?= $unique_bidders ?> peserta</span>
        </div>
        
        <?php if (count($list_history) > 0) { ?>
        <table class="history-table">
            <thead>
                <tr><th>Peserta</th><th>Harga Tawaran</th><th>Waktu</th></tr>
            </thead>
            <tbody>
                <?php foreach ($list_history as $index => $h) {
                    $foto_user = ! empty($h['user_foto']) && file_exists('uploads/'.$h['user_foto']) ? 'uploads/'.$h['user_foto'] : 'https://randomuser.me/api/portraits/lego/'.($h['id_user'] % 10).'.jpg';
                    ?>
                <tr class="<?= $index === 0 ? 'highest-bid' : '' ?>">
                    <td><div class="bidder-info"><img src="<?= $foto_user ?>" class="bidder-avatar" onerror="this.src='https://randomuser.me/api/portraits/lego/1.jpg'"><div><span class="bidder-name"><?= htmlspecialchars($h['user_nama'] ?? 'User #'.$h['id_user']) ?></span><?php if ($index === 0) { ?><i class="fas fa-crown crown-icon" title="Tertinggi"></i><?php } ?></div></div></td>
                    <td class="bid-amount">Rp <?= number_format($h['penawaran_harga'], 0, ',', '.') ?></td>
                    <td style="color:#888; font-size:0.75rem;"><i class="far fa-clock"></i> <?= date('d/m/Y H:i', strtotime($h['tgl_penawaran'] ?? 'now')) ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } else { ?>
        <div class="empty-history">
            <i class="fas fa-gavel" style="font-size:50px; opacity:0.3;"></i>
            <p>Belum ada penawaran untuk barang ini.<br>Jadilah yang pertama menawar!</p>
        </div>
        <?php } ?>
    </div>
</div>

</body>
</html>