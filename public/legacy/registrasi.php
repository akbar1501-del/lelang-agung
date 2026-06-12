<?php
include 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = 'user';

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Semua field harus diisi!';
    } else {
        try {
            $cek = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $cek->execute([$email]);

            if ($cek->rowCount() > 0) {
                $error = 'Email sudah digunakan!';
            } else {
                $sql = 'INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $role]);

                $ambil = $pdo->prepare('SELECT * FROM users WHERE email = ?');
                $ambil->execute([$email]);
                $user = $ambil->fetch();

                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['nama'] = $user['nama'];

                echo "<script>alert('Akun berhasil dibuat! Selamat datang, $nama.'); window.location='index.php';</script>";
                exit;
            }
        } catch (Exception $e) {
            $error = 'Gagal mendaftar: '.$e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Daftar | Lelang Agung</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        
        .register-card {
            background: white;
            border-radius: 24px;
            width: 100%;
            max-width: 380px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .register-header {
            background: #1a1a2e;
            padding: 28px 20px;
            text-align: center;
        }
        
        .logo-icon {
            width: 56px;
            height: 56px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        
        .logo-icon i {
            font-size: 28px;
            color: #1a1a2e;
        }
        
        .register-header h1 {
            color: #D4AF37;
            font-size: 1.4rem;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .register-header p {
            color: rgba(255,255,255,0.6);
            font-size: 0.7rem;
        }
        
        .register-body {
            padding: 24px 20px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .input-icon {
            position: relative;
            width: 100%;
        }
        
        .input-icon i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #D4AF37;
            font-size: 16px;
        }
        
        .input-icon input {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: 1.5px solid #e0e0e0;
            border-radius: 12px;
            font-size: 15px;
            outline: none;
            background: #fafafa;
            transition: all 0.2s;
            font-family: inherit;
        }
        
        .input-icon input:focus {
            border-color: #D4AF37;
            background: white;
        }
        
        .btn-register {
            width: 100%;
            background: #D4AF37;
            color: #1a1a2e;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            margin-top: 8px;
            transition: 0.2s;
        }
        
        .btn-register:hover {
            background: #c5a32e;
        }
        
        .error-box {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #eee;
            font-size: 13px;
            color: #888;
        }
        
        .login-link a {
            color: #D4AF37;
            text-decoration: none;
            font-weight: 600;
        }
        
        .info-text {
            text-align: center;
            color: #888;
            font-size: 13px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="register-card">
    <div class="register-header">
        <div class="logo-icon">
            <i class="fas fa-gavel"></i>
        </div>
        <h1>LELANG AGUNG</h1>
        <p>✦ Premier Auction House ✦</p>
    </div>
    
    <div class="register-body">
        <div class="info-text">Daftar Akun Baru</div>
        
        <?php if (!empty($error)) { ?>
            <div class="error-box">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php } ?>
        
        <form method="POST">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" name="nama" placeholder="Nama Lengkap" required>
                </div>
            </div>
            
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Email" required>
                </div>
            </div>
            
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
            </div>
            
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> DAFTAR
            </button>
        </form>
        
        <div class="login-link">
            Sudah punya akun? <a href="akun.php">Login</a>
        </div>
    </div>
</div>

</body>
</html>