<?php 
include 'koneksi.php'; 

if (!isset($_SESSION['id_user'])) {
    header("Location: akun.php");
    exit;
}

$user_id = $_SESSION['id_user'];

try {
    // Barang Dimenangkan
    $sql_menang = "SELECT b.nama_barang, b.deskripsi, b.gambar, l.harga_akhir 
                   FROM lelang l
                   JOIN barang b ON l.id_barang = b.id_barang
                   WHERE l.status = 'ditutup' AND l.id_user_pemenang = ?";
    $stmt1 = $pdo->prepare($sql_menang);
    $stmt1->execute([$user_id]);
    $menang = $stmt1->fetchAll();

    // Riwayat Penawaran
    $sql_bid = "SELECT h.penawaran_harga, b.nama_barang, l.status
                FROM history_lelang h
                JOIN lelang l ON h.id_lelang = l.id_lelang
                JOIN barang b ON l.id_barang = b.id_barang
                WHERE h.id_user = ?
                ORDER BY h.penawaran_harga DESC";
    $stmt2 = $pdo->prepare($sql_bid);
    $stmt2->execute([$user_id]);
    $semua_bid = $stmt2->fetchAll();

} catch (PDOException $e) {
    die("Gagal memuat riwayat: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Aktivitas Saya</title>
    <style>
        body { font-family: sans-serif; background: #faf9f8; padding: 20px; color: #333; }
        .container { max-width: 700px; margin: auto; }
        .card { background: white; padding: 15px; border-radius: 10px; margin-bottom: 10px; border: 1px solid #ddd; display: flex; align-items: center; }
        .img-box { width: 80px; height: 80px; margin-right: 15px; background: #eee; border-radius: 8px; overflow: hidden; }
        .img-box img { width: 100%; height: 100%; object-fit: cover; }
        .status { font-size: 0.7rem; font-weight: bold; text-transform: uppercase; padding: 3px 8px; border-radius: 10px; }
        .win { background: #e6f7ee; color: #27ae60; }
        .bid { background: #f0f0f0; color: #666; }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" style="text-decoration: none; color: #9b7b4c;">← Kembali ke Beranda</a>
    <h1>Riwayat Saya</h1>

    <h3>🏆 Barang yang Dimenangkan</h3>
    <?php if ($menang): ?>
        <?php foreach ($menang as $m): ?>
            <div class="card">
                <div class="img-box">
                    <?php $src = (strpos($m['gambar'], 'http') === 0) ? $m['gambar'] : 'uploads/' . $m['gambar']; ?>
                    <img src="<?= $src ?>" onerror="this.src='https://via.placeholder.com/80';">
                </div>
                <div>
                    <span class="status win">Menang</span>
                    <h4 style="margin: 5px 0;"><?= htmlspecialchars($m['nama_barang']) ?></h4>
                    <p style="margin: 0; font-weight: bold; color: #9b7b4c;">Rp <?= number_format($m['harga_akhir'], 0, ',', '.') ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="color: #999;">Belum ada barang yang dimenangkan.</p>
    <?php endif; ?>

    <hr style="margin: 30px 0; border: 0; border-top: 1px solid #ddd;">

    <h3>💬 Riwayat Tawaran Anda</h3>
    <?php if ($semua_bid): ?>
        <?php foreach ($semua_bid as $b): ?>
            <div class="card">
                <div style="flex-grow: 1;">
                    <span class="status bid">History Bid</span>
                    <h4 style="margin: 5px 0;"><?= htmlspecialchars($b['nama_barang']) ?></h4>
                    <p style="margin: 0;">Anda menawar: <strong>Rp <?= number_format($b['penawaran_harga'], 0, ',', '.') ?></strong></p>
                    <small>Status Lelang: <?= strtoupper($b['status']) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="color: #999;">Anda belum pernah melakukan penawaran.</p>
    <?php endif; ?>
</div>

</body>
</html>