<?php
require_once 'config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin'] = true;
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = 'INVALID CREDENTIALS';
    }
    $stmt->close();
    $db->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADMIN - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
            <div class="score-display">SCORE: 0000</div>
        </div>

        <div class="panel" data-title="ADMIN ACCESS" style="margin-top: 40px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <div style="font-family: 'Press Start 2P', cursive; font-size: 20px; color: var(--neon-pink); text-shadow: var(--shadow-pink); margin-bottom: 10px;">
                    ADMIN ACCESS
                </div>
                <div style="color: #888; font-size: 14px;">RESTRICTED_SYSTEM_v4.0</div>
            </div>

            <?php if ($error): ?>
            <div style="background: #4a0000; border: 2px solid #ff0000; color: #ff6666; padding: 10px; text-align: center; margin-bottom: 20px; font-family: 'Press Start 2P', cursive; font-size: 10px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">USERNAME</label>
                    <div style="position: relative;">
                        <input type="text" name="username" class="form-input" placeholder="INSERT_USER" required style="padding-right: 40px;">
                        <i class="fas fa-user" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--neon-cyan);"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">PASSWORD</label>
                    <div style="position: relative;">
                        <input type="password" name="password" class="form-input" placeholder="********" required style="padding-right: 40px;">
                        <i class="fas fa-lock" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--neon-cyan);"></i>
                    </div>
                </div>

                <button type="submit" class="btn" style="margin-top: 30px;">LOGIN</button>
            </form>
        </div>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-gamepad"></i> QUEST
        </a>
        <a href="levels.php" class="nav-item">
            <i class="fas fa-layer-group"></i> LEVELS
        </a>
        <a href="ranks.php" class="nav-item">
            <i class="fas fa-chart-bar"></i> RANKS
        </a>
        <a href="admin.php" class="nav-item active">
            <i class="fas fa-cog"></i> SETUP
        </a>
    </nav>
</body>
</html>