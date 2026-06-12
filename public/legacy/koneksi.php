<?php

// ========== KONEKSI SQLITE UNTUK LARAVEL ==========

// Mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Path ke database SQLite (di folder database project Laravel)
$db_path = __DIR__.'/../../database/database.sqlite';

// Buat folder database jika belum ada
if (! file_exists(dirname($db_path))) {
    mkdir(dirname($db_path), 0777, true);
}

// Buat file database jika belum ada
if (! file_exists($db_path)) {
    touch($db_path);
}

try {
    $pdo = new PDO('sqlite:'.$db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit('Koneksi database gagal: '.$e->getMessage());
}

// Fungsi helper
function redirect($url)
{
    header("Location: $url");
    exit;
}

function back()
{
    if (isset($_SERVER['HTTP_REFERER'])) {
        header('Location: '.$_SERVER['HTTP_REFERER']);
    } else {
        header('Location: index.php');
    }
    exit;
}

// Tandai koneksi berhasil
define('DB_CONNECTED', true);
