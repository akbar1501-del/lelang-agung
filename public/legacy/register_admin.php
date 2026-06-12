<?php
include 'koneksi.php';

$pesan = '';
$pesan_type = '';

// PIN khusus untuk daftar admin
$ADMIN_PIN = '192811';

if (isset($_POST['register'])) {
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    $pin = $_POST['pin'] ?? '';
    $role = 'admin';
    $foto = '';

    // Validasi PIN
    if ($pin !== $ADMIN_PIN) {
        $pesan = 'PIN salah! Anda tidak dapat mendaftar sebagai admin.';
        $pesan_type = 'error';
    } elseif ($password !== $konfirmasi_password) {
        $pesan = 'Password dan Konfirmasi Password tidak sama!';
        $pesan_type = 'error';
    } elseif (empty($nama) || empty($email) || empty($password)) {
        $pesan = 'Semua field harus diisi!';
        $pesan_type = 'error';
    } else {
        try {
            $cek = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $cek->execute([$email]);

            if ($cek->rowCount() > 0) {
                $pesan = 'Email sudah terdaftar!';
                $pesan_type = 'error';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $sql = 'INSERT INTO users (nama, email, password, role, foto) VALUES (?, ?, ?, ?, ?)';
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute([$nama, $email, $hashed_password, $role, $foto])) {
                    // Langsung login
                    $ambil = $pdo->prepare('SELECT * FROM users WHERE email = ?');
                    $ambil->execute([$email]);
                    $user = $ambil->fetch();

                    $_SESSION['id_user'] = $user['id_user'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['nama'] = $user['nama'];

                    echo "<script>alert('Registrasi Admin Berhasil! Selamat datang, $nama.'); window.location='index.php';</script>";
                    exit;
                } else {
                    $pesan = 'Gagal mendaftar.';
                    $pesan_type = 'error';
                }
            }
        } catch (PDOException $e) {
            $pesan = 'Error Database: '.$e->getMessage();
            $pesan_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Register Admin | Lelang Agung</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .register-container {
            width: 100%;
            max-width: 500px;
        }
        
        .register-card {
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            animation: fadeInUp 0.5s ease;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card-header {
            background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%);
            padding: 35px 30px;
            text-align: center;
        }
        
        .card-header .icon {
            width: 80px;
            height: 80px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .card-header .icon i {
            font-size: 40px;
            color: #1e1e2a;
        }
        
        .card-header h2 {
            color: #D4AF37;
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .card-header p {
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
        }
        
        .card-body {
            padding: 35px 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: bold;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .label-icon {
            margin-right: 5px;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #D4AF37;
            font-size: 1rem;
        }
        
        .input-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #eee;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
            background: #fcfcfc;
        }
        
        .input-group input:focus {
            border-color: #D4AF37;
            background: white;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .btn-register {
            width: 100%;
            background: linear-gradient(135deg, #D4AF37 0%, #C59B27 100%);
            color: #1e1e2a;
            padding: 16px;
            border: none;
            border-radius: 15px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 175, 55, 0.3);
        }
        
        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .login-link a {
            color: #D4AF37;
            text-decoration: none;
            font-weight: bold;
        }
        
        .pin-info {
            background: #fdfaf5;
            padding: 10px;
            border-radius: 10px;
            font-size: 0.7rem;
            color: #888;
            text-align: center;
            margin-top: 5px;
        }
        
        .pin-info i {
            color: #D4AF37;
            margin-right: 5px;
        }
        
        @media (max-width: 768px) {
            body { padding: 15px; }
            .card-header { padding: 25px 20px; }
            .card-header .icon { width: 60px; height: 60px; }
            .card-header .icon i { font-size: 30px; }
            .card-header h2 { font-size: 1.4rem; }
            .card-body { padding: 25px 20px; }
            .input-group input { padding: 12px 15px 12px 40px; font-size: 0.9rem; }
            .btn-register { padding: 14px; font-size: 0.9rem; }
        }
    </style>
</head>
<body>
<div class="register-container">
    <div class="register-card">
        <div class="card-header">
            <div class="icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <h2>Daftar Admin Baru</h2>
            <p>Buat akun administrator untuk mengelola lelang</p>
        </div>
        
        <div class="card-body">
            <?php if ($pesan != '') { ?>
                <div class="alert alert-<?= $pesan_type ?>">
                    <i class="fas fa-<?= $pesan_type == 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php } ?>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user label-icon"></i> Nama Lengkap</label>
                    <div class="input-group">
                        <i class="fas fa-user-circle"></i>
                        <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope label-icon"></i> Email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="admin@example.com" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock label-icon"></i> Password</label>
                    <div class="input-group">
                        <i class="fas fa-key"></i>
                        <input type="password" name="password" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-check-circle label-icon"></i> Konfirmasi Password</label>
                    <div class="input-group">
                        <i class="fas fa-check"></i>
                        <input type="password" name="konfirmasi_password" placeholder="Ulangi password" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-key label-icon"></i> PIN Admin</label>
                    <div class="input-group">
                        <i class="fas fa-shield-alt"></i>
                        <input type="password" name="pin" placeholder="Masukkan PIN admin" required>
                    </div>
                    <div class="pin-info">
                        <i class="fas fa-info-circle"></i> PIN admin diperlukan untuk mendaftar sebagai administrator. Hubungi pemilik website untuk mendapatkan PIN.
                    </div>
                </div>
                
                <button type="submit" name="register" class="btn-register">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </button>
                
                <div class="login-link">
                    Sudah punya akun? <a href="akun.php">Login di sini</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>