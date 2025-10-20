<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
  $cfg = require __DIR__ . '/../config.php';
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

  $pdo->exec("CREATE TABLE IF NOT EXISTS alocacao (
    estacao_id VARCHAR(20) PRIMARY KEY,
    mouse VARCHAR(50) UNIQUE,
    teclado VARCHAR(50) UNIQUE,
    fone VARCHAR(50) UNIQUE,
    monitor1 VARCHAR(50) UNIQUE,
    monitor2 VARCHAR(50) UNIQUE,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  )");

  $q = isset($_POST['q']) ? trim($_POST['q']) : '';
  if ($q === '') {
    echo json_encode(['ok'=>true,'data'=>[]], JSON_UNESCAPED_UNICODE);
    exit;
  }
  $like = strtoupper($q) . '%';

  $sql = "
    SELECT e.id,
           e.tipo,
           e.status,
           DATE_FORMAT(e.updated_at,'%d/%m/%Y - %H:%i') AS updated_at,
           a.estacao_id
      FROM equipamentos e
 LEFT JOIN alocacao a
        ON a.mouse=e.id OR a.teclado=e.id OR a.fone=e.id OR a.monitor1=e.id OR a.monitor2=e.id
     WHERE UPPER(e.id) LIKE :q
  ORDER BY e.id
     LIMIT 30
  ";
  $st = $pdo->prepare($sql);
  $st->execute([':q'=>$like]);
  $rows = $st->fetchAll();

  echo json_encode(['ok'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'equipment_search: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
