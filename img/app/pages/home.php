<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

$login_error = null;
$register_error = null;

// login
if (isset($_POST['action']) && $_POST['action'] === 'login') {
  $u = trim($_POST['username'] ?? '');
  $p = (string)($_POST['password'] ?? '');

  $st = db()->prepare("SELECT id, password_hash FROM users WHERE username = ?");
  $st->execute([$u]);
  $row = $st->fetch();

  if ($row && password_verify($p, $row['password_hash'])) {
    $_SESSION['uid'] = (int)$row['id'];
    // DO NOT LOG REGISTRATION HERE
    redirect_to('/');
  } else {
    $login_error = 'Login failed.';
  }
}

// register
if (isset($_POST['action']) && $_POST['action'] === 'register') {
  $u = trim($_POST['username'] ?? '');
  $p = (string)($_POST['password'] ?? '');
  $invite = trim((string)($_POST['invite_code'] ?? ''));

  if (!preg_match('/^[a-zA-Z0-9_]{3,24}$/', $u)) {
    $register_error = 'Username must be 3-24 chars (letters, numbers, underscore).';
  } elseif (strlen($p) < 6) {
    $register_error = 'Password must be at least 6 characters.';
  } else {
    try {
      $hashPw = password_hash($p, PASSWORD_DEFAULT);

      if ($invite !== '') {
        $hash = invite_hash($invite);

        db()->beginTransaction();

        $st = db()->prepare("
          SELECT id, used_count, max_uses, expires_at
          FROM invite_codes
          WHERE code_hash = ?
          FOR UPDATE
        ");
        $st->execute([$hash]);
        $c = $st->fetch();

        if (!$c) {
          db()->rollBack();
          $register_error = 'Invalid invite code.';
        } else {
          $expired = !empty($c['expires_at']) && strtotime($c['expires_at']) < time();
          $full = ((int)$c['used_count'] >= (int)$c['max_uses']);

          if ($expired) {
            db()->rollBack();
            $register_error = 'Invite code expired.';
          } elseif ($full) {
            db()->rollBack();
            $register_error = 'Invite code already used.';
          } else {
            db()->prepare("UPDATE invite_codes SET used_count = used_count + 1 WHERE id = ?")
               ->execute([(int)$c['id']]);

            $role = 'uploader';

            db()->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)")
               ->execute([$u, $hashPw, $role]);

            $uid = (int)db()->lastInsertId();
            $_SESSION['uid'] = $uid;

            // LOG (registered via invite) - ONLY HERE
            log_action(null, $uid, 'user_registered', [
              'via_invite' => true,
              'invite_id'  => (int)$c['id'],
            ]);

            db()->commit();
            redirect_to('/');
          }
        }
      } else {
        db()->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'unverified')")
           ->execute([$u, $hashPw]);

        $uid = (int)db()->lastInsertId();
        $_SESSION['uid'] = $uid;

        // LOG (normal registration) - ONLY HERE
        log_action(null, $uid, 'user_registered', [
          'via_invite' => false,
        ]);

        redirect_to('/');
      }

    } catch (Throwable $e) {
      if (db()->inTransaction()) db()->rollBack();
      $register_error = 'Register failed (username may already exist).';
    }
  }
}

$me = current_user();
$uploads = [];

if ($me && has_role($me, 'uploader')) {
  $st = db()->prepare("
    SELECT id, filename, original_name, mime, size_bytes, created_at
    FROM uploads
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 200
  ");
  $st->execute([$me['id']]);
  $uploads = $st->fetchAll();
  foreach ($uploads as &$u) {
    $u['url'] = file_url($u['filename']);
  }
  unset($u);
}

// IMPORTANT: REMOVE THESE (they caused fake logs)
// log_action($_SESSION['uid'] ?? null, $_SESSION['uid'] ?? null, 'user_registered');
// log_action($_SESSION['uid'], $_SESSION['uid'], 'image_uploaded', ['filename' => $filename]);

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>kills.pw@imgupld</title>
  <?php require __DIR__ . '/../style.php'; ?>
</head>
<body>

<div class="wrap">

  <div style="text-align:center; margin:0 0 18px;">
    <img
      src="<?= h(path_url('/logokills.png')) ?>"
      alt="logo"
      style="display:inline-block; max-width:120px; height:auto;"
    >
  </div>

  <div class="card">

    <?php if ($me): ?>
      <div class="topbar" style="justify-content:flex-end;">
        <div style="display:flex; gap:10px; align-items:center;">
          <span class="pill">@<?= h($me['username']) ?> • <?= h($me['role']) ?></span>
          <?php if ($me['role'] === 'admin'): ?>
            <a class="linkbtn" href="<?= h(path_url('/admin')) ?>"><button type="button">Admin</button></a>
          <?php endif; ?>
          <a class="linkbtn" href="<?= h(path_url('/logout')) ?>"><button class="danger" type="button">Logout</button></a>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$me): ?>
      <h1>Login</h1>

      <?php if ($login_error): ?>
        <div class="status error"><?= h($login_error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="off" style="margin-bottom:14px;">
        <input type="hidden" name="action" value="login">
        <div class="row">
          <div style="flex:1; min-width:220px;">
            <input type="text" name="username" placeholder="Username" required>
          </div>
          <div style="flex:1; min-width:220px;">
            <input type="password" name="password" placeholder="Password" required>
          </div>
          <div><button class="primary" type="submit">Login</button></div>
        </div>
      </form>

      <?php if ($register_error): ?>
        <div class="status error"><?= h($register_error) ?></div>
      <?php endif; ?>

      <h1>Register</h1>

      <form method="post" autocomplete="off">
        <input type="hidden" name="action" value="register">
        <div class="row">
          <div style="flex:1; min-width:220px;">
            <input type="text" name="username" placeholder="New username" required>
          </div>
          <div style="flex:1; min-width:220px;">
            <input type="password" name="password" placeholder="New password" required>
          </div>
          <div style="flex:1; min-width:220px;">
            <input type="text" name="invite_code" placeholder="Invite code (optional)">
          </div>
          <div><button type="submit">Register</button></div>
        </div>
        <p class="muted tiny" style="margin:10px 0 0;">
          New accounts start as <span class="kbd">unverified</span> until an admin approves them.
        </p>
      </form>

    <?php elseif ($me['role'] === 'unverified'): ?>
      <h1>Account not verified</h1>
      <p class="muted">
        Your account exists, but an <b>admin must verify you</b> before you can upload.
      </p>
      <div class="status">
        Please contact an admin and ask them to set your role to <b>uploader</b>.
      </div>

    <?php else: ?>
      <p class="muted">
        Choose an image, or drag & drop it, or paste from clipboard
        (<span class="kbd">Ctrl</span> + <span class="kbd">V</span>).
      </p>

      <form id="uploadForm" method="post" enctype="multipart/form-data">
        <div class="row">
          <input id="fileInput" type="file" name="image" accept="image/*" required>
          <button class="primary" type="submit">Upload</button>
        </div>
      </form>

      <div id="dropZone" class="drop" tabindex="0">
        <div><strong>Drop image here</strong> or click this box and paste.</div>
        <div class="tiny muted">
          Accepted: PNG, JPG, GIF, WEBP • Max <?= (int)(MAX_SIZE/1024/1024) ?>MB
        </div>
      </div>

      <div id="status" class="status" style="display:none"></div>

      <div id="result" style="display:none">
        <div class="linkbox">
          <input id="urlOut" type="text" readonly>
          <button id="copyBtn" type="button">Copy link</button>
          <a id="openBtn" href="#" target="_blank" rel="noopener">
            <button type="button">Open</button>
          </a>
        </div>
      </div>

      <h2 style="margin:18px 0 8px; font-size:15px;">Your upload history</h2>
      <p class="muted tiny" style="margin-top:0;">Showing <?= count($uploads) ?> file(s) • newest first</p>

      <div class="grid" id="grid">
        <?php foreach ($uploads as $u): ?>
          <div class="tile" data-file="<?= h($u['filename']) ?>" data-url="<?= h($u['url']) ?>">
            <img class="thumb" src="<?= h($u['url']) ?>" alt="">
            <div class="meta">
              <div class="file" title="<?= h($u['original_name']) ?>"><?= h($u['filename']) ?></div>
              <div class="actions">
                <button class="small" type="button" onclick="copyText('<?= h($u['url']) ?>')">Copy link</button>
                <a href="<?= h($u['url']) ?>" target="_blank" rel="noopener"><button class="small" type="button">Open</button></a>
                <button class="small danger" type="button" onclick="deleteFile('<?= h($u['filename']) ?>', this)">Delete</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const form = document.getElementById('uploadForm');
        const statusBox = document.getElementById('status');
        const result = document.getElementById('result');
        const urlOut = document.getElementById('urlOut');
        const copyBtn = document.getElementById('copyBtn');
        const openBtn = document.getElementById('openBtn');

        const UPLOAD_ENDPOINT = <?= json_encode(path_url('/upload')) ?>;
        const DELETE_ENDPOINT = <?= json_encode(path_url('/delete')) ?>;

        function showStatus(msg, ok=true){
          statusBox.style.display = 'block';
          statusBox.classList.toggle('ok', ok);
          statusBox.classList.toggle('error', !ok);
          statusBox.textContent = msg;
        }

        function showResult(url){
          result.style.display = 'block';
          urlOut.value = url;
          openBtn.href = url;
        }

        async function uploadFile(file){
          if (!file) return;

          result.style.display = 'none';
          showStatus('Uploading...', true);

          const fd = new FormData();
          fd.append('image', file);

          const res = await fetch(UPLOAD_ENDPOINT, { method: 'POST', body: fd, credentials: 'same-origin' });
          let data;
          try { data = await res.json(); } catch { data = { ok:false, error:'Bad server response.' }; }

          if (!res.ok || !data.ok){
            showStatus(data.error || ('Upload failed (HTTP ' + res.status + ')'), false);
            return;
          }

          showStatus('Uploaded!', true);
          showResult(data.url);
          setTimeout(() => location.reload(), 600);
        }

        form.addEventListener('submit', (e) => {
          e.preventDefault();
          const file = fileInput.files && fileInput.files[0];
          uploadFile(file);
        });

        ['dragenter','dragover'].forEach(ev => {
          dropZone.addEventListener(ev, (e) => {
            e.preventDefault(); e.stopPropagation();
            dropZone.classList.add('dragover');
          });
        });
        ['dragleave','drop'].forEach(ev => {
          dropZone.addEventListener(ev, (e) => {
            e.preventDefault(); e.stopPropagation();
            dropZone.classList.remove('dragover');
          });
        });
        dropZone.addEventListener('drop', (e) => {
          const file = e.dataTransfer.files && e.dataTransfer.files[0];
          uploadFile(file);
        });

        function handlePaste(e){
          const items = (e.clipboardData || window.clipboardData)?.items;
          if (!items) return;
          for (const item of items) {
            if (item.type && item.type.startsWith('image/')) {
              const file = item.getAsFile();
              if (file) { uploadFile(file); e.preventDefault(); return; }
            }
          }
        }
        document.addEventListener('paste', handlePaste);
        dropZone.addEventListener('paste', handlePaste);
        dropZone.addEventListener('click', () => dropZone.focus());

        async function copyText(text){
          try {
            await navigator.clipboard.writeText(text);
            showStatus('Link copied to clipboard.', true);
          } catch {
            const tmp = document.createElement('textarea');
            tmp.value = text;
            document.body.appendChild(tmp);
            tmp.select();
            document.execCommand('copy');
            tmp.remove();
            showStatus('Link copied (fallback).', true);
          }
        }
        copyBtn?.addEventListener('click', () => copyText(urlOut.value));

        async function deleteFile(file, btnEl){
          if (!confirm('Delete ' + file + ' ?')) return;
          showStatus('Deleting...', true);

          const fd = new FormData();
          fd.append('file', file);

          const res = await fetch(DELETE_ENDPOINT, { method: 'POST', body: fd, credentials: 'same-origin' });
          let data;
          try { data = await res.json(); } catch { data = { ok:false, error:'Bad server response.' }; }

          if (!res.ok || !data.ok){
            showStatus(data.error || ('Delete failed (HTTP ' + res.status + ')'), false);
            return;
          }

          showStatus('Deleted.', true);
          const tile = btnEl.closest('.tile');
          if (tile) tile.remove();
        }
      </script>

    <?php endif; ?>
  </div>
</div>
</body>
</html>