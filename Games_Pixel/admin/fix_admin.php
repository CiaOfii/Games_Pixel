<?php
require_once 'config.php';

// Hapus admin lama (kalau ada)
$db = getDB();
$db->query("DELETE FROM admins WHERE username = 'admin'");

// Buat admin baru
$username = 'admin';
$password = 'admin123';  // Password yang mudah diingat
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

$stmt = $db->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $hash);
$stmt->execute();

echo "<!DOCTYPE html>
<html>
<head>
<style>
    body { 
        font-family: 'Press Start 2P', cursive; 
        background: #0d0221; 
        color: #05d9e8; 
        padding: 40px; 
        line-height: 2; 
    }
    .box { 
        border: 3px solid #00ff41; 
        padding: 30px; 
        max-width: 600px; 
        margin: 0 auto; 
        background: #1a1a2e; 
    }
    h2 { color: #00ff41; text-shadow: 0 0 10px #00ff41; }
    .info { color: #ff2a6d; font-size: 14px; }
    a { color: #05d9e8; display: inline-block; margin-top: 20px; }
</style>
</head>
<body>

<div class='box'>
    <h2>✅ ADMIN BERHASIL DIBUAT!</h2>
    <hr style='border-color: #05d9e8;'>
    <p>Username: <span class='info'>admin</span></p>
    <p>Password: <span class='info'>admin123</span></p>
    <hr style='border-color: #05d9e8;'>
    <p style='font-size: 10px; color: #888;'>Silakan login sekarang:</p>
    <a href='admin.php'>→ KE HALAMAN LOGIN</a>
</div>

</body>
</html>";

$stmt->close();
$db->close();
?>