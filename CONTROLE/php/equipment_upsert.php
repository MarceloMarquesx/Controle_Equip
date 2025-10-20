<?php
require __DIR__.'/db.php';
header('Content-Type: application/json; charset=utf-8');

try{
  $pdo = db();

  $id = strtoupper(trim($_POST['id'] ?? ''));
  $status = trim($_POST['status'] ?? 'Novo');

  if(!preg_match('/^[MTFD][0-9]{7}$/',$id)){
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'ID inválido'],JSON_UNESCAPED_UNICODE);
    exit;
  }

  $stIn = $pdo->prepare("
    SELECT 1 FROM (
      SELECT mouse AS id FROM alocacao WHERE mouse=?
      UNION SELECT teclado FROM alocacao WHERE teclado=?
      UNION SELECT fone FROM alocacao WHERE fone=?
      UNION SELECT monitor1 FROM alocacao WHERE monitor1=?
      UNION SELECT monitor2 FROM alocacao WHERE monitor2=?
    ) t LIMIT 1
  ");
  $stIn->execute([$id,$id,$id,$id,$id]);
  $emUso = (bool)$stIn->fetchColumn();
  if($emUso) $status = 'Em uso';

  $tipo = tipo_from_id($id);
  if($tipo===''){
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'Tipo inválido'],JSON_UNESCAPED_UNICODE);
    exit;
  }

  if(pdo_driver()==='mysql'){
    $st = $pdo->prepare("INSERT INTO equipamentos(id,tipo,status) VALUES(?,?,?)
      ON DUPLICATE KEY UPDATE tipo=VALUES(tipo), status=VALUES(status)");
    $st->execute([$id,$tipo,$status]);
  }else{
    $st = $pdo->prepare("INSERT OR REPLACE INTO equipamentos(id,tipo,status,updated_at)
      VALUES(?,?,?,CURRENT_TIMESTAMP)");
    $st->execute([$id,$tipo,$status]);
  }

  echo json_encode(['ok'=>true],JSON_UNESCAPED_UNICODE);
}catch(Throwable $e){
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'equipment_upsert: '.$e->getMessage()],JSON_UNESCAPED_UNICODE);
}
