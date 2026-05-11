<?php
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: admin.php");
    exit;
}

$db = getDB();
$id = intval($_GET['id'] ?? 0);

if (!$id) {
    header("Location: admin_dashboard.php");
    exit;
}

// Ambil path audio dulu sebelum hapus
$stmt = $db->prepare("SELECT audio_path, full_audio_path FROM questions WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$q = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($q) {
    // Hapus file audio dari server
    foreach (['audio_path', 'full_audio_path'] as $col) {
        if (!empty($q[$col]) && file_exists(__DIR__ . '/' . $q[$col])) {
            unlink(__DIR__ . '/' . $q[$col]);
        }
    }
    // Hapus dari database
    $del = $db->prepare("DELETE FROM questions WHERE id=?");
    $del->bind_param("i", $id);
    $del->execute();
    $del->close();
}

$db->close();
header("Location: admin_dashboard.php?deleted=" . $id);
exit;
