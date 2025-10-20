<?php
session_start();
$cfg = require __DIR__.'/config.php';
if (!empty($_SESSION['user'])) { header('Location: ../index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['user'] ?? '');
  $p = trim($_POST['pass'] ?? '');
  if ($u === $cfg['auth_user'] && $p === $cfg['auth_pass']) {
    $_SESSION['user'] = $u;
    header('Location: ../index.php'); exit;
  } else {
    $err = 'Usuário ou senha inválidos';
  }
}
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar</title>
<style>
:root{--bg:#0f1418;--panel:#0b0f13;--line:#223040;--field:#0b1218;--text:#e6edf3}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);font-family:system-ui,Arial;display:grid;place-items:center;min-height:100dvh}
.card{width:100%;max-width:380px;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:22px}
h1{margin:0 0 16px 0;font-size:22px}
label{display:flex;flex-direction:column;gap:6px;margin-bottom:12px;font-size:13px;opacity:.85}
input{background:var(--field);color:var(--text);border:1px solid var(--line);border-radius:10px;padding:11px;font-size:14px}
.btn{width:100%;border:1px solid var(--line);background:#166534;border-color:#166534;color:#fff;border-radius:10px;padding:11px 14px;font-size:15px;cursor:pointer;transition:transform .05s ease,opacity .15s ease}
.btn:active{transform:scale(.97)}
.btn:hover{opacity:.92}
.err{margin-top:10px;color:#ffb4b4;min-height:18px}
.small{margin-top:10px;font-size:12px;opacity:.7;text-align:center}
</style>
</head>
<body>
  <form class="card" method="post" autocomplete="off">
    <h1>Entrar</h1>
    <label>Usuário
      <input name="user" required autofocus>
    </label>
    <label>Senha
      <input name="pass" type="password" required>
    </label>
    <button class="btn" type="submit">Entrar</button>
    <div class="err"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="small">Use suas credenciais para acessar</div>
  </form>
</body>
</html>
