<?php

require_once 'koneksi.php';

echo '<h1>Cek Struktur Tabel Users</h1>';

try {
    // Cek kolom di tabel users
    $columns = $pdo->query('PRAGMA table_info(users)');
    $cols = $columns->fetchAll();

    echo "<h3>Kolom dalam tabel 'users':</h3>";
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #333; color: white;'><th>Kolom</th><th>Tipe</th><th>Nullable</th><th>Default</th></tr>";
    foreach ($cols as $col) {
        echo '<tr>';
        echo '<td><strong>'.$col['name'].'</strong></td>';
        echo '<td>'.$col['type'].'</td>';
        echo '<td>'.($col['notnull'] ? 'NOT NULL' : 'NULL').'</td>';
        echo '<td>'.($col['dflt_value'] ?? '-').'</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Cek data yang sudah ada
    $data = $pdo->query('SELECT * FROM users');
    $rows = $data->fetchAll();

    echo "<h3>Data dalam tabel 'users' (".count($rows).' baris):</h3>';
    if (count($rows) > 0) {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
        echo "<tr style='background: #333; color: white;'>";
        foreach (array_keys($rows[0]) as $col) {
            echo "<th>$col</th>";
        }
        echo '</tr>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>'.htmlspecialchars($value ?? '-').'</td>';
            }
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo "<p style='color: orange'>⚠️ Belum ada data user. Silakan registrasi.</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'>Error: ".$e->getMessage().'</p>';
}
