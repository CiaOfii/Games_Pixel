<?php
require_once 'config.php';
$db       = getDB();
$level_id = isset($_GET['level']) ? intval($_GET['level']) : 1;

$stmt = $db->prepare("SELECT * FROM levels WHERE id = ?");
$stmt->bind_param("i", $level_id); $stmt->execute();
$level_info = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$level_info) $level_info = ['name'=>'ROOKIE','difficulty'=>1,'id'=>1];

$timer_seconds = max(10, 25 - ($level_info['difficulty'] * 5));

$stmt = $db->prepare(
    "SELECT q.*, s.title as song_title, s.artist as song_artist
     FROM questions q LEFT JOIN songs s ON q.song_id = s.id
     WHERE q.level_id = ? OR q.difficulty = ?
     ORDER BY RAND() LIMIT 10"
);
$difficulty = $level_info['difficulty'];
$stmt->bind_param("ii", $level_id, $difficulty); $stmt->execute();
$result    = $stmt->get_result();
$questions = [];
while ($row = $result->fetch_assoc()) $questions[] = $row;
$stmt->close();
$db->close();

$questions_json = json_encode($questions);
$timer_json     = json_encode($timer_seconds);
$base_url       = BASE_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAME - Level <?php echo $level_id; ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── Audio Player ── */
        .audio-container {
            background: #000;
            border: 2px solid var(--neon-cyan);
            padding: 14px;
            margin: 12px 0;
        }
        .audio-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .audio-btn {
            background: var(--neon-cyan);
            border: none;
            color: var(--dark-bg);
            width: 42px; height: 42px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .audio-btn:hover { box-shadow: 0 0 14px var(--neon-cyan); transform: scale(1.1); }
        /* REPLAY btn — warna berbeda agar jelas */
        .audio-btn.replay-btn {
            background: var(--neon-pink);
            width: 38px; height: 38px;
            font-size: 14px;
        }
        .audio-btn.replay-btn:hover { box-shadow: 0 0 14px var(--neon-pink); }
        .audio-btn.loop-btn { background: #333; color: #888; }
        .audio-btn.loop-btn.active { background: var(--neon-cyan); color: var(--dark-bg); }
        .volume-container { display:flex; align-items:center; gap:8px; flex:1; }
        .volume-slider { -webkit-appearance:none; width:100%; height:7px; background:#333; outline:none; border-radius:4px; }
        .volume-slider::-webkit-slider-thumb { -webkit-appearance:none; width:18px; height:18px; background:var(--neon-pink); border-radius:50%; cursor:pointer; box-shadow:0 0 8px var(--neon-pink); }
        .progress-container { width:100%; height:6px; background:#333; border-radius:3px; overflow:hidden; margin-top:8px; cursor:pointer; }
        .progress-bar { height:100%; background:linear-gradient(90deg,var(--neon-cyan),var(--neon-pink)); width:0%; transition:width 0.1s; }
        .time-display { display:flex; justify-content:space-between; margin-top:4px; font-family:'Press Start 2P',cursive; font-size:7px; color:#888; }

        /* ── Loading ── */
        .loading-screen { position:fixed; inset:0; background:var(--dark-bg); display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:10000; transition:opacity 0.6s; }
        .loading-screen.hidden { opacity:0; pointer-events:none; }
        .loading-text { font-family:'Press Start 2P',cursive; color:var(--neon-cyan); font-size:14px; margin-top:20px; animation:blink 0.5s infinite; }
        @keyframes blink{0%,100%{opacity:1}50%{opacity:0}}
        .loading-bar { width:200px; height:10px; border:2px solid var(--neon-cyan); margin-top:20px; overflow:hidden; }
        .loading-fill { height:100%; background:var(--neon-cyan); width:0%; animation:loadfill 2.5s ease-in-out forwards; }
        @keyframes loadfill{0%{width:0%}80%{width:90%}100%{width:100%}}

        /* ── Feedback Overlay ── */
        .answer-feedback { position:fixed; inset:0; display:flex; align-items:center; justify-content:center; z-index:8000; pointer-events:none; opacity:0; transition:opacity 0.15s; }
        .answer-feedback.show { opacity:1; }
        .answer-feedback.correct-bg { background:rgba(0,255,65,0.07); }
        .answer-feedback.wrong-bg   { background:rgba(255,0,0,0.07); }
        .feedback-text { font-family:'Press Start 2P',cursive; font-size:32px; text-shadow:0 0 28px currentColor; animation:pop 0.35s ease-out; }
        @keyframes pop{0%{transform:scale(0.4);opacity:0}60%{transform:scale(1.15)}100%{transform:scale(1);opacity:1}}
        .feedback-correct { color:#00ff41; }
        .feedback-wrong   { color:#ff0000; }

        /* ── Lyrics Reveal (setelah jawab) ── */
        .lyrics-reveal {
            background: linear-gradient(135deg,#1a1a2e,#16213e);
            border: 3px solid var(--neon-pink);
            padding: 20px;
            margin: 16px 0;
            text-align: center;
            line-height: 1.8;
            color: var(--text-white);
            display: none;
        }
        .lyrics-reveal.show { display:block; animation:slideup 0.4s ease-out; }
        .lyrics-reveal.correct { border-color:#00ff41; box-shadow:0 0 18px rgba(0,255,65,0.25); }
        .lyrics-reveal.wrong   { border-color:#ff0000; box-shadow:0 0 18px rgba(255,0,0,0.25); }
        @keyframes slideup{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
        .lyrics-label { font-family:'Press Start 2P',cursive; font-size:9px; margin-bottom:12px; }
        .lyrics-reveal.correct .lyrics-label { color:#00ff41; }
        .lyrics-reveal.wrong   .lyrics-label { color:#ff0000; }
        .lyrics-text-full { font-family:'VT323',monospace; font-size:20px; font-style:italic; white-space:pre-line; }
        .lyrics-continuation {
            border-top:1px solid rgba(255,255,255,0.15);
            margin-top:14px; padding-top:14px;
            font-family:'Press Start 2P',cursive; font-size:8px; color:var(--neon-cyan);
        }
        .lyrics-snippet {
            font-family:'VT323',monospace; font-size:21px; color:#fff;
            margin-top:7px; padding:10px 12px;
            background:rgba(5,217,232,0.08);
            border-left:3px solid var(--neon-cyan);
            text-align:left; font-style:italic;
        }

        /* ── Full Audio Player (setelah jawab) ── */
        .full-audio-player {
            background: #000;
            border: 2px solid var(--neon-purple);
            padding: 14px;
            margin-top: 14px;
            display: none;
        }
        .full-audio-player.show { display:block; animation:slideup 0.4s ease-out; }
        .full-audio-label { font-family:'Press Start 2P',cursive; font-size:9px; color:var(--neon-purple); margin-bottom:10px; display:flex; align-items:center; gap:8px; }

        /* ── Level badge ── */
        .level-badge { background:var(--neon-purple); color:var(--text-white); padding:5px 15px; font-family:'Press Start 2P',cursive; font-size:10px; display:inline-block; margin-bottom:10px; }

        /* ── Particles ── */
        .particle { position:fixed; pointer-events:none; animation:pf 1s ease-out forwards; z-index:9999; border-radius:50%; }
        @keyframes pf{0%{transform:translate(0,0) scale(1);opacity:1}100%{transform:translate(var(--tx),var(--ty)) scale(0);opacity:0}}
    </style>
</head>
<body>

<!-- Loading Screen -->
<div class="loading-screen" id="loadingScreen">
    <div class="equalizer" style="height:80px;">
        <div class="bar" style="width:15px;height:30px;"></div>
        <div class="bar" style="width:15px;height:60px;"></div>
        <div class="bar" style="width:15px;height:45px;"></div>
        <div class="bar" style="width:15px;height:75px;"></div>
        <div class="bar" style="width:15px;height:50px;"></div>
    </div>
    <div class="loading-text">LOADING LEVEL <?php echo $level_id; ?>...</div>
    <div class="loading-bar"><div class="loading-fill"></div></div>
</div>

<!-- Feedback Overlay -->
<div class="answer-feedback" id="answerFeedback">
    <div class="feedback-text" id="feedbackText"></div>
</div>

<div class="container">
    <div class="header">
        <div class="logo"><i class="fas fa-bars"></i> ARCADE QUIZ</div>
        <div class="score-display" id="scoreDisplay">SCORE: 0000</div>
    </div>

    <div class="level-badge">LEVEL <?php echo $level_id; ?> — <?php echo htmlspecialchars($level_info['name']); ?></div>
    <div class="timer-box" id="timer">TIME: <?php echo $timer_seconds; ?>s</div>

    <!-- Now Playing -->
    <div class="now-playing">
        <div class="equalizer" id="equalizer">
            <div class="bar"></div><div class="bar"></div><div class="bar"></div>
            <div class="bar"></div><div class="bar"></div>
        </div>
        <div style="color:var(--neon-pink);font-size:14px;text-transform:uppercase;margin-bottom:5px;">NOW PLAYING</div>
        <div class="track-name" id="trackName">LOADING...</div>

        <!-- Audio Soal Player -->
        <div class="audio-container" id="audioContainer" style="display:none;">
            <div class="audio-controls">
                <!-- Play / Pause -->
                <button class="audio-btn" onclick="togglePlay()" id="playBtn" title="Play/Pause (Spasi)">
                    <i class="fas fa-play"></i>
                </button>
                <!-- REPLAY — mulai dari awal -->
                <button class="audio-btn replay-btn" onclick="replayAudio()" id="replayBtn" title="Ulangi dari awal (R)">
                    <i class="fas fa-redo-alt"></i>
                </button>
                <!-- Volume -->
                <div class="volume-container">
                    <i class="fas fa-volume-up" style="color:var(--neon-cyan);font-size:13px;"></i>
                    <input type="range" class="volume-slider" id="volumeSlider" min="0" max="100" value="70" oninput="setVolume(this.value)">
                </div>
                <!-- Loop -->
                <button class="audio-btn loop-btn" onclick="toggleLoop()" id="loopBtn" title="Loop (L)">
                    <i class="fas fa-infinity"></i>
                </button>
            </div>
            <div class="progress-container" onclick="seekAudio(event)">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <div class="time-display">
                <span id="currentTime">0:00</span>
                <span id="duration">0:00</span>
            </div>
        </div>
    </div>

    <!-- Lyric Fragment -->
    <div class="lyric-box">
        <div class="lyric-text" id="lyricText">Loading...</div>
    </div>

    <!-- Lyrics Reveal (setelah jawab) -->
    <div class="lyrics-reveal" id="lyricsReveal">
        <div class="lyrics-label" id="lyricsLabel"><i class="fas fa-music"></i> LYRICS</div>
        <div class="lyrics-text-full" id="lyricsFull"></div>
        <div class="lyrics-continuation" id="lyricsContinuation" style="display:none;">
            ► LANJUTAN LAGU:
            <div class="lyrics-snippet" id="lyricsSnippet"></div>
        </div>
        <!-- Full Audio Player (muncul jika ada full_audio_path) -->
        <div class="full-audio-player" id="fullAudioPlayer">
            <div class="full-audio-label">
                <i class="fas fa-headphones"></i> FULL SONG — LANJUTAN
            </div>
            <div class="audio-controls" style="margin-bottom:8px;">
                <button class="audio-btn" style="background:var(--neon-purple);" onclick="toggleFullAudio()" id="fullPlayBtn">
                    <i class="fas fa-play"></i>
                </button>
                <button class="audio-btn replay-btn" style="background:#6600aa;" onclick="replayFullAudio()" title="Ulangi full audio">
                    <i class="fas fa-redo-alt"></i>
                </button>
                <div class="volume-container">
                    <i class="fas fa-volume-up" style="color:var(--neon-purple);font-size:13px;"></i>
                    <input type="range" class="volume-slider" id="fullVolumeSlider" min="0" max="100" value="70"
                           oninput="setFullVolume(this.value)"
                           style="accent-color:var(--neon-purple);">
                </div>
            </div>
            <div class="progress-container" onclick="seekFullAudio(event)" style="border:1px solid var(--neon-purple);">
                <div class="progress-bar" id="fullProgressBar" style="background:linear-gradient(90deg,var(--neon-purple),var(--neon-pink));"></div>
            </div>
            <div class="time-display">
                <span id="fullCurrentTime">0:00</span>
                <span id="fullDuration">0:00</span>
            </div>
        </div>
    </div>

    <div style="text-align:center;margin:10px 0;">
        <i class="fas fa-chevron-down" style="color:var(--neon-cyan);font-size:22px;"></i>
    </div>
    <div style="background:#4a0000;border:2px solid #ff0000;color:#ff6666;padding:10px;text-align:center;font-family:'Press Start 2P',cursive;font-size:10px;margin-bottom:15px;">
        <i class="fas fa-exclamation-triangle"></i> PILIH JAWABAN!
    </div>

    <!-- Options -->
    <div class="options" id="options">
        <button class="option-btn" onclick="selectAnswer('A')"><span class="option-key">A</span><span id="optA">-</span></button>
        <button class="option-btn" onclick="selectAnswer('B')"><span class="option-key">B</span><span id="optB">-</span></button>
        <button class="option-btn" onclick="selectAnswer('C')"><span class="option-key">C</span><span id="optC">-</span></button>
        <button class="option-btn" onclick="selectAnswer('D')"><span class="option-key">D</span><span id="optD">-</span></button>
    </div>

    <div style="text-align:center;margin-top:18px;color:#888;font-family:'Press Start 2P',cursive;font-size:9px;">
        SOAL <span id="qCurrent">1</span> / <span id="qTotal">10</span>
        &nbsp;|&nbsp;
        <span style="color:#555;font-size:8px;">A-D: pilih &nbsp; SPASI: play/pause &nbsp; R: replay</span>
    </div>
</div>

<nav class="bottom-nav">
    <a href="index.php"  class="nav-item"><i class="fas fa-gamepad"></i> QUEST</a>
    <a href="levels.php" class="nav-item active"><i class="fas fa-layer-group"></i> LEVELS</a>
    <a href="ranks.php"  class="nav-item"><i class="fas fa-chart-bar"></i> RANKS</a>
    <a href="admin.php"  class="nav-item"><i class="fas fa-cog"></i> SETUP</a>
</nav>

<script>
const questions    = <?php echo $questions_json; ?>;
const baseUrl      = '<?php echo $base_url; ?>';
const timerSeconds = <?php echo $timer_json; ?>;
const levelId      = <?php echo $level_id; ?>;

let currentQ      = 0;
let score         = 0;
let timeLeft      = timerSeconds;
let timerInterval;
let gameAudio     = new Audio();   // audio soal
let fullAudio     = new Audio();   // full audio setelah jawab
let isPlaying     = false;
let isLooping     = false;
let answeredThisQ = false;
let audioCtx      = null;

/* ─── Web Audio Context ─── */
function getCtx() {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    return audioCtx;
}

/* ─── SFX (Web Audio API) ─── */
function playSFX(type) {
    try {
        const ctx = getCtx();
        if (ctx.state === 'suspended') ctx.resume();
        const now = ctx.currentTime;

        if (type === 'correct') {
            // C5 → E5 → G5 — chord gembira
            [[523.25,0],[659.25,0.1],[783.99,0.2]].forEach(([f,d]) => {
                const o=ctx.createOscillator(), g=ctx.createGain();
                o.connect(g); g.connect(ctx.destination);
                o.type='sine'; o.frequency.value=f;
                g.gain.setValueAtTime(0.15, now+d);
                g.gain.exponentialRampToValueAtTime(0.001, now+d+0.45);
                o.start(now+d); o.stop(now+d+0.45);
            });
        } else if (type === 'wrong') {
            // A3 → F3 — buzzer turun
            [[220,0],[174.61,0.15]].forEach(([f,d]) => {
                const o=ctx.createOscillator(), g=ctx.createGain();
                o.connect(g); g.connect(ctx.destination);
                o.type='sawtooth'; o.frequency.value=f;
                g.gain.setValueAtTime(0.12, now+d);
                g.gain.exponentialRampToValueAtTime(0.001, now+d+0.38);
                o.start(now+d); o.stop(now+d+0.38);
            });
        } else if (type === 'timeout') {
            const o=ctx.createOscillator(), g=ctx.createGain();
            o.connect(g); g.connect(ctx.destination);
            o.type='square'; o.frequency.value=120;
            g.gain.setValueAtTime(0.1,now);
            g.gain.exponentialRampToValueAtTime(0.001,now+0.7);
            o.start(now); o.stop(now+0.7);
        }
    } catch(e){ console.warn('SFX:',e); }
}

/* ─── Feedback Overlay ─── */
function showFeedback(type) {
    const ov=document.getElementById('answerFeedback');
    const tx=document.getElementById('feedbackText');
    ov.className='answer-feedback';
    if (type==='correct') {
        tx.textContent='✓ CORRECT!'; tx.className='feedback-text feedback-correct';
        ov.classList.add('show','correct-bg');
    } else {
        tx.textContent='✗ WRONG!'; tx.className='feedback-text feedback-wrong';
        ov.classList.add('show','wrong-bg');
    }
    setTimeout(()=>ov.classList.remove('show','correct-bg','wrong-bg'), 1100);
}

/* ─── Loading Screen → musik auto-play setelah 2 detik ─── */
setTimeout(()=>{
    document.getElementById('loadingScreen').classList.add('hidden');
    setTimeout(()=>{
        if (questions.length>0 && questions[0]?.audio_path && !isPlaying && !answeredThisQ)
            startAudio();
    }, 2000);
}, 2800);

/* ─── Load Question ─── */
function loadQuestion() {
    if (currentQ >= questions.length) { endGame(); return; }
    answeredThisQ = false;

    // Stop full audio jika masih main
    fullAudio.pause(); fullAudio.currentTime=0;
    document.getElementById('fullAudioPlayer').classList.remove('show');
    document.getElementById('lyricsReveal').classList.remove('show','correct','wrong');
    document.getElementById('lyricsContinuation').style.display='none';

    const q = questions[currentQ];
    document.getElementById('lyricText').innerHTML   = '"' + q.lyric_fragment + '"';
    document.getElementById('trackName').textContent = (q.song_title||'TRACK')+' — '+(q.song_artist||'UNKNOWN');
    document.getElementById('optA').textContent = q.option_a;
    document.getElementById('optB').textContent = q.option_b;
    document.getElementById('optC').textContent = q.option_c;
    document.getElementById('optD').textContent = q.option_d;
    document.getElementById('qCurrent').textContent = currentQ+1;

    document.querySelectorAll('.option-btn').forEach(b=>{
        b.classList.remove('correct','wrong'); b.disabled=false;
    });

    // Audio soal
    if (q.audio_path) {
        const newSrc = baseUrl + q.audio_path;
        if (gameAudio.getAttribute('data-src') !== newSrc) {
            gameAudio.src=newSrc;
            gameAudio.setAttribute('data-src',newSrc);
            gameAudio.load();
        }
        document.getElementById('audioContainer').style.display='block';
        document.getElementById('equalizer').style.display='flex';
        if (currentQ > 0) {
            setTimeout(()=>{ if(!isPlaying&&!answeredThisQ) startAudio(); }, 2000);
        }
    } else {
        document.getElementById('audioContainer').style.display='none';
        document.getElementById('equalizer').style.display='none';
    }

    startTimer();
}

/* ─── Timer ─── */
function startTimer() {
    timeLeft=timerSeconds; updateTimer();
    clearInterval(timerInterval);
    timerInterval=setInterval(()=>{
        timeLeft--;
        updateTimer();
        if (timeLeft<=0) {
            clearInterval(timerInterval);
            pauseAudio(); playSFX('timeout'); selectAnswer('');
        }
    },1000);
}
function updateTimer() {
    document.getElementById('timer').textContent='TIME: '+timeLeft+'s';
    const el=document.getElementById('timer');
    el.style.color = timeLeft<=5?'#ff0000' : timeLeft<=10?'#ffaa00' : 'var(--neon-pink)';
}

/* ─── Select Answer ─── */
function selectAnswer(key) {
    if (answeredThisQ) return;
    answeredThisQ=true;
    clearInterval(timerInterval);
    pauseAudio();

    const q=questions[currentQ], correct=q.correct_key;
    const isCorrect=(key!==''&&key===correct);

    document.querySelectorAll('.option-btn').forEach((b,i)=>{
        b.disabled=true;
        const k=['A','B','C','D'][i];
        if(k===correct)                    b.classList.add('correct');
        else if(k===key&&key!==correct)    b.classList.add('wrong');
    });

    const reveal   = document.getElementById('lyricsReveal');
    const cont     = document.getElementById('lyricsContinuation');
    const snipEl   = document.getElementById('lyricsSnippet');
    const fullEl   = document.getElementById('fullAudioPlayer');
    const fullPlay = document.getElementById('fullPlayBtn');

    if (isCorrect) {
        playSFX('correct'); showFeedback('correct');
        score += 100 + (timeLeft*10) + (currentQ*5);
        document.getElementById('scoreDisplay').textContent='SCORE: '+String(score).padStart(4,'0');
        createParticles();
        if (q.full_lyrics) {
            document.getElementById('lyricsFull').textContent=q.full_lyrics;
            document.getElementById('lyricsLabel').innerHTML='<i class="fas fa-check-circle"></i> CORRECT! FULL LYRICS';
            reveal.classList.add('show','correct');
        }
    } else {
        playSFX(key===''?'timeout':'wrong'); showFeedback('wrong');
        if (q.full_lyrics) {
            document.getElementById('lyricsFull').textContent=q.full_lyrics;
            document.getElementById('lyricsLabel').innerHTML='<i class="fas fa-times-circle"></i> WRONG! FULL LYRICS';
            reveal.classList.add('show','wrong');
        }
    }

    // Penggalan lanjutan
    const snipText = q.next_lyric_snippet || (q.full_lyrics ? (q.full_lyrics.split('\n').filter(l=>l.trim())[1]||'') : '');
    if (snipText) { snipEl.textContent=snipText; cont.style.display='block'; }

    // Full audio
    if (q.full_audio_path) {
        fullAudio.src=baseUrl+q.full_audio_path;
        fullAudio.volume=document.getElementById('fullVolumeSlider').value/100;
        fullEl.classList.add('show');
        reveal.classList.add('show'); // pastikan reveal terbuka
        // Auto-play full audio setelah 1.5 detik
        setTimeout(()=>{
            fullAudio.play().then(()=>{
                fullPlay.innerHTML='<i class="fas fa-pause"></i>';
            }).catch(()=>{});
        },1500);
    }

    setTimeout(()=>{ currentQ++; loadQuestion(); }, 4000);
}

/* ─── Audio Soal Controls ─── */
function startAudio() {
    gameAudio.volume=document.getElementById('volumeSlider').value/100;
    gameAudio.play().then(()=>{
        isPlaying=true;
        document.getElementById('playBtn').innerHTML='<i class="fas fa-pause"></i>';
        document.querySelectorAll('#equalizer .bar').forEach(b=>b.style.animationPlayState='running');
    }).catch(e=>console.log('Play failed:',e));
}
function togglePlay() { gameAudio.paused ? startAudio() : pauseAudio(); }
function pauseAudio() {
    gameAudio.pause(); isPlaying=false;
    document.getElementById('playBtn').innerHTML='<i class="fas fa-play"></i>';
    document.querySelectorAll('#equalizer .bar').forEach(b=>b.style.animationPlayState='paused');
}
function replayAudio() {
    gameAudio.currentTime=0;
    if (gameAudio.paused) startAudio();
    // Flash efek pada tombol replay
    const btn=document.getElementById('replayBtn');
    btn.style.transform='scale(1.3)';
    setTimeout(()=>btn.style.transform='',300);
}
function setVolume(v) { gameAudio.volume=v/100; }
function toggleLoop() {
    isLooping=!isLooping; gameAudio.loop=isLooping;
    const btn=document.getElementById('loopBtn');
    btn.classList.toggle('active',isLooping);
}
function seekAudio(e) {
    const r=e.currentTarget.getBoundingClientRect();
    if(gameAudio.duration) gameAudio.currentTime=((e.clientX-r.left)/r.width)*gameAudio.duration;
}
gameAudio.addEventListener('timeupdate',()=>{
    if(gameAudio.duration){
        const pct=(gameAudio.currentTime/gameAudio.duration)*100;
        document.getElementById('progressBar').style.width=pct+'%';
        document.getElementById('currentTime').textContent=fmt(gameAudio.currentTime);
        document.getElementById('duration').textContent=fmt(gameAudio.duration);
    }
});

/* ─── Full Audio Controls ─── */
function toggleFullAudio() {
    const btn=document.getElementById('fullPlayBtn');
    if(fullAudio.paused){
        fullAudio.volume=document.getElementById('fullVolumeSlider').value/100;
        fullAudio.play().then(()=>btn.innerHTML='<i class="fas fa-pause"></i>').catch(()=>{});
    } else {
        fullAudio.pause(); btn.innerHTML='<i class="fas fa-play"></i>';
    }
}
function replayFullAudio() {
    fullAudio.currentTime=0;
    fullAudio.volume=document.getElementById('fullVolumeSlider').value/100;
    fullAudio.play().then(()=>{
        document.getElementById('fullPlayBtn').innerHTML='<i class="fas fa-pause"></i>';
    }).catch(()=>{});
}
function setFullVolume(v) { fullAudio.volume=v/100; }
function seekFullAudio(e) {
    const r=e.currentTarget.getBoundingClientRect();
    if(fullAudio.duration) fullAudio.currentTime=((e.clientX-r.left)/r.width)*fullAudio.duration;
}
fullAudio.addEventListener('timeupdate',()=>{
    if(fullAudio.duration){
        const pct=(fullAudio.currentTime/fullAudio.duration)*100;
        document.getElementById('fullProgressBar').style.width=pct+'%';
        document.getElementById('fullCurrentTime').textContent=fmt(fullAudio.currentTime);
        document.getElementById('fullDuration').textContent=fmt(fullAudio.duration);
    }
});
fullAudio.addEventListener('ended',()=>{
    document.getElementById('fullPlayBtn').innerHTML='<i class="fas fa-play"></i>';
});

/* ─── Helpers ─── */
function fmt(s){ return Math.floor(s/60)+':'+String(Math.floor(s%60)).padStart(2,'0'); }

function createParticles(){
    const cols=['#ff2a6d','#05d9e8','#d300c5','#00ff41','#ffd700'];
    for(let i=0;i<20;i++){
        const p=document.createElement('div'); p.className='particle';
        p.style.left=Math.random()*window.innerWidth+'px';
        p.style.top=Math.random()*window.innerHeight+'px';
        const sz=Math.random()*10+5+'px'; p.style.width=p.style.height=sz;
        p.style.background=cols[Math.floor(Math.random()*cols.length)];
        p.style.setProperty('--tx',(Math.random()-.5)*200+'px');
        p.style.setProperty('--ty',(Math.random()-.5)*200+'px');
        document.body.appendChild(p);
        setTimeout(()=>p.remove(),1000);
    }
}

function endGame(){
    const acc=Math.round((score/(questions.length*200))*100)||0;
    const grade=score>=1000?'S':score>=800?'A':score>=500?'B':score>=300?'C':'D';
    window.location.href='gameover.php?score='+score+'&accuracy='+acc+'&grade='+grade+'&level='+levelId;
}

/* ─── Keyboard Shortcuts ─── */
document.addEventListener('keydown',e=>{
    if(e.key==='a'||e.key==='A') selectAnswer('A');
    if(e.key==='b'||e.key==='B') selectAnswer('B');
    if(e.key==='c'||e.key==='C') selectAnswer('C');
    if(e.key==='d'||e.key==='D') selectAnswer('D');
    if(e.key===' '){ e.preventDefault(); answeredThisQ ? toggleFullAudio() : togglePlay(); }
    if(e.key==='r'||e.key==='R'){ e.preventDefault(); answeredThisQ ? replayFullAudio() : replayAudio(); }
});

/* ─── Init ─── */
document.getElementById('qTotal').textContent=questions.length;
if(questions.length>0) loadQuestion();
else {
    document.getElementById('lyricText').textContent='NO QUESTIONS FOR THIS LEVEL!';
    document.getElementById('loadingScreen').classList.add('hidden');
}
</script>
</body>
</html>
