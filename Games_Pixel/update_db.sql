-- ============================================================
-- UPDATE DATABASE — Arcade Quiz
-- Jalankan di phpMyAdmin atau MySQL CLI
-- ============================================================

-- 1. Tambah kolom full_audio_path (jika belum ada)
ALTER TABLE questions
  ADD COLUMN IF NOT EXISTS full_audio_path VARCHAR(255) NULL DEFAULT NULL
  COMMENT 'Path file audio full/lanjutan, diputar setelah jawab';

-- 2. Tambah kolom full_lyrics (jika belum ada)
ALTER TABLE questions
  ADD COLUMN IF NOT EXISTS full_lyrics TEXT NULL DEFAULT NULL
  COMMENT 'Lirik lengkap, ditampilkan setelah jawab';

-- 3. Tambah kolom next_lyric_snippet (jika belum ada)
ALTER TABLE questions
  ADD COLUMN IF NOT EXISTS next_lyric_snippet TEXT NULL DEFAULT NULL
  COMMENT 'Penggalan highlight lanjutan, muncul di bawah lirik setelah jawab';

-- 4. Verifikasi struktur akhir
DESCRIBE questions;
