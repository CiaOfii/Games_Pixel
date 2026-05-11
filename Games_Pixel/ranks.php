<?php
require_once 'config.php';

$db = getDB();

// Filter parameters
$filter_level = isset($_GET['level']) ? intval($_GET['level']) : 0;
$filter_period = $_GET['period'] ?? 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where = [];
$params = [];
$types = '';

if ($filter_level > 0) {
    $where[] = "level_reached = ?";
    $params[] = $filter_level;
    $types .= 'i';
}

if ($filter_period === 'week') {
    $where[] = "played_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter_period === 'month') {
    $where[] = "played_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total
$count_sql = "SELECT COUNT(*) as c FROM scores $where_sql";
$stmt = $db->prepare($count_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_rows = $stmt->get_result()->fetch_assoc()['c'];
$total_pages = ceil($total_rows / $per_page);
$stmt->close();

// Get scores
$sql = "SELECT * FROM scores $where_sql ORDER BY score DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
if (!empty($params)) {
    $types .= 'ii';
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$scores = $stmt->get_result();
$stmt->close();

// Get levels for filter
$levels = $db->query("SELECT * FROM levels ORDER BY id ASC");
$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RANKS - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .filter-bar {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 15px;
            background: #16213e;
            border: 2px solid #333;
            color: #888;
            font-family: 'VT323', monospace;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-btn:hover, .filter-btn.active {
            border-color: var(--neon-cyan);
            color: var(--neon-cyan);
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px 0;
        }
        .page-btn {
            padding: 8px 15px;
            background: #16213e;
            border: 2px solid var(--neon-cyan);
            color: var(--neon-cyan);
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            cursor: pointer;
            text-decoration: none;
        }
        .page-btn.disabled {
            opacity: 0.3;
            pointer-events: none;
        }
        .export-btn {
            background: var(--neon-pink);
            border-color: var(--neon-pink);
            color: var(--dark-bg);
        }
        .rank-1 { color: #ffd700 !important; text-shadow: 0 0 10px #ffd700; }
        .rank-2 { color: #c0c0c0 !important; text-shadow: 0 0 10px #c0c0c0; }
        .rank-3 { color: #cd7f32 !important; text-shadow: 0 0 10px #cd7f32; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
            <div class="score-display">LEADERBOARD</div>
        </div>

        <h1 style="text-align: center; font-family: 'Press Start 2P', cursive; font-size: 20px; color: var(--neon-cyan); margin: 20px 0;">
            <i class="fas fa-trophy"></i> TOP PLAYERS
        </h1>

        <!-- Filters -->
        <div class="filter-bar">
            <a href="?period=all" class="filter-btn <?php echo $filter_period === 'all' ? 'active' : ''; ?>">ALL TIME</a>
            <a href="?period=week" class="filter-btn <?php echo $filter_period === 'week' ? 'active' : ''; ?>">THIS WEEK</a>
            <a href="?period=month" class="filter-btn <?php echo $filter_period === 'month' ? 'active' : ''; ?>">THIS MONTH</a>
            
            <select onchange="window.location.href='?level='+this.value" class="filter-btn" style="font-family: 'VT323', monospace;">
                <option value="0">ALL LEVELS</option>
                <?php while ($l = $levels->fetch_assoc()): ?>
                <option value="<?php echo $l['id']; ?>" <?php echo $filter_level == $l['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($l['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
            
            <a href="export.php?format=csv<?php echo $filter_level ? '&level='.$filter_level : ''; ?><?php echo $filter_period !== 'all' ? '&period='.$filter_period : ''; ?>" 
               class="filter-btn export-btn">
                <i class="fas fa-download"></i> EXPORT CSV
            </a>
        </div>

        <div class="panel" data-title="RANKINGS">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>RANK</th>
                        <th>PLAYER</th>
                        <th>SCORE</th>
                        <th>GRADE</th>
                        <th>LEVEL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = $offset + 1;
                    while ($s = $scores->fetch_assoc()): 
                        $rank_class = $rank <= 3 ? 'rank-' . $rank : '';
                    ?>
                    <tr>
                        <td class="<?php echo $rank_class; ?>" style="font-family: 'Press Start 2P', cursive; font-size: 12px;">
                            #<?php echo $rank; ?>
                        </td>
                        <td>
                            <div style="font-size: 18px;"><?php echo htmlspecialchars($s['player_name']); ?></div>
                            <div style="font-size: 12px; color: #666;"><?php echo date('Y-m-d', strtotime($s['played_at'])); ?></div>
                        </td>
                        <td style="color: var(--neon-cyan); font-family: 'Press Start 2P', cursive; font-size: 10px;">
                            <?php echo str_pad($s['score'], 4, '0', STR_PAD_LEFT); ?>
                        </td>
                        <td>
                            <span style="display: inline-block; padding: 5px 10px; background: var(--neon-cyan); color: var(--dark-bg); font-family: 'Press Start 2P', cursive; font-size: 10px;">
                                <?php echo $s['rank_grade']; ?>
                            </span>
                        </td>
                        <td><?php echo $s['level_reached']; ?></td>
                    </tr>
                    <?php $rank++; endwhile; ?>
                    <?php if ($scores->num_rows === 0): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #888;">NO DATA FOUND</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <a href="?page=<?php echo max(1, $page-1); ?><?php echo $filter_level ? '&level='.$filter_level : ''; ?>" 
               class="page-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <i class="fas fa-chevron-left"></i> PREV
            </a>
            <span style="color: var(--neon-cyan); font-family: 'Press Start 2P', cursive; font-size: 10px; padding: 8px;">
                PAGE <?php echo $page; ?> / <?php echo $total_pages; ?>
            </span>
            <a href="?page=<?php echo min($total_pages, $page+1); ?><?php echo $filter_level ? '&level='.$filter_level : ''; ?>" 
               class="page-btn <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                NEXT <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <a href="index.php" class="btn btn-secondary" style="margin-top: 20px;">BACK TO MENU</a>
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-gamepad"></i> QUEST
        </a>
        <a href="levels.php" class="nav-item">
            <i class="fas fa-layer-group"></i> LEVELS
        </a>
        <a href="ranks.php" class="nav-item active">
            <i class="fas fa-chart-bar"></i> RANKS
        </a>
        <a href="admin.php" class="nav-item">
            <i class="fas fa-cog"></i> SETUP
        </a>
    </nav>
</body>
</html>