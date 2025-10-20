<?php
if(!isset($pageTitle)){$pageTitle='';}
if(!isset($active)){$active='';}
$user = isset($_SESSION['user']) ? $_SESSION['user'] : '';
?>
<link rel="stylesheet" href="css/style.css">

<div class="overlay" id="overlay"></div>
<nav class="drawer" id="drawer" aria-label="Menu" aria-modal="true">
  <div class="drawer-header">
    <div class="drawer-title">Serviços</div>
  </div>
  <div class="drawer-body">
    <div class="navlist">
      <a class="navlink <?php echo $active==='stations'?'active':''; ?>" href="index.php">Controle de estações</a>
      <a class="navlink <?php echo $active==='equip'?'active':''; ?>" href="equipamentos.php">Controle de equipamentos</a>
    </div>
  </div>
</nav>

<header>
  <div class="header-inner">
    <div class="left">
      <button class="menu-btn" id="openDrawer" aria-controls="drawer" aria-expanded="false">☰</button>
      <div class="brand"><?php echo htmlspecialchars($pageTitle,ENT_QUOTES,'UTF-8'); ?></div>
    </div>
    <div class="right">
      <div class="profile">
        <button class="avatar-btn" id="profileBtn" aria-expanded="false" title="Perfil">
          <span class="icon-q">?</span>
        </button>
        <div class="dropdown" id="profileMenu">
          <div class="dropdown-head"><?php echo htmlspecialchars($user,ENT_QUOTES,'UTF-8'); ?></div>
          <div class="dropdown-actions">
            <form action="php/logout.php" method="post" style="margin:0">
              <button type="submit" class="btn btn-red">Sair</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<script src="js/menu.js"></script>
