<?php
include 'koneksi.php';

if (isset($_SESSION['id_user'])) {
    header('Location: /legacy/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role_input = $_POST['role'];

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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            background: white;
            border-radius: 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #1e1e2a 0%, #2d2d3a 100%);
            padding: 30px 25px;
            text-align: center;
        }
        
        .logo-icon {
            width: 65px;
            height: 65px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        
        .logo-icon i {
            font-size: 30px;
            color: #1e1e2a;
        }
        
        .login-header h2 {
            color: #D4AF37;
            font-size: 1.5rem;
            margin-bottom: 3px;
        }
        
        .login-header p {
            color: rgba(255,255,255,0.7);
            font-size: 0.75rem;
        }
        
        .login-body {
            padding: 30px 25px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: bold;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #D4AF37;
            font-size: 0.9rem;
        }
        
        .input-group input,
        .input-group select {
            width: 100%;
            padding: 12px 15px 12px 42px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            outline: none;
            background: #fcfcfc;
            appearance: none;
        }
        
        .input-group select {
            cursor: pointer;
        }
        
        .input-group input:focus,
        .input-group select:focus {
            border-color: #D4AF37;
            background: white;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #D4AF37 0%, #C59B27 100%);
            color: #1e1e2a;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: bold;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
        }
        
        .error i {
            font-size: 1rem;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 0.8rem;
            color: #888;
        }
        
        .register-link a {
            color: #D4AF37;
            text-decoration: none;
            font-weight: bold;
        }
        
        /* Mobile */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            
            .login-header {
                padding: 25px 20px;
            }
            
            .logo-icon {
                width: 55px;
                height: 55px;
            }
            
            .logo-icon i {
                font-size: 26px;
            }
            
            .login-header h2 {
                font-size: 1.3rem;
            }
            
            .login-body {
                padding: 25px 20px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .input-group input,
            .input-group select {
                padding: 11px 15px 11px 40px;
                font-size: 0.85rem;
            }
            
            .input-group i {
                left: 12px;
                font-size: 0.85rem;
            }
            
            .btn-login {
                padding: 12px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-header">
        <div class="logo-icon">
            <i class="fas fa-gavel"></i>
        </div>
        <h2>LELANG AGUNG</h2>
        <p>✦ Premier Auction House ✦</p>
    </div>
    
    <div class="login-body">
        <?php if (isset($error)) { ?> 
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i>
                <?= $error ?>
            </div> 
        <?php } ?>
        
        <form method="POST">
            <div class="form-group">
                <label>LOGIN SEBAGAI</label>
                <div class="input-group">
                    <i class="fas fa-users"></i>
                    <select name="role" id="roleSelect">
                        <option value="user">👤 Pelanggan (User)</option>
                        <option value="admin">🛡️ Administrator</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>EMAIL</label>
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan Email" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>PASSWORD</label>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan Password" required>
                </div>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> MASUK KE GALERI
            </button>
        </form>
        
        <div class="register-link">
            Belum punya akun? 
            <a href="registrasi.php" id="registerLink">Daftar Pelanggan Baru</a>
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