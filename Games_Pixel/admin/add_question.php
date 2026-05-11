<?php
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: admin.php");
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db = getDB();
$success = '';
$error   = '';

$upload_dir = __DIR__ . '/uploads/audio/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

/* ══════════════════════════════════════════
   HELPER: upload satu file audio
══════════════════════════════════════════ */
function handleUpload($file_key, $upload_dir, $max_mb = 10) {
    if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] === UPLOAD_ERR_NO_FILE)
        return ['path' => '', 'error' => ''];
    $file = $_FILES[$file_key];
    if ($file['error'] !== UPLOAD_ERR_OK)
        return ['path' => '', 'error' => 'UPLOAD ERROR CODE: ' . $file['error']];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $valid = ['audio/mpeg','audio/mp3','audio/wav','audio/x-wav','application/octet-stream'];
    if (!in_array($mime, $valid) && !in_array($file['type'], $valid))
        return ['path' => '', 'error' => "INVALID FILE TYPE ($mime). Hanya MP3/WAV."];
    if ($file['size'] > $max_mb * 1024 * 1024)
        return ['path' => '', 'error' => "FILE TERLALU BESAR! Max {$max_mb}MB. File kamu: ".round($file['size']/1024/1024,2)."MB"];

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp3','wav'])) $ext = 'mp3';
    $prefix = ($file_key === 'full_audio_file') ? 'full_' : 'track_';
    $fname  = $prefix . time() . '_' . rand(1000,9999) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $upload_dir . $fname))
        return ['path' => '', 'error' => 'UPLOAD GAGAL! Cek permission folder: ' . $upload_dir];

    return ['path' => 'uploads/audio/' . $fname, 'error' => ''];
}

/* ══════════════════════════════════════════
   PROSES POST
══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Upload audio soal
    $up1 = handleUpload('audio_file', $upload_dir, 10);
    if ($up1['error']) $error = $up1['error'];
    $audio_path = $up1['path'];

    // Upload full audio (opsional)
    $up2 = handleUpload('full_audio_file', $upload_dir, 20);
    if (!$error && $up2['error']) $error = $up2['error'];
    $full_audio_path = $up2['path'];

    // Form fields
    $song_title      = trim($_POST['song_title']          ?? '');
    $song_artist     = trim($_POST['song_artist']         ?? '');
    $lyric           = trim($_POST['lyric_fragment']      ?? '');
    $full_lyrics     = trim($_POST['full_lyrics']         ?? '');
    $next_snip       = trim($_POST['next_lyric_snippet']  ?? '');
    $correct_answer  = trim($_POST['correct_answer']      ?? '');
    $option_a        = trim($_POST['option_a']            ?? '');
    $option_b        = trim($_POST['option_b']            ?? '');
    $option_c        = trim($_POST['option_c']            ?? '');
    $option_d        = trim($_POST['option_d']            ?? '');
    $correct_key     = $_POST['correct_key']              ?? '';
    $level_id        = intval($_POST['level_id']          ?? 1);

    // Validasi required
    $required = [
        'Song Title'      => $song_title,
        'Artist'          => $song_artist,
        'Lyric Fragment'  => $lyric,
        'Correct Answer'  => $correct_answer,
        'Option A'        => $option_a,
        'Option B'        => $option_b,
        'Option C'        => $option_c,
        'Option D'        => $option_d,
        'Correct Key'     => $correct_key,
    ];
    $missing = array_keys(array_filter($required, fn($v) => $v === ''));
    if (empty($error) && $missing) $error = 'FIELD KOSONG: ' . implode(', ', $missing);

    if (empty($error)) {
        try {
            // Cek/insert lagu
            $sc = $db->prepare("SELECT id FROM songs WHERE title=? AND artist=?");
            $sc->bind_param("ss", $song_title, $song_artist);
            $sc->execute();
            $sr = $sc->get_result();
            if ($sr->num_rows > 0) {
                $song_id = $sr->fetch_assoc()['id'];
            } else {
                $ss = $db->prepare("INSERT INTO songs (title,artist) VALUES (?,?)");
                $ss->bind_param("ss", $song_title, $song_artist);
                $ss->execute();
                $song_id = $ss->insert_id;
                $ss->close();
            }
            $sc->close();

            $difficulty = min($level_id, 3);
            $stmt = $db->prepare(
                "INSERT INTO questions
                 (song_id, audio_path, full_audio_path, lyric_fragment, full_lyrics, next_lyric_snippet,
                  correct_answer, option_a, option_b, option_c, option_d, correct_key, level_id, difficulty)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->bind_param("isssssssssssii",
                $song_id, $audio_path, $full_audio_path,
                $lyric, $full_lyrics, $next_snip,
                $correct_answer, $option_a, $option_b, $option_c, $option_d,
                $correct_key, $level_id, $difficulty
            );
            if ($stmt->execute()) {
                $success = 'QUESTION SAVED! ID #' . str_pad($stmt->insert_id, 3, '0', STR_PAD_LEFT);
                $_POST   = [];
            } else {
                $error = 'DB ERROR: ' . $stmt->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = 'EXCEPTION: ' . $e->getMessage();
        }
    }
}

// Data dropdown
$songs_arr  = [];
$res_songs  = $db->query("SELECT * FROM songs ORDER BY title ASC");
if ($res_songs) while ($r = $res_songs->fetch_assoc()) $songs_arr[] = $r;

$levels_arr = [];
$res_levels = $db->query("SELECT * FROM levels ORDER BY id ASC");
if ($res_levels) while ($r = $res_levels->fetch_assoc()) $levels_arr[] = $r;

$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADD TRACK - Arcade Quiz</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── Section Layout ── */
        .section-title {
            font-family: 'Press Start 2P', cursive;
            font-size: 11px;
            color: var(--neon-pink);
            margin: 25px 0 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--neon-pink), transparent);
        }
        .section-divider { border: none; border-top: 2px dashed #222; margin: 20px 0; }

        /* ── Upload Zone ── */
        .upload-zone {
            border: 3px dashed var(--neon-cyan);
            padding: 30px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        .upload-zone:hover, .upload-zone.drag-active {
            border-color: var(--neon-pink);
            background: rgba(255,42,109,0.06);
        }
        .upload-zone.has-file {
            border-color: #00ff41;
            border-style: solid;
            background: rgba(0,255,65,0.04);
        }
        .upload-zone-full { border-color: var(--neon-purple); }
        .upload-zone-full:hover, .upload-zone-full.drag-active {
            border-color: #d300c5;
            background: rgba(211,0,197,0.06);
        }
        .upload-zone-full.has-file { border-color: #00ff41; }

        /* ── Preview Box ── */
        .audio-preview-box {
            background: #000;
            border: 2px solid var(--neon-cyan);
            padding: 14px;
            margin-top: 10px;
            display: none;
        }
        .audio-preview-box.active { display: block; animation: slide-up 0.3s ease-out; }
        @keyframes slide-up { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }

        .file-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(5,217,232,0.12);
            border: 1px solid var(--neon-cyan);
            padding: 5px 12px;
            font-size: 13px;
            margin-top: 8px;
            color: var(--neon-cyan);
            word-break: break-all;
        }

        /* ── Info Box ── */
        .hint-box {
            background: rgba(5,217,232,0.06);
            border-left: 3px solid var(--neon-cyan);
            padding: 10px 14px;
            font-size: 13px;
            color: #888;
            margin-top: 8px;
        }
        .hint-box.purple {
            background: rgba(211,0,197,0.06);
            border-color: var(--neon-purple);
        }

        /* ── Song Hint ── */
        .song-hint { font-size: 13px; color: #555; margin-top: 6px; }
        .song-hint span { color: var(--neon-cyan); cursor: pointer; text-decoration: underline; }

        /* ── Key Grid ── */
        .key-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 10px; }
        .key-label {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 12px;
            border: 2px solid #333;
            transition: all 0.2s;
        }
        .key-label:has(input:checked) {
            border-color: var(--neon-cyan);
            background: rgba(5,217,232,0.08);
        }
        .key-label input { display: none; }

        /* ── Level Option ── */
        .level-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border: 2px solid #333;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .level-option:has(input:checked) {
            border-color: var(--neon-cyan);
            background: rgba(5,217,232,0.05);
        }
        .level-option input { display: none; }
        .lvl-badge {
            padding: 4px 10px;
            font-family: 'Press Start 2P', cursive;
            font-size: 9px;
            background: #333;
            color: #888;
            white-space: nowrap;
            transition: all 0.2s;
        }
        .level-option:has(input:checked) .lvl-badge { background: var(--neon-cyan); color: var(--dark-bg); }

        /* ── Step Badge ── */
        .step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: var(--neon-pink);
            color: var(--dark-bg);
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            flex-shrink: 0;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
        <div class="score-display" style="color:var(--neon-cyan);">ADMIN_MODE</div>
    </div>

    <a href="admin_dashboard.php" style="color:var(--neon-cyan);text-decoration:none;display:inline-block;margin-bottom:20px;font-family:'Press Start 2P',cursive;font-size:10px;">
        <i class="fas fa-arrow-left"></i> BACK TO DASHBOARD
    </a>

    <div class="panel" data-title="ADD_NEW_TRACK">

        <?php if ($success): ?>
        <div style="background:#004d00;border:2px solid #00ff41;color:#00ff41;padding:15px;text-align:center;margin-bottom:20px;font-family:'Press Start 2P',cursive;font-size:10px;">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            <div style="margin-top:10px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                <a href="add_question.php" style="background:var(--neon-cyan);color:var(--dark-bg);padding:8px 16px;font-size:9px;text-decoration:none;"><i class="fas fa-plus"></i> TAMBAH LAGI</a>
                <a href="admin_dashboard.php" style="background:#333;color:#ccc;padding:8px 16px;font-size:9px;text-decoration:none;"><i class="fas fa-list"></i> LIHAT DAFTAR</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div style="background:#4a0000;border:2px solid #ff0000;color:#ff6666;padding:15px;text-align:center;margin-bottom:20px;font-family:'Press Start 2P',cursive;font-size:10px;">
            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="add_question.php" enctype="multipart/form-data" id="questionForm">

            <!-- ══════════════════ STEP 1: INFO LAGU ══════════════════ -->
            <div class="section-title">
                <span class="step-badge">1</span>
                <i class="fas fa-compact-disc"></i> INFO LAGU
            </div>

            <div class="form-group">
                <label class="form-label">SONG TITLE</label>
                <input type="text" name="song_title" class="form-input" placeholder="Contoh: Iris" required
                       value="<?php echo htmlspecialchars($_POST['song_title'] ?? ''); ?>" style="font-size:20px;">
                <?php if (!empty($songs_arr)): ?>
                <div class="song-hint">
                    Lagu tersedia:
                    <?php
                    $hints = [];
                    foreach (array_slice($songs_arr, 0, 6) as $s) {
                        $hints[] = '<span onclick="fillSong(\'' . addslashes($s['title']) . '\',\'' . addslashes($s['artist']) . '\')">'
                                 . htmlspecialchars($s['title']) . '</span>';
                    }
                    echo implode(', ', $hints) . (count($songs_arr) > 6 ? ' …' : '');
                    ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">ARTIST</label>
                <input type="text" name="song_artist" class="form-input" placeholder="Contoh: The Goo Goo Dolls" required
                       value="<?php echo htmlspecialchars($_POST['song_artist'] ?? ''); ?>" style="font-size:20px;">
            </div>

            <hr class="section-divider">

            <!-- ══════════════════ STEP 2: AUDIO SOAL ══════════════════ -->
            <div class="section-title">
                <span class="step-badge">2</span>
                <i class="fas fa-music"></i> AUDIO SOAL
                <span style="color:#666;font-size:9px;">(DIPUTAR SAAT QUIZ)</span>
            </div>

            <div class="hint-box" style="margin-bottom:15px;">
                <i class="fas fa-info-circle" style="color:var(--neon-cyan);"></i>
                Audio <strong style="color:#fff;">penggalan</strong> yang diputar saat user mengerjakan soal.
                Format: MP3/WAV, maks 10MB.
            </div>

            <div class="upload-zone" id="dropZone1" onclick="document.getElementById('audioInput1').click()">
                <i class="fas fa-file-audio" style="font-size:32px;color:var(--neon-cyan);display:block;margin-bottom:10px;"></i>
                <div style="font-family:'Press Start 2P',cursive;font-size:10px;margin-bottom:6px;">KLIK ATAU DRAG FILE</div>
                <div style="font-size:13px;color:#555;">MP3 / WAV — Max 10MB</div>
                <input type="file" name="audio_file" id="audioInput1" accept=".mp3,.wav,audio/*" style="display:none;">
            </div>
            <div class="audio-preview-box" id="audioPreview1">
                <div style="color:var(--neon-cyan);font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:8px;">
                    <i class="fas fa-play-circle"></i> PREVIEW AUDIO SOAL
                </div>
                <audio id="audioPlayer1" controls style="width:100%;"></audio>
                <div class="file-badge" id="fileBadge1"></div>
            </div>

            <div class="form-group" style="margin-top:16px;">
                <label class="form-label">LYRIC FRAGMENT <span style="color:var(--neon-cyan);">(Teks soal yang ditampilkan)</span></label>
                <textarea name="lyric_fragment" class="form-input" rows="3"
                          placeholder='"And I don&#39;t want the world to see me..."'
                          required style="font-size:18px;"><?php echo htmlspecialchars($_POST['lyric_fragment'] ?? ''); ?></textarea>
            </div>

            <hr class="section-divider">

            <!-- ══════════════════ STEP 3: FULL AUDIO + LIRIK ══════════════════ -->
            <div class="section-title">
                <span class="step-badge" style="background:var(--neon-purple);">3</span>
                <i class="fas fa-headphones"></i> FULL AUDIO + LIRIK
                <span style="color:#666;font-size:9px;">(SETELAH MENJAWAB)</span>
            </div>

            <div class="hint-box purple" style="margin-bottom:15px;">
                <i class="fas fa-info-circle" style="color:var(--neon-purple);"></i>
                Bagian ini muncul <strong style="color:#fff;">setelah user menjawab</strong> — benar maupun salah.
                Full audio akan diputar otomatis. Lirik lengkap akan ditampilkan.
            </div>

            <!-- Full Audio Upload -->
            <div class="form-group">
                <label class="form-label" style="color:var(--neon-purple);">
                    UPLOAD FULL AUDIO
                    <span style="color:#666;font-size:11px;font-family:monospace;">(OPSIONAL — MP3/WAV, Max 20MB)</span>
                </label>
                <div class="upload-zone upload-zone-full" id="dropZone2" onclick="document.getElementById('audioInput2').click()">
                    <i class="fas fa-music" style="font-size:32px;color:var(--neon-purple);display:block;margin-bottom:10px;"></i>
                    <div style="font-family:'Press Start 2P',cursive;font-size:10px;margin-bottom:6px;color:var(--neon-purple);">KLIK ATAU DRAG FILE</div>
                    <div style="font-size:13px;color:#555;">Audio lagu full / lanjutan — Max 20MB</div>
                    <input type="file" name="full_audio_file" id="audioInput2" accept=".mp3,.wav,audio/*" style="display:none;">
                </div>
                <div class="audio-preview-box" id="audioPreview2" style="border-color:var(--neon-purple);">
                    <div style="color:var(--neon-purple);font-family:'Press Start 2P',cursive;font-size:9px;margin-bottom:8px;">
                        <i class="fas fa-play-circle"></i> PREVIEW FULL AUDIO
                    </div>
                    <audio id="audioPlayer2" controls style="width:100%;"></audio>
                    <div class="file-badge" id="fileBadge2" style="border-color:var(--neon-purple);color:var(--neon-purple);background:rgba(211,0,197,0.1);"></div>
                </div>
            </div>

            <!-- Full Lyrics -->
            <div class="form-group">
                <label class="form-label" style="color:var(--neon-purple);">FULL LYRICS</label>
                <textarea name="full_lyrics" class="form-input" rows="6"
                          placeholder="Tulis lirik lengkap di sini...&#10;&#10;Verse 1:&#10;And I'd give up forever to touch you...&#10;&#10;Chorus:&#10;And I don't want the world to see me..."
                          style="font-size:16px;border-color:var(--neon-purple);"><?php echo htmlspecialchars($_POST['full_lyrics'] ?? ''); ?></textarea>
            </div>

            <!-- Next Lyric Snippet -->
            <div class="form-group">
                <label class="form-label" style="color:var(--neon-purple);">PENGGALAN LANJUTAN <span style="color:#555;font-size:11px;">(OPSIONAL)</span></label>
                <input type="text" name="next_lyric_snippet" class="form-input"
                       placeholder="Contoh: Cause I don't think that they'd understand..."
                       value="<?php echo htmlspecialchars($_POST['next_lyric_snippet'] ?? ''); ?>"
                       style="font-size:16px;border-color:var(--neon-purple);">
                <div class="hint-box purple" style="margin-top:6px;">
                    <i class="fas fa-lightbulb"></i> Baris highlight yang muncul di bawah lirik setelah jawab.
                    Jika kosong, otomatis pakai baris ke-2 Full Lyrics.
                </div>
            </div>

            <hr class="section-divider">

            <!-- ══════════════════ STEP 4: JAWABAN ══════════════════ -->
            <div class="section-title">
                <span class="step-badge">4</span>
                <i class="fas fa-list"></i> PILIHAN JAWABAN
            </div>

            <?php foreach (['A','B','C','D'] as $opt): ?>
            <div style="margin-bottom:13px;">
                <label style="color:var(--neon-pink);font-family:'Press Start 2P',cursive;font-size:9px;display:block;margin-bottom:5px;">
                    CHOICE_<?php echo $opt; ?>
                </label>
                <input type="text" name="option_<?php echo strtolower($opt); ?>" class="form-input" required
                       placeholder="Isi jawaban pilihan <?php echo $opt; ?>"
                       value="<?php echo htmlspecialchars($_POST['option_'.strtolower($opt)] ?? ''); ?>">
            </div>
            <?php endforeach; ?>

            <div class="form-group">
                <label class="form-label">JAWABAN BENAR (Teks Lengkap)</label>
                <input type="text" name="correct_answer" class="form-input" required
                       placeholder="Iris - The Goo Goo Dolls"
                       value="<?php echo htmlspecialchars($_POST['correct_answer'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">KUNCI JAWABAN</label>
                <div class="key-grid">
                    <?php foreach (['A','B','C','D'] as $k): ?>
                    <label class="key-label">
                        <input type="radio" name="correct_key" value="<?php echo $k; ?>" required
                               <?php echo (($_POST['correct_key'] ?? '') === $k) ? 'checked' : ''; ?>>
                        <span class="option-key" style="margin:0;"><?php echo $k; ?></span>
                        <span style="color:#888;font-size:16px;">OPTION <?php echo $k; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="section-divider">

            <!-- ══════════════════ STEP 5: LEVEL ══════════════════ -->
            <div class="section-title">
                <span class="step-badge">5</span>
                <i class="fas fa-layer-group"></i> PILIH LEVEL
            </div>

            <?php if (!empty($levels_arr)): ?>
                <?php foreach ($levels_arr as $lvl): ?>
                <label class="level-option">
                    <input type="radio" name="level_id" value="<?php echo $lvl['id']; ?>" required
                           <?php echo (intval($_POST['level_id'] ?? 0) === $lvl['id']) ? 'checked' : ''; ?>>
                    <span class="lvl-badge">LVL <?php echo $lvl['id']; ?></span>
                    <div style="flex:1;">
                        <div style="font-size:18px;color:var(--text-white);"><?php echo htmlspecialchars($lvl['name']); ?></div>
                        <div style="font-size:13px;color:#666;">
                            <?php echo htmlspecialchars($lvl['description'] ?? ''); ?> |
                            <?php echo str_repeat('★', $lvl['difficulty']) . str_repeat('☆', max(0, 3 - $lvl['difficulty'])); ?>
                        </div>
                    </div>
                </label>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="color:#ff0000;font-family:'Press Start 2P',cursive;font-size:10px;">
                    ⚠ Tidak ada level! Jalankan database setup terlebih dahulu.
                </div>
            <?php endif; ?>

            <button type="submit" class="btn" style="margin-top:30px;width:100%;">
                <i class="fas fa-save"></i> SIMPAN SOAL
            </button>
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
/* ── Drop Zone Setup ── */
function setupDropZone(zoneId, inputId, playerId, previewId, badgeId) {
    const zone    = document.getElementById(zoneId);
    const input   = document.getElementById(inputId);
    const player  = document.getElementById(playerId);
    const preview = document.getElementById(previewId);
    const badge   = document.getElementById(badgeId);

    zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-active'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-active'));
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('drag-active');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            handleFile(input, player, preview, badge, zone);
        }
    });
    input.addEventListener('change', () => handleFile(input, player, preview, badge, zone));
}

function handleFile(input, player, preview, badge, zone) {
    const file = input.files[0];
    if (!file) return;
    if (!file.name.match(/\.(mp3|wav)$/i) && !file.type.startsWith('audio/')) {
        alert('❌ File tidak valid! Gunakan MP3 atau WAV.');
        input.value = '';
        return;
    }
    const url = URL.createObjectURL(file);
    player.src = url;
    preview.classList.add('active');
    zone.classList.add('has-file');
    const sizeMB = (file.size / 1024 / 1024).toFixed(2);
    badge.innerHTML = `<i class="fas fa-check-circle"></i> ${file.name} <span style="opacity:.7;">(${sizeMB} MB)</span>`;
    player.play().catch(() => {});
}

setupDropZone('dropZone1','audioInput1','audioPlayer1','audioPreview1','fileBadge1');
setupDropZone('dropZone2','audioInput2','audioPlayer2','audioPreview2','fileBadge2');

function fillSong(title, artist) {
    document.querySelector('input[name="song_title"]').value  = title;
    document.querySelector('input[name="song_artist"]').value = artist;
}
</script>
</body>
</html>
