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

  $pdo->exec("CREATE TABLE IF NOT EXISTS alocacao (
    estacao_id VARCHAR(20) PRIMARY KEY,
    mouse VARCHAR(50) UNIQUE,
    teclado VARCHAR(50) UNIQUE,
    fone VARCHAR(50) UNIQUE,
    monitor1 VARCHAR(50) UNIQUE,
    monitor2 VARCHAR(50) UNIQUE,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  )");

  $st = $pdo->prepare("SELECT estacao_id, mouse, teclado, fone, monitor1, monitor2 FROM alocacao ORDER BY estacao_id ASC");
  $st->execute();
  $rows = $st->fetchAll();

  echo json_encode(['ok'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'device_list: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
