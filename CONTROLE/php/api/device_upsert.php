<?php
require __DIR__.'/../db.php';
require __DIR__.'/_auth.php';
require_api_key();

$pdo = db();

$est = trim($_POST['estacao_id'] ?? '');
$mouse = strtoupper(trim($_POST['mouse'] ?? ''));
$teclado = strtoupper(trim($_POST['teclado'] ?? ''));
$fone = strtoupper(trim($_POST['fone'] ?? ''));
$monitor1 = strtoupper(trim($_POST['monitor1'] ?? ''));
$monitor2 = strtoupper(trim($_POST['monitor2'] ?? ''));

if ($est === '') {
  http_response_code(422);
  echo json_encode(['ok' => false, 'error' => 'Selecione a estação.']);
  exit;
}

$rxM='/^M[0-9]{7}$/'; $rxT='/^T[0-9]{7}$/'; $rxF='/^F[0-9]{7}$/'; $rxD='/^D[0-9]{7}$/';
if($mouse!==''&&!preg_match($rxM,$mouse)) die(json_encode(['ok'=>false,'error'=>'Mouse inválido']));
if($teclado!==''&&!preg_match($rxT,$teclado)) die(json_encode(['ok'=>false,'error'=>'Teclado inválido']));
if($fone!==''&&!preg_match($rxF,$fone)) die(json_encode(['ok'=>false,'error'=>'Fone inválido']));
if($monitor1!==''&&!preg_match($rxD,$monitor1)) die(json_encode(['ok'=>false,'error'=>'Monitor 01 inválido']));
if($monitor2!==''&&!preg_match($rxD,$monitor2)) die(json_encode(['ok'=>false,'error'=>'Monitor 02 inválido']));

if(pdo_driver()==='mysql'){
  $pdo->prepare('INSERT INTO alocacao(estacao_id) VALUES(?) ON DUPLICATE KEY UPDATE estacao_id=VALUES(estacao_id)')->execute([$est]);
} else {
  $pdo->prepare('INSERT OR IGNORE INTO alocacao(estacao_id) VALUES(?)')->execute([$est]);
}

$st=$pdo->prepare('SELECT mouse,teclado,fone,monitor1,monitor2 FROM alocacao WHERE estacao_id=?');
$st->execute([$est]);
$cur=$st->fetch(PDO::FETCH_ASSOC) ?: ['mouse'=>null,'teclado'=>null,'fone'=>null,'monitor1'=>null,'monitor2'=>null];

$nm = ($mouse    !=='') ? $mouse    : $cur['mouse'];
$nt = ($teclado  !=='') ? $teclado  : $cur['teclado'];
$nf = ($fone     !=='') ? $fone     : $cur['fone'];
$n1 = ($monitor1 !=='') ? $monitor1 : $cur['monitor1'];
$n2 = ($monitor2 !=='') ? $monitor2 : $cur['monitor2'];

if($n1!==null && $n2!==null && $n1===$n2) {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Os dois monitores devem ter IDs diferentes.']);
  exit;
}

$chk=$pdo->prepare('SELECT estacao_id FROM alocacao WHERE (mouse=? OR teclado=? OR fone=? OR monitor1=? OR monitor2=?) AND estacao_id<>? LIMIT 1');
$chk->execute([$mouse,$teclado,$fone,$monitor1,$monitor2,$est]);
$hit=$chk->fetch(PDO::FETCH_ASSOC);
if($hit){
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Esse equipamento já está em uso na estação '.$hit['estacao_id'].'.']);
  exit;
}

$upd=$pdo->prepare('UPDATE alocacao SET mouse=?,teclado=?,fone=?,monitor1=?,monitor2=?,updated_at=CURRENT_TIMESTAMP WHERE estacao_id=?');
$upd->execute([$nm,$nt,$nf,$n1,$n2,$est]);

echo json_encode(['ok'=>true]);
