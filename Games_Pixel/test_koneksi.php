<?php
// test_koneksi.php - File untuk cek koneksi database
echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<style>
    body { font-family: monospace; background: #0d0221; color: #05d9e8; padding: 20px; }
    .success { color: #00ff41; }
    .error { color: #ff2a6d; }
    .box { border: 2px solid #05d9e8; padding: 15px; margin: 10px 0; background: #1a1a2e; }
    h2 { color: #ff2a6d; }
</style>";
echo "</head><body>";

echo "<h2>🔧 DEBUG: Koneksi Database Arcade Quiz</h2>";

// ============================================
// TEST 1: Cek ekstensi MySQLi
// ============================================
echo "<div class='box'>";
echo "<h3>TEST 1: Cek Ekstensi MySQLi</h3>";
if (extension_loaded('mysqli')) {
    echo "<p class='success'>✅ Ekstensi MySQLi AKTIF</p>";
} else {
    echo "<p class='error'>❌ Ekstensi MySQLi TIDAK AKTIF!</p>";
    echo "<p>Install: Buka php.ini, cari ;extension=mysqli, hapus titik koma (;)</p>";
}
echo "</div>";

// ============================================
// TEST 2: Cek koneksi database
// ============================================
echo "<div class='box'>";
echo "<h3>TEST 2: Koneksi ke Database</h3>";

$host = 'localhost:3306';
$user = 'root';
$pass = '';  // Default Laragon kosong
$dbname = 'arcade_quiz';

echo "<p>Mencoba koneksi ke: <strong>$host</strong> | User: <strong>$user</strong> | DB: <strong>$dbname</strong></p>";

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    echo "<p class='error'>❌ KONEKSI GAGAL!</p>";
    echo "<p>Error: " . $conn->connect_error . "</p>";
    echo "<p><strong>Solusi:</strong></p>";
    echo "<ul>";
    echo "<li>Pastikan Laragon/MySQL sudah running</li>";
    echo "<li>Cek password root (default Laragon: kosong)</li>";
    echo "<li>Cek port MySQL (default: 3306)</li>";
    echo "</ul>";
} else {
    echo "<p class='success'>✅ Koneksi ke MySQL BERHASIL!</p>";
    
    // Cek database exists
    $result = $conn->query("SHOW DATABASES LIKE '$dbname'");
    if ($result->num_rows > 0) {
        echo "<p class='success'>✅ Database '$dbname' DITEMUKAN!</p>";
        
        // Coba select database
        if ($conn->select_db($dbname)) {
            echo "<p class='success'>✅ Database '$dbname' bisa diakses!</p>";
            
            // Cek tabel
            $tables = $conn->query("SHOW TABLES");
            echo "<p><strong>Tabel yang ada:</strong></p><ul>";
            while ($row = $tables->fetch_array()) {
                echo "<li>📁 " . $row[0] . "</li>";
            }
            echo "</ul>";
            
            // Cek data
            $songs = $conn->query("SELECT COUNT(*) as total FROM songs");
            $song_count = $songs->fetch_assoc()['total'];
            echo "<p>🎵 Jumlah lagu: <strong>$song_count</strong></p>";
            
            $questions = $conn->query("SELECT COUNT(*) as total FROM questions");
            $question_count = $questions->fetch_assoc()['total'];
            echo "<p>❓ Jumlah pertanyaan: <strong>$question_count</strong></p>";
            
        } else {
            echo "<p class='error'>❌ Tidak bisa select database '$dbname'</p>";
        }
    } else {
        echo "<p class='error'>❌ Database '$dbname' TIDAK DITEMUKAN!</p>";
        echo "<p><strong>Solusi:</strong> Import file database.sql ke phpMyAdmin</p>";
        echo "<p>Langkah:</p>";
        echo "<ol>";
        echo "<li>Buka http://localhost/phpmyadmin</li>";
        echo "<li>Klik 'New' / 'Baru' untuk buat database</li>";
        echo "<li>Nama database: <strong>arcade_quiz</strong></li>";
        echo "<li>Klik 'Import' tab</li>";
        echo "<li>Pilih file database.sql</li>";
        echo "<li>Klik 'Go'</li>";
        echo "</ol>";
    }
}
$conn->close();
echo "</div>";

// ============================================
// TEST 3: Cek file config.php
// ============================================
echo "<div class='box'>";
echo "<h3>TEST 3: Cek File config.php</h3>";
$config_path = __DIR__ . '/config.php';
if (file_exists($config_path)) {
    echo "<p class='success'>✅ File config.php DITEMUKAN</p>";
    echo "<p>Lokasi: $config_path</p>";
    
    // Cek isi config
    $config_content = file_get_contents($config_path);
    if (strpos($config_content, 'BASE_URL') !== false) {
        echo "<p class='success'>✅ Constant BASE_URL ditemukan</p>";
    } else {
        echo "<p class='error'>❌ Constant BASE_URL TIDAK ditemukan!</p>";
    }
} else {
    echo "<p class='error'>❌ File config.php TIDAK DITEMUKAN!</p>";
    echo "<p>Lokasi yang dicari: $config_path</p>";
}
echo "</div>";

// ============================================
// TEST 4: Cek struktur folder
// ============================================
echo "<div class='box'>";
echo "<h3>TEST 4: Cek Struktur File</h3>";
$files = ['config.php', 'index.php', 'game.php', 'gameover.php', 'style.css', 'database.sql'];
foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "<p class='success'>✅ $file</p>";
    } else {
        echo "<p class='error'>❌ $file (TIDAK ADA!)</p>";
    }
}
echo "</div>";

// ============================================
// TEST 5: Cek PHP Version
// ============================================
echo "<div class='box'>";
echo "<h3>TEST 5: Info PHP</h3>";
echo "<p>Versi PHP: <strong>" . phpversion() . "</strong></p>";
echo "<p>Server: <strong>" . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</strong></p>";
echo "<p>Document Root: <strong>" . $_SERVER['DOCUMENT_ROOT'] . "</strong></p>";
echo "<p>Current Path: <strong>" . __DIR__ . "</strong></p>";
echo "</div>";

echo "</body></html>";
?>