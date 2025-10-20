<?php
session_start();

function err($m,$c=400){
  http_response_code($c);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>false,'error'=>$m],JSON_UNESCAPED_UNICODE);
  exit;
}
function ok($d=[]){
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>true,'data'=>$d],JSON_UNESCAPED_UNICODE);
  exit;
}
function login_required(){
  if(empty($_SESSION['user'])) err('Não autenticado',401);
}
function cfg(){ static $c=null; if(!$c) $c=require __DIR__.'/config.php'; return $c; }

function db(){
  static $pdo=null; if($pdo) return $pdo;
  $c = cfg();
  if ($c['db_mode'] === 'mysql') {
    try{
      $dsn='mysql:host='.$c['mysql']['host'].';dbname='.$c['mysql']['dbname'].';charset='.$c['mysql']['charset'];
      $pdo = new PDO($dsn,$c['mysql']['user'],$c['mysql']['pass'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
      ]);
    } catch (Throwable $e){
      err('Falha conexão MySQL: '.$e->getMessage(),500);
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS estacao(
      id VARCHAR(20) PRIMARY KEY
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS alocacao(
      estacao_id VARCHAR(20) PRIMARY KEY,
      mouse VARCHAR(50) UNIQUE,
      teclado VARCHAR(50) UNIQUE,
      fone VARCHAR(50) UNIQUE,
      monitor1 VARCHAR(50) UNIQUE,
      monitor2 VARCHAR(50) UNIQUE,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT fk_estacao FOREIGN KEY(estacao_id) REFERENCES estacao(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS equipamentos(
      id VARCHAR(50) PRIMARY KEY,
      tipo VARCHAR(20) NOT NULL,
      status VARCHAR(20) NOT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  } else {
    $path=__DIR__.'/data.sqlite';
    try{
      $pdo=new PDO('sqlite:'.$path);
      $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
      $pdo->exec('PRAGMA foreign_keys=ON');
    } catch (Throwable $e){
      err('Falha conexão SQLite: '.$e->getMessage(),500);
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS estacao(id TEXT PRIMARY KEY)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS alocacao(
      estacao_id TEXT PRIMARY KEY,
      mouse TEXT UNIQUE,
      teclado TEXT UNIQUE,
      fone TEXT UNIQUE,
      monitor1 TEXT UNIQUE,
      monitor2 TEXT UNIQUE,
      updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY(estacao_id) REFERENCES estacao(id) ON DELETE CASCADE
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS equipamentos(
      id TEXT PRIMARY KEY,
      tipo TEXT NOT NULL,
      status TEXT NOT NULL,
      updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    )');
  }
  seed_estacoes($pdo);
  migrate_equipment_from_alloc($pdo);
  return $pdo;
}

function pdo_driver(){
  $pdo=db(); return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
}

function order_clause($col){
  return pdo_driver()==='mysql'
    ? "SUBSTRING_INDEX($col,'-',1), CAST(SUBSTRING_INDEX($col,'-',-1) AS UNSIGNED)"
    : "CASE WHEN instr($col,'-')>0 THEN substr($col,1,instr($col,'-')-1) ELSE $col END,
       CASE WHEN instr($col,'-')>0 THEN CAST(substr($col,instr($col,'-')+1) AS INT) ELSE 0 END";
}

function seed_estacoes($pdo){
  $cnt=(int)$pdo->query('SELECT COUNT(*) FROM estacao')->fetchColumn();
  if($cnt>0) return;
  $arr=require __DIR__.'/stations.php';
  $st=$pdo->prepare('INSERT INTO estacao(id) VALUES(?)');
  foreach($arr as $id){
    $st->execute([$id]);
    if (pdo_driver()==='mysql') {
      $pdo->prepare('INSERT INTO alocacao(estacao_id) VALUES(?) ON DUPLICATE KEY UPDATE estacao_id=VALUES(estacao_id)')->execute([$id]);
    } else {
      $pdo->prepare('INSERT OR IGNORE INTO alocacao(estacao_id) VALUES(?)')->execute([$id]);
    }
  }
}

function tipo_from_id($id){
  $id=strtoupper((string)$id);
  if($id==='') return '';
  $c=$id[0];
  if($c==='M') return 'mouse';
  if($c==='T') return 'teclado';
  if($c==='F') return 'fone';
  if($c==='D') return 'monitor';
  return '';
}

function migrate_equipment_from_alloc($pdo){
  $rows=$pdo->query('SELECT mouse,teclado,fone,monitor1,monitor2 FROM alocacao')->fetchAll(PDO::FETCH_ASSOC);
  if(!$rows) return;
  if(pdo_driver()==='mysql'){
    $ins=$pdo->prepare("INSERT INTO equipamentos(id,tipo,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), tipo=VALUES(tipo)");
  } else {
    $ins=$pdo->prepare("INSERT OR REPLACE INTO equipamentos(id,tipo,status,updated_at) VALUES(?,?,?,CURRENT_TIMESTAMP)");
  }
  foreach($rows as $r){
    foreach(['mouse','teclado','fone','monitor1','monitor2'] as $k){
      $v=$r[$k]??null;
      if($v){
        $t=tipo_from_id($v);
        if($t!=='') $ins->execute([$v,$t,'Em uso']);
      }
    }
  }
}
