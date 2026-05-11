<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $player = htmlspecialchars(trim($_POST['player_name']));
    $score = intval($_POST['score']);
    $accuracy = intval($_POST['accuracy']);
    $grade = $_POST['grade'];
    $time = $_POST['time'];
    $level_id = intval($_POST['level_id'] ?? 1);
    $stars = intval($_POST['stars'] ?? 0);

    // Save player name to session
    $_SESSION['player_name'] = $player;

    $db = getDB();
    
    // Insert score
    $stmt = $db->prepare("INSERT INTO scores (player_name, score, accuracy, time_taken, rank_grade, level_reached) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siissi", $player, $score, $accuracy, $time, $grade, $level_id);
    $stmt->execute();
    $stmt->close();

    // Check and award achievements
    checkAchievements($db, $player, $score, $level_id, $stars);
    
    $db->close();

    header("Location: ranks.php");
    exit;
}

function checkAchievements($db, $player, $score, $level_id, $stars) {
    // Get existing achievements
    $stmt = $db->prepare("SELECT achievement_id FROM player_achievements WHERE player_name = ?");
    $stmt->bind_param("s", $player);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $existing_ids = array_column($existing, 'achievement_id');
    $stmt->close();

    // Check each achievement
    $achievements = $db->query("SELECT * FROM achievements");
    while ($ach = $achievements->fetch_assoc()) {
        if (in_array($ach['id'], $existing_ids)) continue;
        
        $earned = false;
        switch ($ach['requirement_type']) {
            case 'games_played':
                $count = $db->query("SELECT COUNT(*) as c FROM scores WHERE player_name = '$player'")->fetch_assoc()['c'];
                $earned = $count >= $ach['requirement_value'];
                break;
            case 'level_complete':
                $earned = $level_id >= $ach['requirement_value'];
                break;
            case 'perfect_score':
                $earned = $score >= $ach['requirement_value'];
                break;
        }
        
        if ($earned) {
            $stmt = $db->prepare("INSERT INTO player_achievements (player_name, achievement_id) VALUES (?, ?)");
            $stmt->bind_param("si", $player, $ach['id']);
            $stmt->execute();
            $stmt->close();
        }
    }
}
?>