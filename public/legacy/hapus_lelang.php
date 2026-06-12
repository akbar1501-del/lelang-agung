<?php
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id_lelang = $_GET['id'];

    try {
        $pdo->beginTransaction();

        // 1. Ambil ID barang sebelum lelangnya dihapus
        $stmt = $pdo->prepare("SELECT id_barang FROM lelang WHERE id_lelang = ?");
        $stmt->execute([$id_lelang]);
        $lelang = $stmt->fetch();

        if ($lelang) {
            $id_barang = $lelang['id_barang'];

            // 2. HAPUS RIWAYAT (History) - Ini kuncinya agar barang terjual bisa dihapus
            $stmt1 = $pdo->prepare("DELETE FROM history_lelang WHERE id_lelang = ?");
            $stmt1->execute([$id_lelang]);

            // 3. HAPUS DATA LELANG
            $stmt2 = $pdo->prepare("DELETE FROM lelang WHERE id_lelang = ?");
            $stmt2->execute([$id_lelang]);

            // 4. HAPUS DATA BARANG
            $stmt3 = $pdo->prepare("DELETE FROM barang WHERE id_barang = ?");
            $stmt3->execute([$id_barang]);

            $pdo->commit();
            echo "<script>alert('Lelang Berhasil Dihapus Sepenuhnya!'); window.location='index.php';</script>";
        } else {
            echo "<script>alert('Data tidak ditemukan!'); window.location='index.php';</script>";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Gagal Menghapus: " . $e->getMessage();
    }
}
?>