<?php
declare(strict_types=1);

session_start();

const BASE_PATH = '/img';
const BASE_URL  = 'https://kills.pw';

// Uploads in /src/ (outside /img)
const UPLOAD_DIR = __DIR__ . '/../../src/';
const UPLOAD_URL_PATH = '/src/';

const MAX_SIZE = 8 * 1024 * 1024;

const ALLOWED = [
  'image/png'  => 'png',
  'image/jpeg' => 'jpg',
  'image/gif'  => 'gif',
  'image/webp' => 'webp',
];

const DB_HOST = '127.0.0.1';
const DB_NAME = 'db_name';
const DB_USER = 'db_username';
const DB_PASS = 'db_pass';

if (!is_dir(UPLOAD_DIR)) {
  @mkdir(UPLOAD_DIR, 0755, true);
}

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function json_out(array $data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data);
  exit;
}

function safe_join(string $base, string $file): string {
  return rtrim($base, '/\\') . DIRECTORY_SEPARATOR . ltrim($file, '/\\');
}

function path_url(string $path): string {
  $path = '/' . ltrim($path, '/');
  return (BASE_PATH !== '' ? BASE_PATH : '') . $path;
}

function redirect_to(string $path): void {
  header('Location: ' . path_url($path));
  exit;
}

function file_url(string $filename): string {
  // IMPORTANT: no BASE_PATH here, uploads are not inside /img
  return BASE_URL . UPLOAD_URL_PATH . rawurlencode($filename);
}

function random_invite_code(int $bytes = 9): string {
  // ~12 chars base32-ish; safe to type
  $raw = random_bytes($bytes);
  return rtrim(strtr(base64_encode($raw), '+/', 'AZ'), '=');
}

function invite_hash(string $code): string {
  return hash('sha256', 'INV1|' . $code);
}