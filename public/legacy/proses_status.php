<?php
include 'koneksi.php';

if (isset($_GET['id']) && $_GET['aksi'] == 'terjual') {
    $id_lelang = $_GET['id'];
    
    try {
        // Kita ubah status menjadi 'ditutup' agar tidak bisa ditawar lagi
        $stmt = $pdo->prepare("UPDATE lelang SET status = 'ditutup' WHERE id_lelang = ?");
        $stmt->execute([$id_lelang]);
        
        echo "<script>alert('Lelang Berhasil Disetujui & Ditutup!'); window.location='detail.php?id=$id_lelang&role=admin';</script>";
    } catch (Exception $e) {
        echo "Error database: " . $e->getMessage();
    }
    // ... di dalam proses_status.php saat aksi == 'terjual' ...

// 1. Ambil data penawar tertinggi dulu
$stmt_top = $pdo->prepare("SELECT * FROM history_lelang_temp WHERE id_lelang = ? ORDER BY penawaran_harga DESC LIMIT 1");
$stmt_top->execute([$id_lelang]);
$pemenang = $stmt_top->fetch();

if ($pemenang) {
    // 2. Masukkan ke tabel history_lelang sesuai ERD
    $ins = $pdo->prepare("INSERT INTO history_lelang (id_lelang, id_barang, id_user, harga_akhir, tgl_penutupan, status_menang) 
                          VALUES (?, ?, ?, ?, NOW(), 'Menang')");
    $ins->execute([$id_lelang, $id_barang, $pemenang['id_user'], $pemenang['penawaran_harga']]);

    // 3. Update status lelang utama
    $upd = $pdo->prepare("UPDATE lelang SET status = 'ditutup' WHERE id_lelang = ?");
    $upd->execute([$id_lelang]);
}
}
?>