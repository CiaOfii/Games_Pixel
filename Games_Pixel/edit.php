<?php
require_once 'config.php';

if (!isset($_SESSION['admin'])) { header("Location: admin.php"); exit; }

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db      = getDB();
$success = '';
$error   = '';
$id      = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: admin_dashboard.php"); exit; }

$upload_dir = __DIR__ . '/uploads/audio/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

function uploadNew($file_key, $upload_dir, $max_mb = 10) {
    if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] === UPLOAD_ERR_NO_FILE)
        return ['path' => null, 'error' => ''];
    $f = $_FILES[$file_key];
    if ($f['error'] !== UPLOAD_ERR_OK) return ['path' => null, 'error' => 'ERROR CODE: ' . $f['error']];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $f['tmp_name']); finfo_close($finfo);
    $valid = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','application/octet-stream'];
    if (!in_array($mime,$valid) && !in_array($f['type'],$valid))
        return ['path' => null, 'error' => "TIPE TIDAK VALID ($mime)"];
    if ($f['size'] > $max_mb*1024*1024)
        return ['path' => null, 'error' => "FILE TERLALU BESAR! Max {$max_mb}MB."];
    $ext   = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext,['mp3','wav'])) $ext = 'mp3';
    $prefix = ($file_key === 'full_audio_file') ? 'full_' : 'track_';
    $fname  = $prefix . time() . '_' . rand(1000,9999) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $upload_dir . $fname))
        return ['path' => null, 'error' => 'GAGAL UPLOAD! Cek permission folder.'];
    return ['path' => 'uploads/audio/' . $fname, 'error' => ''];
}

/* ══ PROSES POST ══ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data lama
    $old = $db->prepare("SELECT audio_path, full_audio_path FROM questions WHERE id=?");
    $old->bind_param("i",$id); $old->execute();
    $q_old = $old->get_result()->fetch_assoc(); $old->close();
    $audio_path      = $q_old['audio_path']      ?? '';
    $full_audio_path = $q_old['full_audio_path'] ?? '';

    // Audio soal baru?
    $up1 = uploadNew('audio_file', $upload_dir, 10);
    if ($up1['error']) { $error = $up1['error']; }
    elseif ($up1['path'] !== null) {
        if ($audio_path && file_exists(__DIR__.'/'.$audio_path)) @unlink(__DIR__.'/'.$audio_path);
        $audio_path = $up1['path'];
    } elseif (($_POST['keep_audio'] ?? '1') === '0') {
        if ($audio_path && file_exists(__DIR__.'/'.$audio_path)) @unlink(__DIR__.'/'.$audio_path);
        $audio_path = '';
    }

    // Full audio baru?
    if (empty($error)) {
        $up2 = uploadNew('full_audio_file', $upload_dir, 20);
        if ($up2['error']) { $error = $up2['error']; }
        elseif ($up2['path'] !== null) {
            if ($full_audio_path && file_exists(__DIR__.'/'.$full_audio_path)) @unlink(__DIR__.'/'.$full_audio_path);
            $full_audio_path = $up2['path'];
        } elseif (($_POST['keep_full_audio'] ?? '1') === '0') {
            if ($full_audio_path && file_exists(__DIR__.'/'.$full_audio_path)) @unlink(__DIR__.'/'.$full_audio_path);
            $full_audio_path = '';
        }
    }

    $song_title     = trim($_POST['song_title']         ?? '');
    $song_artist    = trim($_POST['song_artist']        ?? '');
    $lyric          = trim($_POST['lyric_fragment']     ?? '');
    $full_lyrics    = trim($_POST['full_lyrics']        ?? '');
    $next_snip      = trim($_POST['next_lyric_snippet'] ?? '');
    $correct_answer = trim($_POST['correct_answer']     ?? '');
    $option_a       = trim($_POST['option_a']           ?? '');
    $option_b       = trim($_POST['option_b']           ?? '');
    $option_c       = trim($_POST['option_c']           ?? '');
    $option_d       = trim($_POST['option_d']           ?? '');
    $correct_key    = $_POST['correct_key']             ?? '';
    $level_id       = intval($_POST['level_id']         ?? 1);

    $required = ['Song Title'=>$song_title,'Artist'=>$song_artist,'Lyric Fragment'=>$lyric,
                 'Correct Answer'=>$correct_answer,'Option A'=>$option_a,'Option B'=>$option_b,
                 'Option C'=>$option_c,'Option D'=>$option_d,'Correct Key'=>$correct_key];
    $missing = array_keys(array_filter($required, fn($v) => $v === ''));
    if (empty($error) && $missing) $error = 'FIELD KOSONG: ' . implode(', ', $missing);

    if (empty($error)) {
        try {
            // cek / insert song
            $sc = $db->prepare("SELECT id FROM songs WHERE title=? AND artist=?");
            $sc->bind_param("ss",$song_title,$song_artist); $sc->execute();
            $sr = $sc->get_result();
            if ($sr->num_rows > 0) { $song_id = $sr->fetch_assoc()['id']; }
            else {
                $ss = $db->prepare("INSERT INTO songs (title,artist) VALUES (?,?)");
                $ss->bind_param("ss",$song_title,$song_artist); $ss->execute();
                $song_id = $ss->insert_id; $ss->close();
            }
            $sc->close();

            $difficulty = min($level_id,3);
            $stmt = $db->prepare(
                "UPDATE questions SET
                 song_id=?, audio_path=?, full_audio_path=?,
                 lyric_fragment=?, full_lyrics=?, next_lyric_snippet=?,
                 correct_answer=?, option_a=?, option_b=?, option_c=?, option_d=?,
                 correct_key=?, level_id=?, difficulty=?
                 WHERE id=?"
            );
            $stmt->bind_param("isssssssssssiii",
                $song_id, $audio_path, $full_audio_path,
                $lyric, $full_lyrics, $next_snip,
                $correct_answer, $option_a, $option_b, $option_c, $option_d,
                $correct_key, $level_id, $difficulty, $id
            );
            if ($stmt->execute()) {
                $success = 'QUESTION #'.str_pad($id,3,'0',STR_PAD_LEFT).' BERHASIL DIUPDATE!';
            } else { $error = 'DB ERROR: '.$stmt->error; }
            $stmt->close();
        } catch (Exception $e) { $error = 'EXCEPTION: '.$e->getMessage(); }
    }
}

// Ambil data segar
$qs = $db->prepare("SELECT q.*, s.title as song_title, s.artist as song_artist
    FROM questions q LEFT JOIN songs s ON q.song_id=s.id WHERE q.id=?");
$qs->bind_param("i",$id); $qs->execute();
$q = $qs->get_result()->fetch_assoc(); $qs->close();
if (!$q) { echo "<p style='color:red;padding:20px;font-family:monospace;'>❌ Soal #$id tidak ditemukan.</p>"; exit; }

$levels_arr = [];
$rl = $db->query("SELECT * FROM levels ORDER BY id ASC");
if ($rl) while ($r = $rl->fetch_assoc()) $levels_arr[] = $r;
$db->close();

$base_url = BASE_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EDIT Q#<?php echo str_pad($id,3,'0',STR_PAD_LEFT); ?> - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .section-title { font-family:'Press Start 2P',cursive; font-size:11px; color:var(--neon-pink); margin:25px 0 15px; display:flex; align-items:center; gap:10px; }
        .section-title::after { content:''; flex:1; height:1px; background:linear-gradient(90deg,var(--neon-pink),transparent); }
        .section-divider { border:none; border-top:2px dashed #222; margin:20px 0; }
        .upload-zone { border:3px dashed var(--neon-cyan); padding:25px 20px; text-align:center; cursor:pointer; transition:all 0.3s; }
        .upload-zone:hover,.upload-zone.drag-active { border-color:var(--neon-pink); background:rgba(255,42,109,0.06); }
        .upload-zone.has-file { border-color:#00ff41; border-style:solid; background:rgba(0,255,65,0.04); }
        .upload-zone-full { border-color:var(--neon-purple); }
        .upload-zone-full:hover,.upload-zone-full.drag-active { border-color:#d300c5; background:rgba(211,0,197,0.06); }
        .upload-zone-full.has-file { border-color:#00ff41; }
        .audio-preview-box { background:#000; border:2px solid var(--neon-cyan); padding:14px; margin-top:10px; display:none; }
        .audio-preview-box.active { display:block; animation:slide-up 0.3s; }
        @keyframes slide-up{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
        .file-badge { display:inline-flex; align-items:center; gap:8px; background:rgba(5,217,232,0.12); border:1px solid var(--neon-cyan); padding:5px 12px; font-size:13px; margin-top:8px; color:var(--neon-cyan); word-break:break-all; }
        .hint-box { background:rgba(5,217,232,0.06); border-left:3px solid var(--neon-cyan); padding:10px 14px; font-size:13px; color:#888; margin-top:8px; }
        .hint-box.purple { background:rgba(211,0,197,0.06); border-color:var(--neon-purple); }
        .existing-audio { background:#0a0a1a; border:2px solid #333; padding:14px; margin-bottom:10px; }
        .existing-label { font-family:'Press Start 2P',cursive; font-size:8px; color:#666; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
        .btn-remove-audio { background:rgba(255,0,0,0.12); border:1px solid #ff4444; color:#ff6666; padding:6px 14px; font-size:13px; cursor:pointer; margin-top:8px; display:inline-flex; align-items:center; gap:6px; transition:all 0.2s; }
        .btn-remove-audio:hover { background:rgba(255,0,0,0.28); }
        .key-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:10px; }
        .key-label { display:flex; align-items:center; gap:12px; cursor:pointer; padding:12px; border:2px solid #333; transition:all 0.2s; }
        .key-label:has(input:checked) { border-color:var(--neon-cyan); background:rgba(5,217,232,0.08); }
        .key-label input { display:none; }
        .level-option { display:flex; align-items:center; gap:12px; padding:12px; border:2px solid #333; margin-bottom:8px; cursor:pointer; transition:all 0.2s; }
        .level-option:has(input:checked) { border-color:var(--neon-cyan); background:rgba(5,217,232,0.05); }
        .level-option input { display:none; }
        .lvl-badge { padding:4px 10px; font-family:'Press Start 2P',cursive; font-size:9px; background:#333; color:#888; white-space:nowrap; transition:all 0.2s; }
        .level-option:has(input:checked) .lvl-badge { background:var(--neon-cyan); color:var(--dark-bg); }
        .id-badge { display:inline-block; background:var(--neon-pink); color:var(--dark-bg); font-family:'Press Start 2P',cursive; font-size:10px; padding:5px 15px; margin-bottom:15px; }
        .step-badge { display:inline-flex; align-items:center; justify-content:center; width:26px; height:26px; background:var(--neon-pink); color:var(--dark-bg); font-family:'Press Start 2P',cursive; font-size:10px; flex-shrink:0; }
        /* Removed label */
        .removed-overlay { opacity:0.3; pointer-events:none; position:relative; }
        .removed-overlay::after { content:'DIHAPUS SAAT SIMPAN'; position:absolute; inset:0; background:rgba(255,0,0,0.15); display:flex; align-items:center; justify-content:center; font-family:'Press Start 2P',cursive; font-size:9px; color:#ff0000; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
        <div class="score-display" style="color:var(--neon-cyan);">EDIT_MODE</div>
    </div>

    <a href="admin_dashboard.php" style="color:var(--neon-cyan);text-decoration:none;display:inline-block;margin-bottom:12px;font-family:'Press Start 2P',cursive;font-size:10px;">
        <i class="fas fa-arrow-left"></i> BACK TO DASHBOARD
    </a>

    <div class="id-badge"><i class="fas fa-pen"></i> EDITING: Q#<?php echo str_pad($id,3,'0',STR_PAD_LEFT); ?></div>

    <div class="panel" data-title="EDIT_QUESTION">

        <?php if ($success): ?>
        <div style="background:#004d00;border:2px solid #00ff41;color:#00ff41;padding:15px;text-align:center;margin-bottom:20px;font-family:'Press Start 2P',cursive;font-size:10px;">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            <div style="margin-top:10px;">
                <a href="admin_dashboard.php" style="background:var(--neon-cyan);color:var(--dark-bg);padding:8px 16px;font-size:9px;text-decoration:none;"><i class="fas fa-list"></i> KE DASHBOARD</a>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div style="background:#4a0000;border:2px solid #ff0000;color:#ff6666;padding:15px;text-align:center;margin-bottom:20px;font-family:'Press Start 2P',cursive;font-size:10px;">
            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="editForm">

            <!-- ══ 1: INFO LAGU ══ -->
            <div class="section-title"><span class="step-badge">1</span><i class="fas fa-compact-disc"></i> INFO LAGU</div>

            <div class="form-group">
                <label class="form-label">SONG TITLE</label>
                <input type="text" name="song_title" class="form-input" required style="font-size:20px;"
                       value="<?php echo htmlspecialchars($q['song_title'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">ARTIST</label>
                <input type="text" name="song_artist" class="form-input" required style="font-size:20px;"
                       value="<?php echo htmlspecialchars($q['song_artist'] ?? ''); ?>">
            </div>

            <hr class="section-divider">

            <!-- ══ 2: AUDIO SOAL ══ -->
            <div class="section-title"><span class="step-badge">2</span><i class="fas fa-music"></i> AUDIO SOAL <span style="color:#666;font-size:9px;">(SAAT QUIZ)</span></div>

            <?php if (!empty($q['audio_path'])): ?>
            <div class="existing-audio" id="existingAudio1">
                <div class="existing-label"><i class="fas fa-file-audio" style="color:var(--neon-cyan);"></i> AUDIO SOAL SAAT INI</div>
                <audio controls style="width:100%;">
                    <source src="<?php echo htmlspecialchars($base_url . $q['audio_path']); ?>">
                </audio>
                <div style="font-size:12px;color:#555;margin-top:5px;"><?php echo htmlspecialchars(basename($q['audio_path'])); ?></div>
                <input type="hidden" name="keep_audio" id="keepAudio1" value="1">
                <button type="button" class="btn-remove-audio" onclick="removeAudio(1)">
                    <i class="fas fa-trash"></i> Hapus Audio Soal
                </button>
            </div>
            <div style="font-size:13px;color:#555;text-align:center;margin:8px 0;">— atau ganti dengan file baru —</div>
            <?php else: ?>
            <input type="hidden" name="keep_audio" id="keepAudio1" value="1">
            <?php endif; ?>

            <div class="upload-zone" id="dropZone1" onclick="document.getElementById('audioInput1').click()">
                <i class="fas fa-upload" style="font-size:26px;color:var(--neon-cyan);display:block;margin-bottom:8px;"></i>
                <div style="font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:5px;">UPLOAD AUDIO BARU</div>
                <div style="font-size:13px;color:#555;">MP3/WAV Max 10MB (kosong = pakai yang ada)</div>
                <input type="file" name="audio_file" id="audioInput1" accept=".mp3,.wav,audio/*" style="display:none;">
            </div>
            <div class="audio-preview-box" id="audioPreview1">
                <div style="color:var(--neon-cyan);font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:8px;"><i class="fas fa-play-circle"></i> PREVIEW BARU</div>
                <audio id="audioPlayer1" controls style="width:100%;"></audio>
                <div class="file-badge" id="fileBadge1"></div>
            </div>

            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">LYRIC FRAGMENT</label>
                <textarea name="lyric_fragment" class="form-input" rows="3" required style="font-size:18px;"><?php echo htmlspecialchars($q['lyric_fragment'] ?? ''); ?></textarea>
            </div>

            <hr class="section-divider">

            <!-- ══ 3: FULL AUDIO + LIRIK ══ -->
            <div class="section-title"><span class="step-badge" style="background:var(--neon-purple);">3</span><i class="fas fa-headphones"></i> FULL AUDIO + LIRIK <span style="color:#666;font-size:9px;">(SETELAH JAWAB)</span></div>

            <div class="hint-box purple" style="margin-bottom:14px;">
                <i class="fas fa-info-circle" style="color:var(--neon-purple);"></i>
                Muncul setelah user menjawab — benar maupun salah.
                Full audio diputar otomatis, lirik + penggalan ditampilkan.
            </div>

            <?php if (!empty($q['full_audio_path'])): ?>
            <div class="existing-audio" id="existingAudio2" style="border-color:var(--neon-purple);">
                <div class="existing-label" style="color:var(--neon-purple);"><i class="fas fa-headphones"></i> FULL AUDIO SAAT INI</div>
                <audio controls style="width:100%;">
                    <source src="<?php echo htmlspecialchars($base_url . $q['full_audio_path']); ?>">
                </audio>
                <div style="font-size:12px;color:#555;margin-top:5px;"><?php echo htmlspecialchars(basename($q['full_audio_path'])); ?></div>
                <input type="hidden" name="keep_full_audio" id="keepAudio2" value="1">
                <button type="button" class="btn-remove-audio" onclick="removeAudio(2)">
                    <i class="fas fa-trash"></i> Hapus Full Audio
                </button>
            </div>
            <div style="font-size:13px;color:#555;text-align:center;margin:8px 0;">— atau ganti dengan file baru —</div>
            <?php else: ?>
            <input type="hidden" name="keep_full_audio" id="keepAudio2" value="1">
            <?php endif; ?>

            <div class="upload-zone upload-zone-full" id="dropZone2" onclick="document.getElementById('audioInput2').click()">
                <i class="fas fa-music" style="font-size:26px;color:var(--neon-purple);display:block;margin-bottom:8px;"></i>
                <div style="font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:5px;color:var(--neon-purple);">UPLOAD FULL AUDIO BARU</div>
                <div style="font-size:13px;color:#555;">MP3/WAV Max 20MB (opsional)</div>
                <input type="file" name="full_audio_file" id="audioInput2" accept=".mp3,.wav,audio/*" style="display:none;">
            </div>
            <div class="audio-preview-box" id="audioPreview2" style="border-color:var(--neon-purple);">
                <div style="color:var(--neon-purple);font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:8px;"><i class="fas fa-play-circle"></i> PREVIEW BARU</div>
                <audio id="audioPlayer2" controls style="width:100%;"></audio>
                <div class="file-badge" id="fileBadge2" style="border-color:var(--neon-purple);color:var(--neon-purple);background:rgba(211,0,197,0.1);"></div>
            </div>

            <div class="form-group" style="margin-top:16px;">
                <label class="form-label" style="color:var(--neon-purple);">FULL LYRICS</label>
                <textarea name="full_lyrics" class="form-input" rows="6" style="font-size:16px;border-color:var(--neon-purple);"
                          placeholder="Lirik lengkap lagu..."><?php echo htmlspecialchars($q['full_lyrics'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" style="color:var(--neon-purple);">PENGGALAN LANJUTAN <span style="color:#555;font-size:11px;">(OPSIONAL)</span></label>
                <input type="text" name="next_lyric_snippet" class="form-input"
                       value="<?php echo htmlspecialchars($q['next_lyric_snippet'] ?? ''); ?>"
                       placeholder="Baris highlight setelah jawab..."
                       style="font-size:16px;border-color:var(--neon-purple);">
                <div class="hint-box purple" style="margin-top:6px;">
                    <i class="fas fa-lightbulb"></i> Jika kosong, otomatis menggunakan baris ke-2 Full Lyrics.
                </div>
            </div>

            <hr class="section-divider">

            <!-- ══ 4: JAWABAN ══ -->
            <div class="section-title"><span class="step-badge">4</span><i class="fas fa-list"></i> PILIHAN JAWABAN</div>

            <?php foreach (['A','B','C','D'] as $opt): ?>
            <div style="margin-bottom:13px;">
                <label style="color:var(--neon-pink);font-family:'Press Start 2P',cursive;font-size:9px;display:block;margin-bottom:5px;">CHOICE_<?php echo $opt; ?></label>
                <input type="text" name="option_<?php echo strtolower($opt); ?>" class="form-input" required
                       value="<?php echo htmlspecialchars($q['option_'.strtolower($opt)] ?? ''); ?>">
            </div>
            <?php endforeach; ?>

            <div class="form-group">
                <label class="form-label">JAWABAN BENAR (Teks Lengkap)</label>
                <input type="text" name="correct_answer" class="form-input" required
                       value="<?php echo htmlspecialchars($q['correct_answer'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">KUNCI JAWABAN</label>
                <div class="key-grid">
                    <?php foreach (['A','B','C','D'] as $k): ?>
                    <label class="key-label">
                        <input type="radio" name="correct_key" value="<?php echo $k; ?>" required
                               <?php echo ($q['correct_key'] === $k) ? 'checked' : ''; ?>>
                        <span class="option-key" style="margin:0;"><?php echo $k; ?></span>
                        <span style="color:#888;font-size:16px;">OPTION <?php echo $k; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="section-divider">

            <!-- ══ 5: LEVEL ══ -->
            <div class="section-title"><span class="step-badge">5</span><i class="fas fa-layer-group"></i> PILIH LEVEL</div>

            <?php foreach ($levels_arr as $lvl): ?>
            <label class="level-option">
                <input type="radio" name="level_id" value="<?php echo $lvl['id']; ?>" required
                       <?php echo ($q['level_id'] == $lvl['id']) ? 'checked' : ''; ?>>
                <span class="lvl-badge">LVL <?php echo $lvl['id']; ?></span>
                <div style="flex:1;">
                    <div style="font-size:18px;color:var(--text-white);"><?php echo htmlspecialchars($lvl['name']); ?></div>
                    <div style="font-size:13px;color:#666;">
                        <?php echo htmlspecialchars($lvl['description'] ?? ''); ?> |
                        <?php echo str_repeat('★',$lvl['difficulty']).str_repeat('☆',max(0,3-$lvl['difficulty'])); ?>
                    </div>
                </div>
            </label>
            <?php endforeach; ?>

            <div style="display:flex;gap:12px;margin-top:30px;flex-wrap:wrap;">
                <button type="submit" class="btn" style="flex:1;">
                    <i class="fas fa-save"></i> UPDATE SOAL
                </button>
                <a href="admin_dashboard.php" style="flex:0;padding:12px 20px;background:#333;color:#888;text-decoration:none;font-family:'Press Start 2P',cursive;font-size:10px;display:flex;align-items:center;gap:8px;">
                    <i class="fas fa-times"></i> BATAL
                </a>
            </div>
        </form>
    </div>
</div>

<nav class="bottom-nav">
    <a href="index.php"           class="nav-item"><i class="fas fa-gamepad"></i> QUEST</a>
    <a href="levels.php"          class="nav-item"><i class="fas fa-layer-group"></i> LEVELS</a>
    <a href="ranks.php"           class="nav-item"><i class="fas fa-chart-bar"></i> RANKS</a>
    <a href="admin_dashboard.php" class="nav-item active"><i class="fas fa-cog"></i> SETUP</a>
</nav>

<script>
function setupDropZone(zoneId, inputId, playerId, previewId, badgeId) {
    const zone=document.getElementById(zoneId),input=document.getElementById(inputId),
          player=document.getElementById(playerId),preview=document.getElementById(previewId),
          badge=document.getElementById(badgeId);
    if(!zone||!input) return;
    zone.addEventListener('dragover',  e=>{e.preventDefault();zone.classList.add('drag-active');});
    zone.addEventListener('dragleave', ()=>zone.classList.remove('drag-active'));
    zone.addEventListener('drop', e=>{
        e.preventDefault(); zone.classList.remove('drag-active');
        if(e.dataTransfer.files.length){input.files=e.dataTransfer.files;handleFile(input,player,preview,badge,zone);}
    });
    input.addEventListener('change',()=>handleFile(input,player,preview,badge,zone));
}
function handleFile(input,player,preview,badge,zone){
    const file=input.files[0]; if(!file) return;
    if(!file.name.match(/\.(mp3|wav)$/i)&&!file.type.startsWith('audio/')){
        alert('❌ Gunakan file MP3 atau WAV!'); input.value=''; return;
    }
    const url=URL.createObjectURL(file);
    player.src=url; preview.classList.add('active'); zone.classList.add('has-file');
    badge.innerHTML=`<i class="fas fa-check-circle"></i> ${file.name} <span style="opacity:.7;">(${(file.size/1024/1024).toFixed(2)} MB)</span>`;
    player.play().catch(()=>{});
}
setupDropZone('dropZone1','audioInput1','audioPlayer1','audioPreview1','fileBadge1');
setupDropZone('dropZone2','audioInput2','audioPlayer2','audioPreview2','fileBadge2');

function removeAudio(n) {
    if(!confirm('Hapus audio ini? Akan dihapus dari server saat tombol Update diklik.')) return;
    document.getElementById('keepAudio'+n).value='0';
    const el=document.getElementById('existingAudio'+n);
    if(el) el.classList.add('removed-overlay');
}
</script>
</body>
</html>
