<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
  $cfg = require __DIR__ . '/config.php';
  if (($cfg['db_mode'] ?? 'mysql') !== 'mysql') throw new Exception('Modo de banco inválido');
  $h = $cfg['mysql']['host'] ?? '127.0.0.1';
  $p = (int)($cfg['mysql']['port'] ?? 3306);
  $db = $cfg['mysql']['database'] ?? 'controle_equip';
  $u = $cfg['mysql']['user'] ?? 'root';
  $pw = $cfg['mysql']['pass'] ?? '';
  $cs = $cfg['mysql']['charset'] ?? 'utf8mb4';

  $pdo = new PDO("mysql:host={$h};port={$p};dbname={$db};charset={$cs}", $u, $pw, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  $pdo->exec("CREATE TABLE IF NOT EXISTS estacao (id VARCHAR(20) PRIMARY KEY)");
  $st = $pdo->prepare("SELECT id FROM estacao ORDER BY id ASC");
  $st->execute();
  $rows = $st->fetchAll();

  if (!$rows) {
    $ins = $pdo->prepare("INSERT IGNORE INTO estacao (id) VALUES (:id)");
    $prefixes = ['D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T'];
    foreach ($prefixes as $pr) {
      for ($i=1; $i<=111; $i++) {
        $id = $pr . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $ins->execute([':id'=>$id]);
      }
    }
    $st->execute();
    $rows = $st->fetchAll();
  }

  echo json_encode(['ok'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'station_list: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
