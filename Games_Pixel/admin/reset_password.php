<?php
// admin/reset_password.php
// Lokasi: D:\laragon\www\pratikum_crud\Games\admin\reset_password.php
require_once '../config/koneksi.php';

// Cek login
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

$current_admin_id = $_SESSION['admin_id'];
$current_role = $_SESSION['admin_role'] ?? 'admin';

$success = '';
$error = '';
$admin_list = null;

// Superadmin bisa reset password admin lain
if ($current_role === 'superadmin') {
    $admin_list = $conn->query("SELECT id_admin, username, role FROM admin WHERE id_admin != $current_admin_id");
}

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Mode 1: Ganti password sendiri
    if (isset($_POST['change_own'])) {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Verifikasi password lama
        $result = $conn->query("SELECT password FROM admin WHERE id_admin = $current_admin_id");
        $admin = $result->fetch_assoc();
        
        if (!password_verify($old_password, $admin['password'])) {
            $error = 'Password lama salah!';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password baru minimal 6 karakter!';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Password baru dan konfirmasi tidak cocok!';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->query("UPDATE admin SET password = '$hashed' WHERE id_admin = $current_admin_id");
            $success = 'Password berhasil diubah!';
        }
    }
    
    // Mode 2: Superadmin reset password admin lain
    elseif (isset($_POST['reset_other']) && $current_role === 'superadmin') {
        $target_id = intval($_POST['admin_id'] ?? 0);
        $new_password = $_POST['new_password_other'] ?? '';
        
        if ($target_id === 0) {
            $error = 'Pilih admin yang akan direset!';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password baru minimal 6 karakter!';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->query("UPDATE admin SET password = '$hashed' WHERE id_admin = $target_id");
            $success = 'Password admin berhasil direset!';
        }
    }
    
    // Mode 3: Superadmin tambah admin baru
    elseif (isset($_POST['add_admin']) && $current_role === 'superadmin') {
        $new_username = $conn->real_escape_string($_POST['new_username'] ?? '');
        $new_password = $_POST['new_admin_password'] ?? '';
        $new_role = $conn->real_escape_string($_POST['new_role'] ?? 'admin');
        
        if (empty($new_username) || strlen($new_username) < 3) {
            $error = 'Username minimal 3 karakter!';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            $check = $conn->query("SELECT id_admin FROM admin WHERE username = '$new_username'");
            if ($check->num_rows > 0) {
                $error = 'Username sudah digunakan!';
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO admin (username, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $new_username, $hashed, $new_role);
                if ($stmt->execute()) {
                    $success = "Admin '$new_username' berhasil ditambahkan!";
                    // Refresh list
                    $admin_list = $conn->query("SELECT id_admin, username, role FROM admin WHERE id_admin != $current_admin_id");
                } else {
                    $error = 'Gagal menambahkan admin!';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Admin</title>
    <link rel="stylesheet" href="../assets/css/pixel-style.css">
    <style>
        .password-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 3px dashed var(--neon-purple);
        }
        
        .section-title {
            font-size: 14px;
            color: var(--neon-cyan);
            margin-bottom: 20px;
            text-shadow: 2px 2px 0px var(--neon-purple);
        }
        
        .password-requirements {
            font-size: 8px;
            color: var(--neon-purple);
            margin-top: 5px;
        }
        
        .admin-select {
            width: 100%;
            padding: 15px;
            background: var(--bg-dark);
            border: 3px solid var(--neon-cyan);
            color: var(--neon-cyan);
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            margin: 10px 0;
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8px;
            margin-left: 10px;
        }
        
        .role-superadmin {
            background: var(--neon-yellow);
            color: var(--bg-dark);
        }
        
        .role-admin {
            background: var(--neon-cyan);
            color: var(--bg-dark);
        }
        
        .current-role-display {
            background: var(--bg-dark);
            border: 2px solid var(--neon-yellow);
            padding: 10px;
            margin-bottom: 20px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="pixel-bg"></div>
    <div class="scanlines"></div>
    
    <div class="container">
        <div class="admin-header">
            <div>
                <h1 class="pixel-title" style="font-size: 18px;">🔐 KELOLA PASSWORD</h1>
            </div>
            <a href="dashboard.php" class="pixel-btn">← KEMBALI</a>
        </div>
        
        <!-- Info Role -->
        <div class="current-role-display">
            Login sebagai: <span style="color: var(--neon-cyan);"><?php echo $_SESSION['admin_username']; ?></span>
            | Role: <span class="role-badge role-<?php echo $current_role; ?>"><?php echo strtoupper($current_role); ?></span>
        </div>
        
        <?php if ($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- SECTION 1: Ganti Password Sendiri (Semua Admin) -->
        <div class="pixel-panel password-section">
            <h2 class="section-title">📝 GANTI PASSWORD SENDIRI</h2>
            
            <form method="POST" action="">
                <input type="hidden" name="change_own" value="1">
                
                <div class="form-group">
                    <label class="form-label">PASSWORD LAMA</label>
                    <input type="password" name="old_password" class="pixel-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">PASSWORD BARU</label>
                    <input type="password" name="new_password" class="pixel-input" required>
                    <p class="password-requirements">Minimal 6 karakter</p>
                </div>
                
                <div class="form-group">
                    <label class="form-label">KONFIRMASI PASSWORD BARU</label>
                    <input type="password" name="confirm_password" class="pixel-input" required>
                </div>
                
                <button type="submit" class="pixel-btn cyan" style="width: 100%;">
                    💾 UBAH PASSWORD
                </button>
            </form>
        </div>
        
        <!-- SECTION 2: Superadmin Only - Reset Password Admin Lain -->
        <?php if ($current_role === 'superadmin'): ?>
        <div class="pixel-panel password-section">
            <h2 class="section-title">⚡ RESET PASSWORD ADMIN LAIN</h2>
            
            <form method="POST" action="">
                <input type="hidden" name="reset_other" value="1">
                
                <div class="form-group">
                    <label class="form-label">PILIH ADMIN</label>
                    <select name="admin_id" class="admin-select" required>
                        <option value="">-- Pilih Admin --</option>
                        <?php 
                        if ($admin_list && $admin_list->num_rows > 0):
                            while ($admin = $admin_list->fetch_assoc()):
                        ?>
                        <option value="<?php echo $admin['id_admin']; ?>">
                            <?php echo htmlspecialchars($admin['username']); ?>
                            <span class="role-badge role-<?php echo $admin['role']; ?>">
                                <?php echo strtoupper($admin['role']); ?>
                            </span>
                        </option>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <option value="" disabled>Tidak ada admin lain</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">PASSWORD BARU</label>
                    <input type="password" name="new_password_other" class="pixel-input" required>
                    <p class="password-requirements">Minimal 6 karakter</p>
                </div>
                
                <button type="submit" class="pixel-btn" style="width: 100%; background: var(--neon-red);">
                    ⚡ RESET PASSWORD
                </button>
            </form>
        </div>
        
        <!-- SECTION 3: Superadmin Only - Tambah Admin Baru -->
        <div class="pixel-panel">
            <h2 class="section-title">➕ TAMBAH ADMIN BARU</h2>
            
            <form method="POST" action="">
                <input type="hidden" name="add_admin" value="1">
                
                <div class="form-group">
                    <label class="form-label">USERNAME BARU</label>
                    <input type="text" name="new_username" class="pixel-input" required autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label class="form-label">PASSWORD</label>
                    <input type="password" name="new_admin_password" class="pixel-input" required>
                    <p class="password-requirements">Minimal 6 karakter</p>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ROLE</label>
                    <select name="new_role" class="admin-select" required>
                        <option value="admin">ADMIN (Biasa)</option>
                        <option value="superadmin">SUPERADMIN (Full Akses)</option>
                    </select>
                </div>
                
                <button type="submit" class="pixel-btn green" style="width: 100%;">
                    ➕ TAMBAH ADMIN
                </button>
            </form>
        </div>
        <?php endif; ?>
        
    </div>
</body>
</html>