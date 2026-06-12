<?php
include 'koneksi.php';
session_start();

// Simulasi user login (id_user = 1)
$id_user = 1; 
$id_lelang = $_POST['id_lelang'];
$harga_tawar = $_POST['harga_tawar'];

try {
    $pdo->beginTransaction();

    // 1. Catat ke History (Menaikkan Riwayat)
    $stmt1 = $pdo->prepare("INSERT INTO history_lelang (id_lelang, id_user, penawaran_harga) VALUES (?, ?, ?)");
    $stmt1->execute([$id_lelang, $id_user, $harga_tawar]);

    // 2. Update harga tertinggi di tabel Lelang utama
    $stmt2 = $pdo->prepare("UPDATE lelang SET harga_akhir = ?, id_user_pemenang = ? WHERE id_lelang = ?");
    $stmt2->execute([$harga_tawar, $id_user, $id_lelang]);

    $pdo->commit();
    header("Location: detail.php?id=" . $id_lelang . "&status=success");
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Gagal: " . $e->getMessage();
}
// Cek dulu status lelangnya
$stmt_cek = $pdo->prepare("SELECT status FROM lelang WHERE id_lelang = ?");
$stmt_cek->execute([$_POST['id_lelang']]);
$cek = $stmt_cek->fetch();

if ($cek['status'] !== 'dibuka') {
    echo "<script>alert('Maaf, lelang sudah ditutup!'); window.location='index.php';</script>";
    exit;
}
?>