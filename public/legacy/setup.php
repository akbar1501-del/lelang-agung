<?php

require_once 'koneksi.php';

try {
    // Tabel users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id_user INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'user',
            foto TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Tabel barang
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS barang (
            id_barang INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_barang TEXT NOT NULL,
            deskripsi TEXT,
            gambar TEXT,
            harga_awal INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ');

    // Tabel lelang
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS lelang (
            id_lelang INTEGER PRIMARY KEY AUTOINCREMENT,
            id_barang INTEGER NOT NULL,
            harga_akhir INTEGER,
            id_user_pemenang INTEGER,
            status TEXT DEFAULT 'dibuka',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE
        )
    ");

    // Tabel history_lelang
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS history_lelang (
            id_history INTEGER PRIMARY KEY AUTOINCREMENT,
            id_lelang INTEGER NOT NULL,
            id_user INTEGER NOT NULL,
            penawaran_harga INTEGER NOT NULL,
            tgl_penawaran DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_lelang) REFERENCES lelang(id_lelang) ON DELETE CASCADE,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
        )
    ');

    echo '✅ Database berhasil dibuat!<br>';
    echo "<a href='beranda.php'>Klik untuk ke Beranda</a>";

} catch (PDOException $e) {
    echo 'Error: '.$e->getMessage();
}
