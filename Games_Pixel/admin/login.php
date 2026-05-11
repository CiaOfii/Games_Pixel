<?php
// admin/login.php
// UPDATE bagian ini setelah password_verify:

if (password_verify($password, $admin['password'])) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $admin['id_admin'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_role'] = $admin['role'] ?? 'admin'; // <-- TAMBAH INI
    header("Location: dashboard.php");
    exit();
}