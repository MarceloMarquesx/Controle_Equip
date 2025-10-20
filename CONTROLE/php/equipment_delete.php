<?php
require __DIR__.'/db.php';
header('Content-Type: application/json; charset=utf-8');

try{
  $pdo = db();
  $id = strtoupper(trim($_POST['id'] ?? ''));

  if(!preg_match('/^[MTFD][0-9]{7}$/',$id)){
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'ID inválido'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  // Bloquear exclusão se estiver em uso em alguma estação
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
  if($emUso){
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'Não é possível excluir: equipamento está em uso numa estação'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $st = $pdo->prepare("DELETE FROM equipamentos WHERE id=?");
  $st->execute([$id]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
}catch(Throwable $e){
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'equipment_delete: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
