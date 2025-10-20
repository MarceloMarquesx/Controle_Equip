<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: php/login.php'); exit; }
$pageTitle='Controle de equipamentos';
$active='equip';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($pageTitle,ENT_QUOTES,'UTF-8'); ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__.'/php/partials/header.php'; ?>

<main class="container">
  <section class="card">
    <h1>Controle de equipamentos</h1>
    <div class="form-grid">
      <label>ID
        <input id="eq_id" type="text" maxlength="8" placeholder="M1234567" autocomplete="off">
      </label>
      <label>Status
        <select id="eq_status">
          <option>Novo</option>
          <option>Em uso</option>
          <option>Defeituoso</option>
          <option>Manutenção</option>
        </select>
      </label>
      <div class="wide" style="display:flex;justify-content:flex-end;gap:10px">
        <button id="eq_register" class="btn btn-green">Registrar</button>
      </div>
    </div>

    <div class="quickbox">
      <input id="q-id" type="text" placeholder="Buscar por ID (ex: M1234567)" maxlength="20" autocomplete="off">
      <div id="q-results" class="q-pop"></div>
    </div>
  </section>

  <section class="card">
    <div class="table-wrap">
      <table class="table" id="grid">
        <thead>
          <tr>
            <th>ID</th>
            <th>Tipo</th>
            <th>Status</th>
            <th>Atualizado</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <div class="res" id="res"></div>
  </section>
</main>

<script src="js/equip.js"></script>
</body>
</html>
