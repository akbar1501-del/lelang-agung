<?php
include 'koneksi.php';

if (! isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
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
    if (! empty($u_data['foto']) && file_exists('uploads/'.$u_data['foto'])) {
        $foto_profil = 'uploads/'.$u_data['foto'];
    }
} catch (PDOException $e) {
}

$id_barang = isset($_GET['id']) ? $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT barang.*, lelang.* FROM barang LEFT JOIN lelang ON barang.id_barang = lelang.id_barang WHERE barang.id_barang = ?');
$stmt->execute([$id_barang]);
$barang = $stmt->fetch();

if (! $barang) {
    exit('Barang tidak ditemukan!');
}

$nama_kolom_harga = 'harga_akhir';
$nilai_harga_skrg = $barang['harga_akhir'] ?? $barang['harga_awal'] ?? 0;
$pesan = '';
$pesan_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama_barang'];
    $deskripsi = $_POST['deskripsi'];
    $link_gambar = $_POST['link_gambar'];
    $harga_baru = $_POST['harga_edit'];

    try {
        $pdo->beginTransaction();
        $updateBarang = $pdo->prepare('UPDATE barang SET nama_barang = ?, deskripsi = ?, gambar = ? WHERE id_barang = ?');
        $updateBarang->execute([$nama, $deskripsi, $link_gambar, $id_barang]);
        $sql_lelang = "UPDATE lelang SET $nama_kolom_harga = :harga WHERE id_barang = :idb";
        $stmt_lelang = $pdo->prepare($sql_lelang);
        $stmt_lelang->execute(['harga' => $harga_baru, 'idb' => $id_barang]);
        $pdo->commit();
        $pesan = 'Data barang berhasil diperbarui!';
        $pesan_type = 'success';
        echo "<script>setTimeout(function(){ window.location='detail.php?id=".($barang['id_lelang'] ?? '')."'; }, 2000);</script>";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan = 'Gagal memperbarui: '.$e->getMessage();
        $pesan_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Edit Barang | Lelang Agung</title>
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
        
        .container { max-width: 600px; margin: 0 auto; padding: 30px 5%; }
        .card { background: white; border-radius: 25px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .card-header { background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%); padding: 25px; text-align: center; }
        .card-header .icon { width: 60px; height: 60px; background: #D4AF37; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; }
        .card-header .icon i { font-size: 28px; color: #1e1e2a; }
        .card-header h2 { color: #D4AF37; font-size: 1.4rem; }
        .card-header p { color: rgba(255,255,255,0.7); font-size: 0.8rem; }
        .card-body { padding: 25px; }
        .current-image { text-align: center; margin-bottom: 20px; }
        .current-image img { max-width: 100%; height: 150px; object-fit: contain; background: #f5f5f5; border-radius: 15px; padding: 10px; border: 2px solid #eee; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; font-size: 0.85rem; }
        .form-group label i { color: #D4AF37; margin-right: 8px; }
        .form-group input, .form-group textarea { width: 100%; padding: 14px; border: 2px solid #eee; border-radius: 15px; font-size: 1rem; outline: none; background: #fcfcfc; }
        .form-group input:focus, .form-group textarea:focus { border-color: #D4AF37; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .preview-image { margin-top: 10px; max-width: 100%; height: 120px; object-fit: contain; background: #f5f5f5; border-radius: 12px; display: none; }
        .btn-submit { width: 100%; background: linear-gradient(135deg, #D4AF37 0%, #C59B27 100%); color: #1e1e2a; padding: 15px; border: none; border-radius: 15px; font-weight: bold; font-size: 1rem; cursor: pointer; margin-top: 10px; }
        .btn-cancel { display: block; text-align: center; margin-top: 15px; color: #888; text-decoration: none; }
        .alert { padding: 12px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .info-text { background: #fdfaf5; padding: 12px; border-radius: 12px; font-size: 0.7rem; color: #888; margin-top: 15px; text-align: center; }
        
        @media (max-width: 768px) {
            .user-name { max-width: 90px; font-size: 0.7rem; }
            .user-menu img { width: 28px; height: 28px; }
            .dropdown { min-width: 180px; right: -5px; }
            .dropdown a { padding: 10px 15px; font-size: 0.8rem; }
            .card-header h2 { font-size: 1.2rem; }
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
            <a href="index.php"><i class="fas fa-gavel"></i> Lelang</a>
            <a href="riwayat_admin.php"><i class="fas fa-history"></i> Riwayat Admin</a>
            <a href="edit_profil.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
            <hr><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a>
            <hr><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="card">
        <div class="card-header">
            <div class="icon"><i class="fas fa-edit"></i></div>
            <h2>Edit Data Barang</h2>
            <p>Perbarui informasi koleksi lelang</p>
        </div>
        <div class="card-body">
            <?php if ($pesan != '') { ?>
                <div class="alert alert-<?= $pesan_type ?>"><i class="fas fa-<?= $pesan_type == 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i> <?= $pesan ?></div>
            <?php } ?>
            <div class="current-image"><img src="<?= htmlspecialchars($barang['gambar']) ?>" id="currentImg" onerror="this.src='https://via.placeholder.com/300x150?text=No+Image'"></div>
            <form method="POST">
                <div class="form-group"><label><i class="fas fa-image"></i> URL Gambar Baru</label><input type="text" name="link_gambar" id="link_gambar" value="<?= htmlspecialchars($barang['gambar']) ?>" onkeyup="updatePreview()"><img id="preview" class="preview-image"></div>
                <div class="form-group"><label><i class="fas fa-tag"></i> Nama Barang</label><input type="text" name="nama_barang" value="<?= htmlspecialchars($barang['nama_barang']) ?>" required></div>
                <div class="form-group"><label><i class="fas fa-money-bill-wave"></i> Harga</label><input type="number" name="harga_edit" value="<?= $nilai_harga_skrg ?>" required></div>
                <div class="form-group"><label><i class="fas fa-align-left"></i> Deskripsi</label><textarea name="deskripsi" rows="4"><?= htmlspecialchars($barang['deskripsi']) ?></textarea></div>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="detail.php?id=<?= $barang['id_lelang'] ?>" class="btn-cancel"><i class="fas fa-times"></i> Batal</a>
                <div class="info-text"><i class="fas fa-info-circle"></i> Kolom "<?= $nama_kolom_harga ?>" adalah kolom harga yang terdeteksi di database Anda.</div>
            </form>
        </div>
    </div>
</div>

<script>
    function updatePreview() {
        var url = document.getElementById('link_gambar').value;
        var preview = document.getElementById('preview');
        if (url && url !== document.getElementById('currentImg').src) {
            preview.style.display = 'block';
            preview.src = url;
            preview.onerror = function() { this.src = 'https://via.placeholder.com/300x120?text=Invalid+URL'; };
        } else { preview.style.display = 'none'; }
    }
</script>
</body>
</html>