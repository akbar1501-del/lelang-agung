<?php
include 'koneksi.php';

if (! isset($_SESSION['id_user'])) {
    header('Location: akun.php');
    exit;
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'] ?? 'User';
$role = $_SESSION['role'] ?? 'user';

// Ambil data user
$stmt = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
$stmt->execute([$id_user]);
$user = $stmt->fetch();

$foto_profil = 'https://randomuser.me/api/portraits/lego/1.jpg';
if (! empty($user['foto']) && file_exists('uploads/'.$user['foto'])) {
    $foto_profil = 'uploads/'.$user['foto'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_input = $_POST['nama_input'];
    $password = $_POST['password_baru'];

    $nama_foto_baru = $user['foto'];

    if (! empty($_FILES['foto']['name'])) {
        $ekstensi = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ekstensi, $allowed)) {
            $nama_foto_baru = time().'_'.$id_user.'.'.$ekstensi;
            if (! is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            if (! empty($user['foto']) && file_exists('uploads/'.$user['foto'])) {
                unlink('uploads/'.$user['foto']);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/'.$nama_foto_baru);
            $foto_profil = 'uploads/'.$nama_foto_baru;
        }
    }

    if (! empty($password)) {
        $sql = 'UPDATE users SET nama = ?, foto = ?, password = ? WHERE id_user = ?';
        $params = [$nama_input, $nama_foto_baru, password_hash($password, PASSWORD_DEFAULT), $id_user];
    } else {
        $sql = 'UPDATE users SET nama = ?, foto = ? WHERE id_user = ?';
        $params = [$nama_input, $nama_foto_baru, $id_user];
    }

    $update = $pdo->prepare($sql);
    if ($update->execute($params)) {
        $_SESSION['nama'] = $nama_input;
        echo "<script>alert('Profil berhasil diperbarui!'); window.location='index.php';</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Edit Profil | Lelang Agung</title>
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
        
        .container { max-width: 500px; margin: 0 auto; padding: 30px 5%; }
        .profile-card { background: white; border-radius: 30px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .card-header { background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%); padding: 30px; text-align: center; }
        .card-header h2 { color: #D4AF37; font-size: 1.4rem; }
        .card-header p { color: rgba(255,255,255,0.7); font-size: 0.8rem; }
        
        .avatar-section { position: relative; margin-top: -50px; text-align: center; z-index: 2; }
        .avatar-container { position: relative; display: inline-block; }
        .avatar-img { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.2); background: #f0f0f0; }
        .camera-icon { position: absolute; bottom: 5px; right: 5px; background: #D4AF37; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid white; }
        .camera-icon i { color: #1e1e2a; font-size: 14px; }
        
        .card-body { padding: 25px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 0.7rem; font-weight: bold; color: #888; text-transform: uppercase; margin-bottom: 8px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #D4AF37; }
        input { width: 100%; padding: 14px 15px 14px 45px; border: 2px solid #eee; border-radius: 15px; font-size: 1rem; outline: none; background: #fcfcfc; }
        input:focus { border-color: #D4AF37; }
        .btn-save { width: 100%; background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%); color: white; padding: 15px; border: none; border-radius: 15px; font-weight: bold; font-size: 1rem; cursor: pointer; margin-top: 10px; }
        .btn-cancel { display: block; text-align: center; margin-top: 15px; color: #aaa; text-decoration: none; }
        .info-text { background: #fdfaf5; padding: 12px; border-radius: 12px; font-size: 0.7rem; color: #888; text-align: center; margin-top: 20px; }
        input:disabled { background: #f5f5f5; color: #888; }
        
        @media (max-width: 768px) {
            .user-name { max-width: 90px; font-size: 0.7rem; }
            .user-menu img { width: 28px; height: 28px; }
            .dropdown { min-width: 180px; right: -5px; }
            .avatar-img { width: 80px; height: 80px; }
            .camera-icon { width: 28px; height: 28px; }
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
            <div class="dropdown-header"><strong><?= htmlspecialchars($nama_user) ?></strong><div class="user-email">ID: #<?= $id_user ?> | <?= strtoupper($role) ?></div></div>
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
</nav>

<div class="container">
    <div class="profile-card">
        <div class="card-header">
            <h2><i class="fas fa-user-edit"></i> Edit Profil</h2>
            <p>Perbarui informasi akun Anda</p>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="avatar-section">
                <div class="avatar-container">
                    <img src="<?= $foto_profil ?>" class="avatar-img" id="previewImg" onerror="this.src='https://randomuser.me/api/portraits/lego/1.jpg'">
                    <label for="foto_input" class="camera-icon"><i class="fas fa-camera"></i></label>
                    <input type="file" name="foto" id="foto_input" accept="image/*" style="display: none;" onchange="previewImage(this)">
                </div>
            </div>
            
            <div class="card-body">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap</label>
                    <div class="input-wrapper"><i class="fas fa-user-circle"></i><input type="text" name="nama_input" value="<?= htmlspecialchars($user['nama'] ?? '') ?>" required></div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <div class="input-wrapper"><i class="fas fa-envelope"></i><input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled></div>
                    <small style="color:#aaa;">Email tidak dapat diubah</small>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password Baru</label>
                    <div class="input-wrapper"><i class="fas fa-key"></i><input type="password" name="password_baru" placeholder="Kosongkan jika tidak ingin mengganti password"></div>
                </div>
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan Perubahan</button>
                <a href="index.php" class="btn-cancel"><i class="fas fa-times"></i> Batal</a>
                <div class="info-text"><i class="fas fa-info-circle"></i> Foto profil akan otomatis menggunakan gambar default jika tidak diupload</div>
            </div>
        </form>
    </div>
</div>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) { document.getElementById('previewImg').src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
</body>
</html>