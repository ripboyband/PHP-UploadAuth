<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

$me = require_role('admin');

/* ================= ROLE UPDATE ================= */
if (isset($_POST['action']) && $_POST['action'] === 'set_role') {
  $uid  = (int)($_POST['uid'] ?? 0);
  
  $role = (string)($_POST['role'] ?? '');

  if (!in_array($role, ['unverified','uploader','admin'], true)) {
    $role = 'unverified';
  }

  if ($uid === (int)$me['id'] && $role !== 'admin') {
    $_SESSION['flash'] = 'You cannot remove your own admin role.';
    redirect_to('/admin');
  }

  db()->prepare("UPDATE users SET role = ? WHERE id = ?")
     ->execute([$role, $uid]);
  
  log_action($me['id'], $uid, 'role_changed', [
  'new_role' => $role
	]);

  $_SESSION['flash'] = 'Role updated.';
  redirect_to('/admin');
}

if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
  $uid = (int)($_POST['uid'] ?? 0);

  // prevent deleting self
  if ($uid === (int)$me['id']) {
    $_SESSION['flash'] = 'You cannot delete yourself.';
    redirect_to('/admin');
  }

  // fetch user (also used for meta)
  $roleCheck = db()->prepare("SELECT id, username, role FROM users WHERE id = ?");
  $roleCheck->execute([$uid]);
  $userRow = $roleCheck->fetch();

  if (!$userRow) {
    $_SESSION['flash'] = 'User not found.';
    redirect_to('/admin');
  }

  // prevent deleting another admin
  if ($userRow['role'] === 'admin') {
    $_SESSION['flash'] = 'You cannot delete another admin.';
    redirect_to('/admin');
  }

  // get files
  $st = db()->prepare("SELECT filename FROM uploads WHERE user_id = ?");
  $st->execute([$uid]);
  $files = $st->fetchAll();

  // LOG FIRST (before deletion so FK target_user_id is valid)
  log_action((int)$me['id'], (int)$uid, 'user_deleted', [
    'username' => (string)$userRow['username'],
    'upload_files' => count($files),
  ]);

  // delete files from disk
  foreach ($files as $f) {
    $path = UPLOAD_DIR . $f['filename'];
    if (is_file($path)) @unlink($path);
  }

  // delete uploads rows first (if you don't have ON DELETE CASCADE)
  db()->prepare("DELETE FROM uploads WHERE user_id = ?")->execute([$uid]);

  // delete user
  db()->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);

  $_SESSION['flash'] = 'User deleted.';
  redirect_to('/admin');
}

/* ================= REVOKE CODE ================= */
if (isset($_POST['action']) && $_POST['action'] === 'revoke_code') {
  $id = (int)($_POST['code_id'] ?? 0);
  db()->prepare("DELETE FROM invite_codes WHERE id = ?")->execute([$id]);
  $_SESSION['flash'] = 'Invite code revoked.';
  log_action($me['id'], null, 'invite_revoked', [
  'code_id' => $id
]);
  redirect_to('/admin');
}

/* ================= GENERATE CODE ================= */
if (isset($_POST['action']) && $_POST['action'] === 'gen_invite') {
  $maxUses = max(1, min(1000, (int)($_POST['max_uses'] ?? 1)));
  $days = trim((string)($_POST['expires_days'] ?? ''));
  $expiresAt = null;

  if ($days !== '' && ctype_digit($days)) {
    $expiresAt = date('Y-m-d H:i:s', time() + ((int)$days * 86400));
  }

  $note = trim((string)($_POST['note'] ?? '')) ?: null;

  $code = random_invite_code();
  $hash = invite_hash($code);

  db()->prepare("
    INSERT INTO invite_codes (code_hash, created_by, expires_at, max_uses, note)
    VALUES (?, ?, ?, ?, ?)
  ")->execute([$hash, $me['id'], $expiresAt, $maxUses, $note]);
	log_action($me['id'], null, 'invite_generated', [
  'max_uses' => $maxUses
]);
  $_SESSION['flash_invite'] = $code;
  redirect_to('/admin');
}

/* ================= USERS QUERY ================= */
$users = db()->query("
  SELECT
    u.id,
    u.username,
    u.role,
    u.created_at,
    COUNT(up.id) AS upload_count,
    CASE WHEN u.role = 'uploader' THEN 1 ELSE 0 END AS invited
  FROM users u
  LEFT JOIN uploads up ON up.user_id = u.id
  GROUP BY u.id
  ORDER BY u.id DESC
")->fetchAll();

/* ================= INVITE CODES ================= */
$codes = db()->query("
  SELECT 
    ic.id,
    ic.max_uses,
    ic.used_count,
    ic.expires_at,
    ic.created_at,
    ic.note,
    u.username AS created_by_username
  FROM invite_codes ic
  LEFT JOIN users u ON u.id = ic.created_by
  ORDER BY ic.id DESC
")->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$newCode = $_SESSION['flash_invite'] ?? null;
unset($_SESSION['flash_invite']);

function fmt(?string $d): string {
  return $d ? date('M d, Y H:i', strtotime($d)) : '-';
}

/* ====================== LOGGING ========================= */
$logs = db()->query("
  SELECT 
    l.*,
    a.username AS actor_name,
    t.username AS target_name
  FROM admin_logs l
  LEFT JOIN users a ON a.id = l.actor_id
  LEFT JOIN users t ON t.id = l.target_user_id
  ORDER BY l.id DESC
  LIMIT 200
")->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>kills.pw@admin</title>
<?php require __DIR__ . '/../style.php'; ?>
</head>

<body>
<div class="wrap">
    <!-- Logo centered ABOVE the card (no overlap) -->
  <div style="text-align:center; margin:0 0 18px;">
    <img
      src="<?= h(path_url('/logokills.png')) ?>"
      alt="logo"
      style="display:inline-block; max-width:120px; height:auto;"
    >
  </div>
<div class="card">

<h1>Admin Dashboard   <span style="font-size:14px; font-weight:400; color:var(--muted);">
    – logged in as @<?= h($me['username']) ?>
  </span></h1>

<?php if ($flash): ?>
<div class="status ok"><?= h($flash) ?></div>
<?php endif; ?>

<!-- USERS -->
<div class="admin-section">
<div class="admin-title">Users</div>

<table class="admin-table">
<thead>
<tr>
<th>ID</th>
<th>User</th>
<th>Role</th>
<th>Uploads</th>
<th>Invited</th>
<th>Created</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($users as $u): ?>
<tr>
<td><?= (int)$u['id'] ?></td>
  <td><span class="kbd">@<?= h($u['username']) ?></span></td>
<td>
<?php
$roleClass = match($u['role']) {
  'admin' => 'badge-admin',
  'uploader' => 'badge-uploader',
  default => 'badge-unverified'
};
?>
<span class="badge <?= $roleClass ?>">
<?= h($u['role']) ?>
</span>
</td>
<td><?= (int)$u['upload_count'] ?></td>
<td><?= $u['invited'] ? '✔' : '—' ?></td>
<td><?= h(fmt($u['created_at'])) ?></td>
<td>
<div class="btn-group">

<form method="post">
<input type="hidden" name="action" value="set_role">
<input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
<select name="role">
<?php foreach (['unverified','uploader','admin'] as $r): ?>
<option value="<?= $r ?>" <?= $u['role']===$r?'selected':'' ?>><?= $r ?></option>
<?php endforeach; ?>
</select>
<button class="btn-small btn-primary">Save</button>
</form>

<?php if ($u['role'] !== 'admin'): ?>
<form method="post" onsubmit="return confirm('Delete user?');">
  <input type="hidden" name="action" value="delete_user">
  <input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
  <button class="btn-small btn-danger">Delete</button>
</form>
<?php endif; ?>

</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<!-- INVITE CODES -->
<div class="admin-section">
<div class="admin-title">Invite Codes</div>

<?php if ($newCode): ?>
<div class="status ok">New code: <span class="kbd"><?= h($newCode) ?></span></div>
<?php endif; ?>

<form method="post" class="invite-form">
<input type="hidden" name="action" value="gen_invite">
<input type="text" name="note" placeholder="Note">
<input type="number" name="max_uses" value="1">
<input type="number" name="expires_days" placeholder="Days">
<button class="btn-small btn-primary">Generate</button>
</form>

<table class="admin-table">
<thead>
<tr>
<th>ID</th>
<th>Created By</th>
<th>Note</th>
<th>Uses</th>
<th>Expires</th>
<th>Created</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($codes as $c): ?>
<tr>
<td><?= (int)$c['id'] ?></td>
<td>
  <?php if (!empty($c['created_by_username'])): ?>
    <span class="pill">@<?= h($c['created_by_username']) ?></span>
  <?php else: ?>
    <span class="muted">Deleted</span>
  <?php endif; ?>
</td>
<td style="max-width:220px;">
  <span class="kbd">
  <?php if (!empty($c['note'])): ?>
    <span title="<?= h($c['note']) ?>">
      <?= h(mb_strimwidth($c['note'], 0, 40, '...')) ?>
    </span>
  <?php else: ?>
    <span class="muted">—</span>
  <?php endif; ?>
  </span>
</td>

<td><?= (int)$c['used_count'] ?> / <?= (int)$c['max_uses'] ?></td>
<td><?= h(fmt($c['expires_at'])) ?></td>
<td><?= h(fmt($c['created_at'])) ?></td>

<td>
<form method="post" onsubmit="return confirm('Revoke code?');">
<input type="hidden" name="action" value="revoke_code">
<input type="hidden" name="code_id" value="<?= (int)$c['id'] ?>">
<button class="btn-small btn-danger">Revoke</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<!--- LOGGING --->
 <div class="admin-section">
<div class="admin-title">Activity Logs</div>

<table class="admin-table">
<thead>
<tr>
<th>ID</th>
<th>Actor</th>
<th>Action</th>
<th>Target</th>
<th>Details</th>
<th>Time</th>
</tr>
</thead>
<tbody>
<?php foreach ($logs as $l): ?>
<tr>
<td><?= (int)$l['id'] ?></td>
<td><?= $l['actor_name'] ? '@'.h($l['actor_name']) : '-' ?></td>
<td><?= h($l['action']) ?></td>
<td><?= $l['target_name'] ? '@'.h($l['target_name']) : '-' ?></td>
<td class="muted tiny">
<?php
if ($l['meta']) {
  $m = json_decode($l['meta'], true);
  echo h(json_encode($m));
} else {
  echo '-';
}
?>
</td>
<td><?= h(fmt($l['created_at'])) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>
</body>
</html>