<?php
require_once 'config.php';

$db = getDB();

// Get all levels
$levels = $db->query("SELECT * FROM levels ORDER BY difficulty ASC");

// Get player best scores per level
$player_scores = [];
if (isset($_SESSION['player_name'])) {
    $stmt = $db->prepare("SELECT level_id, MAX(score) as best_score FROM scores WHERE player_name = ? GROUP BY level_id");
    $stmt->bind_param("s", $_SESSION['player_name']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $player_scores[$row['level_id']] = $row['best_score'];
    }
    $stmt->close();
}

// Get total questions per level
$question_counts = [];
$counts = $db->query("SELECT level_id, COUNT(*) as total FROM questions GROUP BY level_id");
while ($c = $counts->fetch_assoc()) {
    $question_counts[$c['level_id']] = $c['total'];
}

$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEVELS - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .level-grid {
            display: grid;
            gap: 20px;
            margin: 20px 0;
        }
        .level-card {
            background: #16213e;
            border: 3px solid #333;
            padding: 25px;
            position: relative;
            transition: all 0.3s;
            cursor: pointer;
        }
        .level-card:hover {
            border-color: var(--neon-cyan);
            box-shadow: var(--shadow-cyan);
            transform: translateY(-3px);
        }
        .level-card.locked {
            opacity: 0.5;
            cursor: not-allowed;
            filter: grayscale(1);
        }
        .level-card.locked:hover {
            border-color: #333;
            box-shadow: none;
            transform: none;
        }
        .level-number {
            font-family: 'Press Start 2P', cursive;
            font-size: 36px;
            color: var(--neon-pink);
            text-shadow: var(--shadow-pink);
        }
        .level-name {
            font-family: 'Press Start 2P', cursive;
            font-size: 14px;
            color: var(--neon-cyan);
            margin: 10px 0;
        }
        .level-stats {
            display: flex;
            gap: 20px;
            margin-top: 15px;
            font-size: 14px;
            color: #888;
        }
        .level-stars {
            color: #ffd700;
            font-size: 20px;
            margin-top: 10px;
        }
        .difficulty-bar {
            display: flex;
            gap: 5px;
            margin-top: 10px;
        }
        .diff-dot {
            width: 15px;
            height: 15px;
            background: #333;
            border-radius: 50%;
        }
        .diff-dot.active {
            background: var(--neon-pink);
            box-shadow: 0 0 10px var(--neon-pink);
        }
        .lock-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 30px;
            color: #ff0000;
        }
        .play-btn {
            margin-top: 15px;
            padding: 12px;
            font-size: 12px;
        }
        .best-score {
            color: var(--neon-pink);
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
            <div class="score-display">LEVELS</div>
        </div>

        <h1 style="text-align: center; font-family: 'Press Start 2P', cursive; font-size: 20px; color: var(--neon-cyan); margin: 20px 0;">
            <i class="fas fa-layer-group"></i> SELECT LEVEL
        </h1>

        <div class="level-grid">
            <?php 
            $prev_unlocked = true;
            while ($level = $levels->fetch_assoc()): 
                $level_id = $level['id'];
                $is_unlocked = $prev_unlocked;
                $best_score = $player_scores[$level_id] ?? 0;
                $total_q = $question_counts[$level_id] ?? 0;
                $stars = $best_score >= 800 ? 3 : ($best_score >= 500 ? 2 : ($best_score > 0 ? 1 : 0));
            ?>
            <div class="level-card <?php echo $is_unlocked ? '' : 'locked'; ?>" 
                 <?php if ($is_unlocked): ?>onclick="window.location.href='game.php?level=<?php echo $level_id; ?>'"<?php endif; ?>>
                
                <?php if (!$is_unlocked): ?>
                    <i class="fas fa-lock lock-icon"></i>
                <?php endif; ?>

                <div class="level-number"><?php echo str_pad($level_id, 2, '0', STR_PAD_LEFT); ?></div>
                <div class="level-name"><?php echo htmlspecialchars($level['name']); ?></div>
                
                <div class="difficulty-bar">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="diff-dot <?php echo $i <= $level['difficulty'] ? 'active' : ''; ?>"></div>
                    <?php endfor; ?>
                </div>

                <div class="level-stats">
                    <span><i class="fas fa-music"></i> <?php echo $total_q; ?> Songs</span>
                    <span><i class="fas fa-clock"></i> <?php echo 25 - ($level['difficulty'] * 5); ?>s</span>
                </div>

                <?php if ($best_score > 0): ?>
                    <div class="best-score">BEST: <?php echo $best_score; ?></div>
                    <div class="level-stars">
                        <?php for ($i = 0; $i < 3; $i++): ?>
                            <i class="fas fa-star <?php echo $i < $stars ? '' : 'far'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>

                <?php if ($is_unlocked): ?>
                    <button class="btn btn-cyan play-btn">
                        <i class="fas fa-play"></i> PLAY
                    </button>
                <?php else: ?>
                    <div style="color: #ff0000; font-size: 12px; margin-top: 15px;">
                        Need <?php echo $level['unlock_requirement']; ?> stars to unlock
                    </div>
                <?php endif; ?>
            </div>
            <?php 
                $prev_unlocked = $is_unlocked && $best_score >= ($level['min_score'] ?? 0);
            endwhile; 
            ?>
        </div>

        <a href="index.php" class="btn btn-secondary" style="margin-top: 20px;">
            <i class="fas fa-arrow-left"></i> BACK TO MENU
        </a>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-gamepad"></i> QUEST
        </a>
        <a href="levels.php" class="nav-item active">
            <i class="fas fa-layer-group"></i> LEVELS
        </a>
        <a href="ranks.php" class="nav-item">
            <i class="fas fa-chart-bar"></i> RANKS
        </a>
        <a href="admin.php" class="nav-item">
            <i class="fas fa-cog"></i> SETUP
        </a>
    </nav>
</body>
</html>