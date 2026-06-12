<?php
include 'koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: akun.php");
    exit;
}

$id_lelang = $_GET['id'] ?? null;
$id_user = $_SESSION['id_user'];

$stmt = $pdo->prepare("SELECT b.*, l.id_lelang, l.harga_akhir, l.status FROM barang b JOIN lelang l ON b.id_barang = l.id_barang WHERE l.id_lelang = ?");
$stmt->execute([$id_lelang]);
$data = $stmt->fetch();

if (!$data) { die("Data tidak ditemukan"); }

$error_msg = "";

if (isset($_POST['bid'])) {
    $harga_penawaran = $_POST['harga_bid'];
    $harga_sekarang = $data['harga_akhir'] ?: $data['harga_awal'];

    if ($harga_penawaran <= $harga_sekarang) {
        $error_msg = "Tawaran harus lebih tinggi dari harga saat ini!";
    } else {
        try {
            $sql = "UPDATE lelang SET harga_akhir = ?, id_user_pemenang = ? WHERE id_lelang = ?";
            $update = $pdo->prepare($sql);
            $update->execute([$harga_penawaran, $id_user, $id_lelang]);
            
            echo "<script>alert('Berhasil menawar!'); window.location='index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error_msg = "Gagal SQL: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tawar Barang</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #faf9f8; display: flex; justify-content: center; padding: 40px 20px; }
        .card { background: white; max-width: 400px; width: 100%; border-radius: 25px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.05); text-align: center; }
        .img { width: 100%; height: 230px; object-fit: cover; background: #eee; }
        .p-4 { padding: 25px; }
        .price-tag { background: #1e1e2a; color: white; padding: 20px; border-radius: 15px; margin: 20px 0; }
        .price-tag div { font-size: 24px; font-weight: bold; margin-top: 5px; }
        input { width: 100%; padding: 15px; border-radius: 12px; border: 1px solid #ddd; margin-bottom: 15px; box-sizing: border-box; text-align: center; font-size: 16px; }
        button { width: 100%; padding: 15px; background: #9b7b4c; color: white; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        button:hover { background: #7d633d; }
        .err { color: #d63031; background: #fab1a033; padding: 15px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; }
    </style>
</head>
<body>

<div class="card">
    <img src="<?= $data['gambar'] ?>" class="img" onerror="this.src='https://via.placeholder.com/400x230?text=No+Image'">
    <div class="p-4">
        <h2 style="margin: 0;"><?= htmlspecialchars($data['nama_barang']) ?></h2>
        
        <div class="price-tag">
            <small style="opacity: 0.6;">HARGA SAAT INI</small>
            <div>Rp <?= number_format($data['harga_akhir'] ?: $data['harga_awal'], 0, ',', '.') ?></div>
        </div>

        <?php if ($error_msg): ?>
            <div class="err"><?= $error_msg ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="number" name="harga_bid" placeholder="Masukkan harga (tanpa titik)" required>
            <button type="submit" name="bid">KIRIM PENAWARAN</button>
        </form>
        
        <a href="index.php" style="display: block; margin-top: 20px; color: #bbb; text-decoration: none; font-size: 13px;">Batal & Kembali</a>
    </div>
</div>

</body>
</html>