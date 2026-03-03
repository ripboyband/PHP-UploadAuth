<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_out(['ok' => false, 'error' => 'POST only.'], 405);
}

$me = require_role('uploader');

$file = $_POST['file'] ?? '';
if (!preg_match('/^[a-f0-9]{24}\.(png|jpg|gif|webp)$/i', $file)) {
  json_out(['ok' => false, 'error' => 'Invalid filename.'], 400);
}

$st = db()->prepare("SELECT id, user_id FROM uploads WHERE filename = ? LIMIT 1");
$st->execute([$file]);
$row = $st->fetch();

if (!$row) {
  json_out(['ok' => false, 'error' => 'File not found in DB.'], 404);
}

if ((int)$row['user_id'] !== (int)$me['id'] && $me['role'] !== 'admin') {
  json_out(['ok' => false, 'error' => 'Not allowed.'], 403);
}

$path = safe_join(UPLOAD_DIR, $file);
if (is_file($path) && !@unlink($path)) {
  json_out(['ok' => false, 'error' => 'Failed to delete file from disk.'], 500);
}

$st = db()->prepare("DELETE FROM uploads WHERE id = ?");
$st->execute([(int)$row['id']]);

json_out(['ok' => true]);