<?php
require_once 'config.php';

// Cek koneksi database
$db = getDB();

$result = $db->query("SELECT COUNT(*) as total_songs FROM songs");
$songs = $result ? $result->fetch_assoc()['total_songs'] : 0;

$result = $db->query("SELECT COUNT(*) as total_users FROM scores");
$users = $result ? $result->fetch_assoc()['total_users'] : 0;

$result = $db->query("SELECT player_name, score FROM scores ORDER BY score DESC LIMIT 1");
$top = $result ? $result->fetch_assoc() : null;

$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ARCADE QUIZ - Pixel Music Challenge</title>
    <!-- GUNAKAN PATH RELATIF, BUKAN BASE_URL -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
            <div class="score-display">SCORE: 0000</div>
        </div>

        <div style="text-align: center; margin: 30px 0;">
            <div style="width: 200px; height: 200px; margin: 0 auto; background: linear-gradient(45deg, #1a1a2e, #16213e); border: 3px solid var(--neon-pink); display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-pink);">
                <i class="fas fa-music" style="font-size: 80px; color: var(--neon-cyan); text-shadow: var(--shadow-cyan);"></i>
            </div>
        </div>

        <h1 style="text-align: center; font-family: 'Press Start 2P', cursive; font-size: 24px; color: var(--neon-cyan); text-shadow: var(--shadow-cyan); line-height: 1.5; margin: 20px 0;">
            PIXEL MUSIC<br>CHALLENGE
        </h1>

        <p style="text-align: center; color: var(--neon-pink); font-size: 24px; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 3px;">
            Sambung Lirik
        </p>

        <p style="text-align: center; color: #888; font-size: 18px; margin-bottom: 30px; padding: 0 20px;">
            Test your music knowledge in 8-bit style! Finish the lyrics to claim your high score.
        </p>

        <a href="game.php" class="btn">MULAI BERMAIN</a>
        
        <p style="text-align: center; color: #555; font-size: 14px; margin: 10px 0; letter-spacing: 5px;">
            INSERT COIN
        </p>

        <div class="panel" data-title="STATS" style="margin-top: 30px;">
            <div style="display: flex; justify-content: space-around; text-align: center;">
                <div>
                    <i class="fas fa-trophy" style="font-size: 30px; color: var(--neon-pink);"></i>
                    <div style="font-size: 14px; color: #888; margin-top: 5px;">TOP RANK</div>
                    <div style="font-family: 'Press Start 2P', cursive; font-size: 12px; color: var(--text-white); margin-top: 5px;">
                        <?php echo $top ? htmlspecialchars($top['player_name']) : 'PLAYER_ONE'; ?>
                    </div>
                </div>
                <div>
                    <i class="fas fa-music" style="font-size: 30px; color: var(--neon-cyan);"></i>
                    <div style="font-size: 14px; color: #888; margin-top: 5px;">SONGS</div>
                    <div style="font-family: 'Press Start 2P', cursive; font-size: 12px; color: var(--text-white); margin-top: 5px;">
                        <?php echo $songs; ?> TRACKS
                    </div>
                </div>
                <div>
                    <i class="fas fa-users" style="font-size: 30px; color: var(--neon-purple);"></i>
                    <div style="font-size: 14px; color: #888; margin-top: 5px;">ONLINE</div>
                    <div style="font-family: 'Press Start 2P', cursive; font-size: 12px; color: var(--text-white); margin-top: 5px;">
                        <?php echo $users + 1024; ?> USERS
                    </div>
                </div>
            </div>
        </div>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item active">
            <i class="fas fa-gamepad"></i>
            QUEST
        </a>
        <a href="levels.php" class="nav-item">
            <i class="fas fa-layer-group"></i>
            LEVELS
        </a>
        <a href="ranks.php" class="nav-item">
            <i class="fas fa-chart-bar"></i>
            RANKS
        </a>
        <a href="admin.php" class="nav-item">
            <i class="fas fa-cog"></i>
            SETUP
        </a>
    </nav>
</body>
</html>