<?php
include 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak! Login sebagai admin terlebih dahulu.");
}

$id_lelang = $_GET['id'] ?? null;

if ($id_lelang) {
    try {
        // Kita coba pakai status 'ditutup' dulu karena biasanya ENUM membatasi kata
        $sql = "UPDATE lelang SET status = 'ditutup' WHERE id_lelang = ?";
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([$id_lelang]);

        if ($success) {
            echo "<script>
                    alert('Barang berhasil dikonfirmasi selesai/terjual!');
                    window.location = 'index.php'; 
                  </script>";
        }
    } catch (PDOException $e) {
        // Jika eror truncated lagi, kita coba paksa masukkan satu huruf saja (misal '0' atau '1')
        // atau tampilkan pesan instruksi
        echo "Gagal memperbarui status. Pastikan kolom 'status' di database mencakup kata 'ditutup'. <br>";
        echo "Pesan Eror: " . $e->getMessage();
    }
} else {
    echo "ID Lelang tidak ditemukan.";
}
?>