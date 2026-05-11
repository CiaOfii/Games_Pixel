<?php
// config.php - Koneksi Database Arcade Quiz
// Lokasi: D:\laragon\www\pratikum_crud\Games\config.php

// ============================================
// KONFIGURASI DATABASE
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Default Laragon
define('DB_PASS', '');            // Default Laragon (kosong)
define('DB_NAME', 'arcade_quiz');

// ============================================
// BASE URL - PENTING!
// ============================================
define('BASE_URL', 'http://localhost/pratikum_crud/Games/');

// ============================================
// FUNGSI KONEKSI DATABASE
// ============================================
function getDB() {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Cek error koneksi
    if ($db->connect_error) {
        die("DB ERROR: " . $db->connect_error);
    }
    
    // Cek error koneksi
    if ($db->connect_error) {
        die("
        <div style='font-family: monospace; background: #0d0221; color: #ff2a6d; padding: 20px;'>
            <h2>❌ KONEKSI DATABASE GAGAL</h2>
            <p><strong>Error:</strong> " . $db->connect_error . "</p>
            <hr style='border-color: #05d9e8;'>
            <p><strong>Cek:</strong></p>
            <ul>
                <li>Apakah Laragon/MySQL sudah running?</li>
                <li>Apakah database 'arcade_quiz' sudah dibuat?</li>
                <li>Apakah password root benar? (default Laragon: kosong)</li>
            </ul>
            <p>Buka: <a href='test_koneksi.php' style='color: #05d9e8;'>test_koneksi.php</a> untuk debug</p>
        </div>");
    }
    
    $db->set_charset("utf8mb4");
    return $db;
}

// ============================================
// START SESSION
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>