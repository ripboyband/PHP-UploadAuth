<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_out(['ok' => false, 'error' => 'POST only.'], 405);
}

$me = require_role('uploader');

if (!isset($_FILES['image'])) {
  json_out(['ok' => false, 'error' => 'No file field received.'], 400);
}

$f = $_FILES['image'];

if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
  json_out(['ok' => false, 'error' => 'No file uploaded.'], 400);
}
if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
  json_out(['ok' => false, 'error' => 'Upload error code: ' . ($f['error'] ?? -1)], 400);
}
if (!isset($f['tmp_name']) || $f['tmp_name'] === '' || !file_exists($f['tmp_name'])) {
  json_out(['ok' => false, 'error' => 'Upload temp file missing.'], 400);
}
if (($f['size'] ?? 0) <= 0 || $f['size'] > MAX_SIZE) {
  json_out(['ok' => false, 'error' => 'File too large (max ' . (MAX_SIZE/1024/1024) . 'MB).'], 400);
}

// MIME detect
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $f['tmp_name']);
finfo_close($finfo);

if (!isset(ALLOWED[$mime])) {
  json_out(['ok' => false, 'error' => 'Invalid file type: ' . $mime], 400);
}

$ext  = ALLOWED[$mime];
$name = bin2hex(random_bytes(12)) . '.' . $ext;
$dest = safe_join(UPLOAD_DIR, $name);

if (!move_uploaded_file($f['tmp_name'], $dest)) {
  if (!@rename($f['tmp_name'], $dest) && !@copy($f['tmp_name'], $dest)) {
    json_out(['ok' => false, 'error' => 'Failed to save file.'], 500);
  }
}
@chmod($dest, 0644);

// DB log
$original = (string)($f['name'] ?? 'unknown');
$size = (int)($f['size'] ?? 0);

$st = db()->prepare("
  INSERT INTO uploads (user_id, filename, original_name, mime, size_bytes)
  VALUES (?, ?, ?, ?, ?)
");
$st->execute([(int)$me['id'], $name, $original, $mime, $size]);

log_action((int)$me['id'], (int)$me['id'], 'image_uploaded', [
  'filename' => $name,
  'original' => $original,
  'size'     => $size,
  'mime'     => $mime,
]);

json_out(['ok' => true, 'url' => file_url($name), 'file' => $name]);