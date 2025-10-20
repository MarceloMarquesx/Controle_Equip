<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: php/login.php'); exit; }
$pageTitle='Controle de estações';
$active='stations';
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
    <h1>Controle de estações</h1>
    <div class="form-grid">
      <label>Estação
        <select id="station">
          <?php
            $prefixes=['D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T'];
            foreach($prefixes as $p){
              for($i=1;$i<=111;$i++){
                $opt=$p.'-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
                echo '<option value="'.htmlspecialchars($opt,ENT_QUOTES,'UTF-8').'">'.$opt.'</option>';
              }
            }
          ?>
        </select>
      </label>
      <label>Mouse
        <input id="mouse" type="text" maxlength="8" placeholder="M1234567" autocomplete="off">
      </label>
      <label>Teclado
        <input id="teclado" type="text" maxlength="8" placeholder="T1234567" autocomplete="off">
      </label>
      <label>Fone
        <input id="fone" type="text" maxlength="8" placeholder="F1234567" autocomplete="off">
      </label>
      <label>Monitor 01
        <input id="monitor1" type="text" maxlength="8" placeholder="D1234567" autocomplete="off">
      </label>
      <label>Monitor 02
        <input id="monitor2" type="text" maxlength="8" placeholder="D1234567" autocomplete="off">
      </label>
      <div class="wide" style="display:flex;justify-content:flex-end;gap:10px">
        <button id="register" class="btn btn-green">Registrar</button>
      </div>
    </div>

    <div class="qrow" style="display:flex;gap:12px;flex-wrap:wrap">
      <div class="quickbox" style="flex:1;min-width:280px;max-width:420px">
        <input id="q-id" type="text" placeholder="Buscar por ID (ex: M1234567)" maxlength="20" autocomplete="off">
        <div id="q-results" class="q-pop"></div>
      </div>

      <div class="quickbox" style="flex:1;min-width:280px;max-width:420px">
        <input id="q-station" list="stations-list" placeholder="Buscar por Estação (ex: D-01)" autocomplete="off">
        <datalist id="stations-list">
          <?php
            foreach($prefixes as $p){
              for($i=1;$i<=111;$i++){
                $opt=$p.'-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
                echo '<option value="'.htmlspecialchars($opt,ENT_QUOTES,'UTF-8').'">';
              }
            }
          ?>
        </datalist>
      </div>
    </div>
  </section>

  <section class="card">
    <div class="table-wrap">
      <table class="table" id="grid">
        <thead>
          <tr>
            <th>Estação</th>
            <th>Mouse</th>
            <th>Teclado</th>
            <th>Fone</th>
            <th>Monitor 01</th>
            <th>Monitor 02</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <div class="res" id="res"></div>
  </section>
</main>

<script>
document.addEventListener('DOMContentLoaded',function(){
  var input=document.getElementById('q-station');
  var select=document.getElementById('station');
  if(input&&select){
    function apply(v){
      if(!v) return;
      var opt=[].slice.call(select.options).find(function(o){return o.value.toUpperCase()===v.toUpperCase()});
      if(opt){ select.value=opt.value; select.dispatchEvent(new Event('change')); }
    }
    input.addEventListener('change',function(){ apply(input.value.trim()); });
    input.addEventListener('keydown',function(e){ if(e.key==='Enter'){ apply(input.value.trim()); } });
  }
});
</script>
<script src="js/app.js"></script>
</body>
</html>
