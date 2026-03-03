<?php declare(strict_types=1); ?>
<style>
  :root { --bg:#0b0f14; --panel:#121826; --muted:#8aa0b6; --text:#e8eef7; --line:#223043; --accent:#3b82f6; --danger:#ef4444; }
  *{ box-sizing:border-box; }
  body{ margin:0; font:14px/1.4 system-ui, -apple-system, Segoe UI, Roboto, Arial; background:var(--bg); color:var(--text); }
  .wrap{ max-width:900px; margin:40px auto; padding:0 16px; }
  .card{ background:var(--panel); border:1px solid var(--line); border-radius:14px; padding:18px; }
  h1{ margin:0 0 12px; font-size:18px; }
  .muted{ color:var(--muted); }
  .row{ display:flex; gap:10px; flex-wrap:wrap; }
  input[type="text"], input[type="password"]{
    width:100%; padding:10px 12px; border-radius:10px; border:1px solid var(--line);
    background:#0f1522; color:var(--text);
  }
  button{
    padding:10px 12px; border-radius:10px; border:1px solid var(--line);
    background:#0f1522; color:var(--text); cursor:pointer;
  }
  button.primary{ background:var(--accent); border-color:transparent; color:#0b0f14; font-weight:600; }
  button.danger{ background:transparent; border-color:var(--danger); color:var(--danger); }
  button.small{ padding:6px 10px; border-radius:10px; }
  .drop{
    margin-top:12px; padding:18px; border:1px dashed #3a4d66; border-radius:14px;
    background:rgba(15,21,34,.5);
  }
  .drop.dragover{ border-color:var(--accent); box-shadow:0 0 0 3px rgba(59,130,246,.18) inset; }
  .status{ margin-top:12px; padding:10px 12px; border-radius:10px; border:1px solid var(--line); background:#0f1522; }
  .status.error{ border-color: rgba(239,68,68,.5); }
  .status.ok{ border-color: rgba(34,197,94,.5); }
  .linkbox{ display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:10px; }
  .linkbox input{ flex:1; min-width:260px; }
  .tiny{ font-size:12px; }
  .topbar{ display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px; }
  .kbd{ font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono"; padding:2px 6px; border:1px solid var(--line); border-radius:8px; background:#0f1522; }
  .grid{ margin-top:16px; display:grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap:12px; }
  .tile{ border:1px solid var(--line); border-radius:14px; background:#0f1522; padding:10px; }
  .thumb{ width:100%; aspect-ratio: 1 / 1; object-fit:cover; border-radius:10px; border:1px solid #1b2636; background:#0b0f14; }
  .meta{ margin-top:8px; display:flex; flex-direction:column; gap:6px; }
  .meta .file{ font-size:12px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .meta .actions{ display:flex; gap:8px; flex-wrap:wrap; }
  .pill{ padding:4px 8px; border-radius:999px; border:1px solid var(--line); background:#0f1522; color:var(--muted); font-size:12px; }
  a.linkbtn{ text-decoration:none; }
  /* ===== Admin Tables ===== */
.admin-section {
  margin-top: 28px;
}

.admin-title {
  font-size: 18px;
  margin-bottom: 14px;
  font-weight: 600;
}

.admin-table {
  width: 100%;
  border-collapse: collapse;
  border-radius: 14px;
  overflow: hidden;
  background: #0f1522;
  border: 1px solid var(--line);
}

.admin-table thead {
  background: #121a2b;
}

.admin-table th {
  text-align: left;
  padding: 14px 16px;
  font-weight: 600;
  font-size: 13px;
  color: var(--muted);
  letter-spacing: .3px;
  border-bottom: 1px solid var(--line);
}

.admin-table td {
  padding: 14px 16px;
  border-bottom: 1px solid #1b2636;
  vertical-align: middle;
}

.admin-table tr:hover {
  background: rgba(255,255,255,0.02);
}

/* Role badges */
.badge {
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .2px;
}

.badge-admin {
  background: rgba(239,68,68,0.15);
  color: #ef4444;
}

.badge-uploader {
  background: rgba(59,130,246,0.15);
  color: #3b82f6;
}

.badge-unverified {
  background: rgba(156,163,175,0.15);
  color: #9ca3af;
}

/* Action buttons */
.btn-group {
  display: flex;
  gap: 8px;
  align-items: center;
}

.btn-small {
  padding: 6px 10px;
  font-size: 12px;
  border-radius: 10px;
}

.btn-danger {
  border: 1px solid #ef4444;
  color: #ef4444;
  background: transparent;
}

.btn-danger:hover {
  background: rgba(239,68,68,0.1);
}

.btn-primary {
  background: var(--accent);
  color: #0b0f14;
  border: none;
}

/* Invite form layout */
.invite-form {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 18px;
}

.invite-form input {
  flex: 1;
  min-width: 160px;
}
</style>