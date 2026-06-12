<?php
include 'koneksi.php';

if (isset($_SESSION['id_user'])) {
    header('Location: /legacy/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role_input = $_POST['role'] ?? 'user';

    if (empty($email) || empty($password)) {
        $error = 'Email dan Password harus diisi!';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
            $stmt->execute([$email, $role_input]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['nama'] = $user['nama'];

                header('Location: /legacy/index.php');
                exit;
            } else {
                $error = 'Email atau Password salah!';
            }
        } catch (Exception $e) {
            $error = 'Error: '.$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Login | Lelang Agung</title>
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
        
        .login-card {
            background: white;
            border-radius: 24px;
            width: 100%;
            max-width: 380px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .login-header {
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
        
        .login-header h1 {
            color: #D4AF37;
            font-size: 1.4rem;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .login-header p {
            color: rgba(255,255,255,0.6);
            font-size: 0.7rem;
        }
        
        .login-body {
            padding: 24px 20px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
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
        
        .input-icon input,
        .input-icon select {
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
        
        .input-icon select {
            appearance: none;
            cursor: pointer;
        }
        
        .input-icon input:focus,
        .input-icon select:focus {
            border-color: #D4AF37;
            background: white;
        }
        
        .btn-login {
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
        
        .btn-login:hover {
            background: #c5a32e;
            transform: scale(1.01);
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
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #eee;
            font-size: 13px;
            color: #888;
        }
        
        .register-link a {
            color: #D4AF37;
            text-decoration: none;
            font-weight: 600;
        }
        
        .small-text {
            font-size: 11px;
            color: #aaa;
            text-align: center;
            margin-top: 16px;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="logo-icon">
            <i class="fas fa-gavel"></i>
        </div>
        <h1>LELANG AGUNG</h1>
        <p>✦ Premier Auction House ✦</p>
    </div>
    
    <div class="login-body">
        <?php if (!empty($error)) { ?>
            <div class="error-box">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php } ?>
        
        <form method="POST">
            <div class="form-group">
                <label>LOGIN SEBAGAI</label>
                <div class="input-icon">
                    <i class="fas fa-users"></i>
                    <select name="role" id="roleSelect">
                        <option value="user">Pelanggan (User)</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>EMAIL</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan email" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>PASSWORD</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> MASUK
            </button>
        </form>
        
        <div class="register-link">
            Belum punya akun? 
            <a href="registrasi.php" id="registerLink">Daftar Pelanggan Baru</a>
        </div>
        
        <div class="small-text">
            <i class="fas fa-shield-alt"></i> Aman & Terpercaya
        </div>
    </div>
</div>

<script>
    const roleSelect = document.getElementById('roleSelect');
    const registerLink = document.getElementById('registerLink');
    
    roleSelect.addEventListener('change', function() {
        if (this.value === 'admin') {
            registerLink.innerText = 'Daftar Admin Baru (PIN)';
            registerLink.href = 'register_admin.php';
        } else {
            registerLink.innerText = 'Daftar Pelanggan Baru';
            registerLink.href = 'registrasi.php';
        }
    });
</script>

</body>
</html>