<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function current_user(): ?array {
  if (empty($_SESSION['uid'])) return null;

  $st = db()->prepare("SELECT id, username, role FROM users WHERE id = ?");
  $st->execute([$_SESSION['uid']]);
  $u = $st->fetch();
  return $u ?: null;
}

function require_login(): array {
  $u = current_user();
  if (!$u) redirect_to('/');
  return $u;
}

function has_role(array $u, string $role): bool {
  $rank = ['unverified' => 0, 'uploader' => 1, 'admin' => 2];
  return ($rank[$u['role']] ?? 0) >= ($rank[$role] ?? 0);
}

function require_role(string $role): array {
  $u = require_login();
  if (!has_role($u, $role)) redirect_to('/');
  return $u;
}

function log_action(?int $actorId, ?int $targetId, string $action, array $meta = []): void {
  $st = db()->prepare("
    INSERT INTO admin_logs (actor_id, target_user_id, action, meta)
    VALUES (?, ?, ?, ?)
  ");
  $st->execute([
    $actorId,
    $targetId,
    $action,
    $meta ? json_encode($meta) : null
  ]);
}