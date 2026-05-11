<?php
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: admin.php");
    exit;
}

$db = getDB();

$songs_count     = $db->query("SELECT COUNT(*) as c FROM songs")->fetch_assoc()['c']     ?? 0;
$questions_count = $db->query("SELECT COUNT(*) as c FROM questions")->fetch_assoc()['c'] ?? 0;
$scores_count    = $db->query("SELECT COUNT(*) as c FROM scores")->fetch_assoc()['c']    ?? 0;

// Search & filter
$search   = trim($_GET['search'] ?? '');
$filter_l = intval($_GET['level'] ?? 0);
$page     = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset   = ($page - 1) * $per_page;

$where_parts = [];
$params      = [];
$types       = '';
if ($search !== '') {
    $where_parts[] = "(s.title LIKE ? OR s.artist LIKE ? OR q.lyric_fragment LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
if ($filter_l > 0) {
    $where_parts[] = "q.level_id = ?";
    $params[]       = $filter_l;
    $types          .= 'i';
}
$where_sql = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// Total count
$cnt_sql  = "SELECT COUNT(*) as c FROM questions q LEFT JOIN songs s ON q.song_id=s.id $where_sql";
$cnt_stmt = $db->prepare($cnt_sql);
if ($params) $cnt_stmt->bind_param($types, ...$params);
$cnt_stmt->execute();
$total_q  = $cnt_stmt->get_result()->fetch_assoc()['c'];
$cnt_stmt->close();
$total_pages = max(1, ceil($total_q / $per_page));

// Questions list
$q_sql   = "SELECT q.*, s.title as song_title, s.artist as song_artist,
             l.name as level_name
             FROM questions q
             LEFT JOIN songs s ON q.song_id=s.id
             LEFT JOIN levels l ON q.level_id=l.id
             $where_sql
             ORDER BY q.id DESC LIMIT ? OFFSET ?";
$q_params = array_merge($params, [$per_page, $offset]);
$q_types  = $types . 'ii';
$q_stmt   = $db->prepare($q_sql);
$q_stmt->bind_param($q_types, ...$q_params);
$q_stmt->execute();
$questions_res = $q_stmt->get_result();
$questions_arr = [];
while ($r = $questions_res->fetch_assoc()) $questions_arr[] = $r;
$q_stmt->close();

// Levels for filter
$levels_arr = [];
$lr = $db->query("SELECT * FROM levels ORDER BY id ASC");
if ($lr) while ($r = $lr->fetch_assoc()) $levels_arr[] = $r;

// Flash messages
$deleted_id = intval($_GET['deleted'] ?? 0);

$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADMIN CONSOLE - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stat-card { text-align:center; padding:15px; }
        .stat-num { font-family:'Press Start 2P',cursive; font-size:22px; margin-bottom:4px; }
        .stat-label { font-size:13px; color:#888; }
        .admin-action-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin:20px 0; }
        .admin-card { background:#16213e; border:2px solid var(--text-green); padding:20px; text-align:center; cursor:pointer; text-decoration:none; color:inherit; display:block; transition:all 0.2s; }
        .admin-card:hover { background:#1a3a1a; box-shadow:0 0 15px var(--text-green); }
        .admin-card i { font-size:28px; color:var(--text-green); display:block; margin-bottom:8px; }
        .admin-card-label { font-family:'Press Start 2P',cursive; font-size:10px; }
        .admin-card-danger { border-color:#ff0000; }
        .admin-card-danger:hover { background:#2a0000; box-shadow:0 0 15px #ff0000; }
        .admin-card-danger i { color:#ff0000; }
        .admin-card-danger .admin-card-label { color:#ff0000; }
        .search-bar { display:flex; gap:10px; margin-bottom:15px; flex-wrap:wrap; }
        .search-input { flex:1; min-width:150px; padding:10px 14px; background:#000; border:2px solid var(--neon-cyan); color:var(--text-white); font-family:'VT323',monospace; font-size:18px; outline:none; }
        .search-input:focus { box-shadow:0 0 8px var(--neon-cyan); }
        .filter-select { padding:10px 12px; background:#000; border:2px solid #444; color:var(--text-white); font-family:'VT323',monospace; font-size:16px; cursor:pointer; }
        .search-btn { padding:10px 18px; background:var(--neon-cyan); border:none; color:var(--dark-bg); font-family:'Press Start 2P',cursive; font-size:9px; cursor:pointer; }
        .q-table { width:100%; border-collapse:collapse; font-size:16px; }
        .q-table th { background:var(--neon-cyan); color:var(--dark-bg); padding:10px 8px; text-align:left; font-family:'Press Start 2P',cursive; font-size:8px; white-space:nowrap; }
        .q-table td { padding:10px 8px; border-bottom:1px solid #222; vertical-align:top; }
        .q-table tr:hover td { background:rgba(5,217,232,0.04); }
        .q-id { font-family:'Press Start 2P',cursive; font-size:9px; color:#666; }
        .q-song { font-size:17px; color:var(--text-white); line-height:1.3; }
        .q-artist { font-size:13px; color:#888; }
        .q-lyric { font-size:14px; color:#aaa; font-style:italic; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .audio-dot { display:inline-flex; align-items:center; gap:4px; font-size:12px; }
        .dot-yes { color:#00ff41; }
        .dot-no  { color:#ff0000; }
        .lvl-pill { display:inline-block; background:var(--neon-purple); color:#fff; font-family:'Press Start 2P',cursive; font-size:7px; padding:3px 7px; }
        .action-btns { display:flex; gap:6px; flex-wrap:wrap; }
        .btn-edit { background:rgba(5,217,232,0.15); border:1px solid var(--neon-cyan); color:var(--neon-cyan); padding:5px 10px; font-size:13px; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s; }
        .btn-edit:hover { background:var(--neon-cyan); color:var(--dark-bg); }
        .btn-del { background:rgba(255,0,0,0.12); border:1px solid #ff0000; color:#ff6666; padding:5px 10px; font-size:13px; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s; }
        .btn-del:hover { background:#ff0000; color:#fff; }
        .pagination { display:flex; justify-content:center; gap:8px; margin-top:15px; flex-wrap:wrap; }
        .page-btn { background:#1a1a2e; border:2px solid #333; color:#888; padding:7px 13px; font-family:'Press Start 2P',cursive; font-size:8px; cursor:pointer; text-decoration:none; transition:all 0.2s; }
        .page-btn:hover { border-color:var(--neon-cyan); color:var(--neon-cyan); }
        .page-btn.active { background:var(--neon-cyan); border-color:var(--neon-cyan); color:var(--dark-bg); }
        .page-btn.disabled { opacity:0.3; pointer-events:none; }
        .flash-deleted { background:#4a0000; border:2px solid #ff0000; color:#ff6666; padding:12px; text-align:center; font-family:'Press Start 2P',cursive; font-size:9px; margin-bottom:15px; }
        .q-count-info { font-size:14px; color:#666; margin-bottom:10px; }
        .empty-state { text-align:center; padding:40px 20px; color:#555; }
        .empty-state i { font-size:40px; display:block; margin-bottom:15px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="logo"><i class="fas fa-bars"></i> ADMIN_CONSOLE</div>
        <div class="score-display" style="color:var(--neon-cyan);">ADMIN_MODE</div>
    </div>

    <!-- STATS -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:20px;">
        <div class="panel" style="margin:0;padding:15px;" data-title="SONGS">
            <div class="stat-card">
                <div class="stat-num" style="color:var(--neon-pink);"><?php echo $songs_count; ?></div>
                <div class="stat-label">SONGS</div>
            </div>
        </div>
        <div class="panel" style="margin:0;padding:15px;" data-title="QUESTIONS">
            <div class="stat-card">
                <div class="stat-num" style="color:var(--neon-cyan);"><?php echo $questions_count; ?></div>
                <div class="stat-label">QUESTIONS</div>
            </div>
        </div>
        <div class="panel" style="margin:0;padding:15px;" data-title="SCORES">
            <div class="stat-card">
                <div class="stat-num" style="color:var(--neon-purple);"><?php echo $scores_count; ?></div>
                <div class="stat-label">SCORES</div>
            </div>
        </div>
    </div>

    <!-- ACTION CARDS -->
    <div class="admin-action-grid">
        <a href="add_question.php" class="admin-card">
            <i class="fas fa-plus-circle"></i>
            <div class="admin-card-label">ADD<br>QUESTION</div>
        </a>
        <a href="logout.php" class="admin-card admin-card-danger" onclick="return confirm('Logout dari admin?')">
            <i class="fas fa-sign-out-alt"></i>
            <div class="admin-card-label">LOGOUT</div>
        </a>
    </div>

    <!-- FLASH MSG -->
    <?php if ($deleted_id): ?>
    <div class="flash-deleted">
        <i class="fas fa-trash"></i> QUESTION #<?php echo str_pad($deleted_id,3,'0',STR_PAD_LEFT); ?> DELETED
    </div>
    <?php endif; ?>

    <!-- QUESTIONS TABLE -->
    <div class="panel" data-title="MANAGE QUESTIONS" style="margin-top:20px;">

        <!-- Search & Filter -->
        <form method="GET" class="search-bar">
            <input type="text" name="search" class="search-input" placeholder="Cari lagu / artis / lirik..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <select name="level" class="filter-select">
                <option value="0">Semua Level</option>
                <?php foreach ($levels_arr as $lv): ?>
                <option value="<?php echo $lv['id']; ?>" <?php echo ($filter_l==$lv['id'])? 'selected':''; ?>>
                    LVL <?php echo $lv['id']; ?> - <?php echo htmlspecialchars($lv['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="search-btn"><i class="fas fa-search"></i> CARI</button>
            <?php if ($search || $filter_l): ?>
            <a href="admin_dashboard.php" style="padding:10px 14px;background:#333;border:1px solid #555;color:#888;font-size:13px;text-decoration:none;display:flex;align-items:center;gap:4px;">
                <i class="fas fa-times"></i> Reset
            </a>
            <?php endif; ?>
        </form>

        <div class="q-count-info">
            Menampilkan <?php echo count($questions_arr); ?> dari <?php echo $total_q; ?> soal
            <?php if ($search): ?> untuk "<strong style="color:var(--neon-cyan);"><?php echo htmlspecialchars($search); ?></strong>"<?php endif; ?>
        </div>

        <?php if (!empty($questions_arr)): ?>
        <div style="overflow-x:auto;">
            <table class="q-table">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>SONG / ARTIST</th>
                        <th>LYRIC</th>
                        <th>AUDIO</th>
                        <th>LVL</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questions_arr as $q): ?>
                    <tr>
                        <td><span class="q-id"><?php echo str_pad($q['id'],3,'0',STR_PAD_LEFT); ?></span></td>
                        <td>
                            <div class="q-song"><?php echo htmlspecialchars($q['song_title'] ?? 'Unknown'); ?></div>
                            <div class="q-artist"><?php echo htmlspecialchars($q['song_artist'] ?? ''); ?></div>
                        </td>
                        <td>
                            <div class="q-lyric" title="<?php echo htmlspecialchars($q['lyric_fragment'] ?? ''); ?>">
                                "<?php echo htmlspecialchars(substr($q['lyric_fragment'] ?? '', 0, 40)); ?><?php echo strlen($q['lyric_fragment']??'')>40?'...':'' ?>"
                            </div>
                            <div style="font-size:11px;margin-top:3px;">
                                <span style="color:<?php echo $q['correct_key']==='A'?'#00ff41':'#555'; ?>">A</span>
                                <span style="color:<?php echo $q['correct_key']==='B'?'#00ff41':'#555'; ?>">B</span>
                                <span style="color:<?php echo $q['correct_key']==='C'?'#00ff41':'#555'; ?>">C</span>
                                <span style="color:<?php echo $q['correct_key']==='D'?'#00ff41':'#555'; ?>">D</span>
                                <span style="color:#888;margin-left:4px;">✓<?php echo $q['correct_key']; ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="audio-dot <?php echo $q['audio_path'] ? 'dot-yes' : 'dot-no'; ?>">
                                <i class="fas <?php echo $q['audio_path'] ? 'fa-music' : 'fa-times'; ?>"></i>
                                <span style="font-size:11px;"><?php echo $q['audio_path'] ? 'SOAL' : 'N/A'; ?></span>
                            </div>
                            <div class="audio-dot <?php echo $q['full_audio_path'] ? 'dot-yes' : 'dot-no'; ?>" style="margin-top:4px;">
                                <i class="fas <?php echo $q['full_audio_path'] ? 'fa-headphones' : 'fa-times'; ?>"></i>
                                <span style="font-size:11px;"><?php echo $q['full_audio_path'] ? 'FULL' : 'N/A'; ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="lvl-pill"><?php echo $q['level_name'] ?? 'LVL'.$q['level_id']; ?></span>
                            <div style="font-size:11px;color:#555;margin-top:3px;"><?php echo str_repeat('★',$q['difficulty'])??''; ?></div>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="edit.php?id=<?php echo $q['id']; ?>" class="btn-edit">
                                    <i class="fas fa-pen"></i> EDIT
                                </a>
                                <a href="hapus.php?id=<?php echo $q['id']; ?>" class="btn-del"
                                   onclick="return confirm('Hapus Q#<?php echo $q['id']; ?>? File audio akan ikut terhapus.')">
                                    <i class="fas fa-trash"></i> DEL
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php
            $base_qstr = http_build_query(array_filter(['search'=>$search,'level'=>$filter_l?:null]));
            $qs = $base_qstr ? '&'.$base_qstr : '';
            ?>
            <a href="?page=<?php echo max(1,$page-1); ?><?php echo $qs; ?>"
               class="page-btn <?php echo $page<=1?'disabled':''; ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
            <?php for($p=1;$p<=$total_pages;$p++): ?>
            <a href="?page=<?php echo $p; ?><?php echo $qs; ?>"
               class="page-btn <?php echo $p==$page?'active':''; ?>"><?php echo $p; ?></a>
            <?php endfor; ?>
            <a href="?page=<?php echo min($total_pages,$page+1); ?><?php echo $qs; ?>"
               class="page-btn <?php echo $page>=$total_pages?'disabled':''; ?>">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-music"></i>
            <div style="font-family:'Press Start 2P',cursive;font-size:10px;margin-bottom:8px;">NO QUESTIONS FOUND</div>
            <div style="font-size:14px;">
                <?php if ($search || $filter_l): ?>
                Tidak ada soal yang cocok. <a href="admin_dashboard.php" style="color:var(--neon-cyan);">Reset filter</a>
                <?php else: ?>
                Belum ada soal. <a href="add_question.php" style="color:var(--neon-cyan);">Tambah soal pertama</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<nav class="bottom-nav">
    <a href="index.php"           class="nav-item"><i class="fas fa-gamepad"></i> QUEST</a>
    <a href="levels.php"          class="nav-item"><i class="fas fa-layer-group"></i> LEVELS</a>
    <a href="ranks.php"           class="nav-item"><i class="fas fa-chart-bar"></i> RANKS</a>
    <a href="admin_dashboard.php" class="nav-item active"><i class="fas fa-cog"></i> SETUP</a>
</nav>
</body>
</html>
