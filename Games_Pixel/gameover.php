<?php
require_once 'config.php';

$score = isset($_GET['score']) ? intval($_GET['score']) : 0;
$accuracy = isset($_GET['accuracy']) ? intval($_GET['accuracy']) : 0;
$grade = isset($_GET['grade']) ? $_GET['grade'] : 'C';
$time = isset($_GET['time']) ? $_GET['time'] : '00:00';
$level_id = isset($_GET['level']) ? intval($_GET['level']) : 1;

// Save to session for levels page
$_SESSION['last_level'] = $level_id;
$_SESSION['last_score'] = $score;

// Calculate stars
$stars = $score >= 1000 ? 3 : ($score >= 600 ? 2 : ($score > 0 ? 1 : 0));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAME OVER - Level <?php echo $level_id; ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .star-display {
            font-size: 40px;
            color: #333;
            margin: 15px 0;
        }
        .star-display .fas {
            color: #ffd700;
            text-shadow: 0 0 20px #ffd700;
            animation: star-pop 0.5s ease-out;
        }
        @keyframes star-pop {
            0% { transform: scale(0) rotate(-180deg); }
            100% { transform: scale(1) rotate(0); }
        }
        .level-complete {
            background: linear-gradient(45deg, var(--neon-cyan), var(--neon-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-family: 'Press Start 2P', cursive;
            font-size: 16px;
            margin: 10px 0;
        }
        .achievement-popup {
            position: fixed;
            top: 20px;
            right: -300px;
            background: #16213e;
            border: 2px solid var(--neon-cyan);
            padding: 15px;
            width: 250px;
            transition: right 0.5s;
            z-index: 1000;
        }
        .achievement-popup.show {
            right: 20px;
        }
    </style>
</head>
<body>
    <!-- Achievement Popup -->
    <div class="achievement-popup" id="achievementPopup">
        <div style="color: var(--neon-cyan); font-family: 'Press Start 2P', cursive; font-size: 10px;">
            <i class="fas fa-trophy"></i> ACHIEVEMENT UNLOCKED!
        </div>
        <div style="color: var(--text-white); margin-top: 5px;" id="achievementText"></div>
    </div>

    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
            <div class="score-display">LEVEL <?php echo $level_id; ?> COMPLETE</div>
        </div>

        <div class="game-over-title">GAME<br>OVER</div>

        <div class="level-complete">LEVEL <?php echo $level_id; ?> CLEARED!</div>

        <div style="text-align: center; margin: 20px 0;">
            <div style="display: inline-block; position: relative;">
                <div style="width: 150px; height: 150px; background: #16213e; border: 3px solid var(--neon-cyan); display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                    <i class="fas fa-robot" style="font-size: 80px; color: var(--neon-cyan);"></i>
                </div>
                <div class="rank-badge">RANK <?php echo $grade; ?></div>
            </div>
        </div>

        <!-- Stars -->
        <div class="star-display" id="starDisplay">
            <?php for ($i = 0; $i < 3; $i++): ?>
                <i class="<?php echo $i < $stars ? 'fas' : 'far'; ?> fa-star"></i>
            <?php endfor; ?>
        </div>

        <div class="panel" data-title="FINAL STATS">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="font-family: 'Press Start 2P', cursive; font-size: 14px; color: var(--text-white);">YOUR SCORE:</div>
                <div style="font-family: 'Press Start 2P', cursive; font-size: 48px; color: var(--neon-cyan); text-shadow: var(--shadow-cyan); margin: 15px 0;">
                    <?php echo $score; ?>
                </div>
            </div>

            <div class="stats-box">
                <div class="stat-item">
                    <div class="stat-label">ACCURACY</div>
                    <div class="stat-value" style="color: var(--neon-pink);"><?php echo $accuracy; ?>%</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">TIME</div>
                    <div class="stat-value" style="color: var(--neon-purple);"><?php echo $time; ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">STARS</div>
                    <div class="stat-value" style="color: #ffd700;"><?php echo $stars; ?>/3</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">LEVEL</div>
                    <div class="stat-value" style="color: var(--neon-cyan);"><?php echo $level_id; ?></div>
                </div>
            </div>
        </div>

        <form action="save_score.php" method="POST" style="margin-top: 20px;">
            <input type="hidden" name="score" value="<?php echo $score; ?>">
            <input type="hidden" name="accuracy" value="<?php echo $accuracy; ?>">
            <input type="hidden" name="grade" value="<?php echo $grade; ?>">
            <input type="hidden" name="time" value="<?php echo $time; ?>">
            <input type="hidden" name="level_id" value="<?php echo $level_id; ?>">
            <input type="hidden" name="stars" value="<?php echo $stars; ?>">
            
            <div class="form-group">
                <label class="form-label">PLAYER NAME</label>
                <input type="text" name="player_name" class="form-input" placeholder="INSERT_NAME" required maxlength="20" style="text-transform: uppercase;" 
                       value="<?php echo isset($_SESSION['player_name']) ? htmlspecialchars($_SESSION['player_name']) : ''; ?>">
            </div>

            <button type="submit" class="btn">SAVE SCORE</button>
        </form>

        <a href="game.php?level=<?php echo $level_id; ?>" class="btn btn-secondary" style="margin-top: 10px;">
            <i class="fas fa-redo"></i> REPLAY LEVEL
        </a>
        
        <?php if ($stars >= 2): ?>
        <a href="game.php?level=<?php echo $level_id + 1; ?>" class="btn" style="margin-top: 10px; background: var(--neon-cyan); border-color: var(--neon-cyan);">
            <i class="fas fa-arrow-right"></i> NEXT LEVEL
        </a>
        <?php endif; ?>
        
        <a href="levels.php" class="btn btn-secondary" style="margin-top: 10px;">
            <i class="fas fa-layer-group"></i> LEVEL SELECT
        </a>
        <a href="index.php" class="btn btn-secondary" style="margin-top: 10px;">MENU UTAMA</a>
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

    <script>
        // Animate stars
        setTimeout(() => {
            document.querySelectorAll('.star-display .fas').forEach((star, i) => {
                star.style.animationDelay = (i * 0.3) + 's';
            });
        }, 500);

        // Show achievement if perfect score
        <?php if ($score >= 1000): ?>
        setTimeout(() => {
            document.getElementById('achievementText').textContent = 'Perfect Score! Rank S!';
            document.getElementById('achievementPopup').classList.add('show');
            setTimeout(() => {
                document.getElementById('achievementPopup').classList.remove('show');
            }, 3000);
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>