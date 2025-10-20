<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
  $cfg = require __DIR__ . '/config.php';
  $mode = $cfg['db_mode'] ?? 'mysql';
  if ($mode !== 'mysql') throw new Exception('Modo de banco inválido');

  $h  = $cfg['mysql']['host'] ?? '127.0.0.1';
  $pt = (int)($cfg['mysql']['port'] ?? 3306);
  $db = $cfg['mysql']['database'] ?? 'controle_equip';
  $u  = $cfg['mysql']['user'] ?? 'root';
  $pw = $cfg['mysql']['pass'] ?? '';
  $cs = $cfg['mysql']['charset'] ?? 'utf8mb4';

  $pdo = new PDO("mysql:host={$h};port={$pt};dbname={$db};charset={$cs}", $u, $pw, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  $pdo->exec("CREATE TABLE IF NOT EXISTS equipamentos (
    id VARCHAR(50) PRIMARY KEY,
    tipo VARCHAR(20) NOT NULL,
    status VARCHAR(20) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  )");

  $st = $pdo->prepare("SELECT id, tipo, status, updated_at FROM equipamentos ORDER BY updated_at DESC, id ASC");
  $st->execute();
  $rows = $st->fetchAll();

  echo json_encode(['ok'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'equipment_list: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
