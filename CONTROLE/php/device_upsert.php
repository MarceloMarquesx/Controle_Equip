<?php
require __DIR__.'/db.php';
login_required();
$pdo=db();

$est=trim($_POST['estacao_id']??'');
$mouse=strtoupper(trim($_POST['mouse']??''));
$teclado=strtoupper(trim($_POST['teclado']??''));
$fone=strtoupper(trim($_POST['fone']??''));
$monitor1=strtoupper(trim($_POST['monitor1']??''));
$monitor2=strtoupper(trim($_POST['monitor2']??''));

if($est===''){ err('Selecione a estação.',422); }

$rxM='/^M[0-9]{7}$/'; $rxT='/^T[0-9]{7}$/'; $rxF='/^F[0-9]{7}$/'; $rxD='/^D[0-9]{7}$/';
if($mouse!==''&&!preg_match($rxM,$mouse)) err('Mouse: use M + 7 números',422);
if($teclado!==''&&!preg_match($rxT,$teclado)) err('Teclado: use T + 7 números',422);
if($fone!==''&&!preg_match($rxF,$fone)) err('Fone: use F + 7 números',422);
if($monitor1!==''&&!preg_match($rxD,$monitor1)) err('Monitor 01: use D + 7 números',422);
if($monitor2!==''&&!preg_match($rxD,$monitor2)) err('Monitor 02: use D + 7 números',422);

if(pdo_driver()==='mysql'){
  $pdo->prepare('INSERT INTO alocacao(estacao_id) VALUES(?) ON DUPLICATE KEY UPDATE estacao_id=VALUES(estacao_id)')->execute([$est]);
}else{
  $pdo->prepare('INSERT OR IGNORE INTO alocacao(estacao_id) VALUES(?)')->execute([$est]);
}

$st=$pdo->prepare('SELECT mouse,teclado,fone,monitor1,monitor2 FROM alocacao WHERE estacao_id=?');
$st->execute([$est]);
$cur=$st->fetch(PDO::FETCH_ASSOC);
if(!$cur){ err('Estação não encontrada.',404); }

$nm = ($mouse    !=='') ? $mouse    : $cur['mouse'];
$nt = ($teclado  !=='') ? $teclado  : $cur['teclado'];
$nf = ($fone     !=='') ? $fone     : $cur['fone'];
$n1 = ($monitor1 !=='') ? $monitor1 : $cur['monitor1'];
$n2 = ($monitor2 !=='') ? $monitor2 : $cur['monitor2'];

if($n1!==null && $n2!==null && $n1===$n2) err('Os dois monitores devem ter IDs diferentes',422);

$conds=[]; $params=[];
if($mouse!=='' && $nm!==$cur['mouse'])   { $conds[]='mouse=?';    $params[]=$nm; }
if($teclado!=='' && $nt!==$cur['teclado']) { $conds[]='teclado=?'; $params[]=$nt; }
if($fone!=='' && $nf!==$cur['fone'])       { $conds[]='fone=?';    $params[]=$nf; }
if($monitor1!=='' && $n1!==$cur['monitor1']){ $conds[]='monitor1=?';$params[]=$n1; }
if($monitor2!=='' && $n2!==$cur['monitor2']){ $conds[]='monitor2=?';$params[]=$n2; }

if($conds){
  $sql='SELECT estacao_id FROM alocacao WHERE ('.implode(' OR ',$conds).') AND estacao_id<>? LIMIT 1';
  $params_chk=$params; $params_chk[]=$est;
  $chk=$pdo->prepare($sql); $chk->execute($params_chk);
  $hit=$chk->fetch(PDO::FETCH_ASSOC);
  if($hit){ err('Esse equipamento já está em uso na estação '.$hit['estacao_id'].'.',422); }
}

$upd=$pdo->prepare('UPDATE alocacao SET mouse=?,teclado=?,fone=?,monitor1=?,monitor2=?,updated_at=CURRENT_TIMESTAMP WHERE estacao_id=?');
$upd->execute([$nm,$nt,$nf,$n1,$n2,$est]);

$ids=[];
foreach([$nm,$nt,$nf,$n1,$n2] as $v){ if($v){ $ids[$v]=true; } }
if($ids){
  if(pdo_driver()==='mysql'){
    $ins=$pdo->prepare("INSERT INTO equipamentos(id,tipo,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE tipo=VALUES(tipo),status='Em uso',updated_at=CURRENT_TIMESTAMP");
  } else {
    $ins=$pdo->prepare("INSERT OR REPLACE INTO equipamentos(id,tipo,status,updated_at) VALUES(?,?,?,CURRENT_TIMESTAMP)");
  }
  foreach(array_keys($ids) as $idv){
    $tp=tipo_from_id($idv);
    if($tp!=='') $ins->execute([$idv,$tp,'Em uso']);
  }
}

$st2=$pdo->prepare('SELECT mouse,teclado,fone,monitor1,monitor2 FROM alocacao WHERE estacao_id=?');
$st2->execute([$est]);
$after=$st2->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok'=>true,'data'=>['estacao_id'=>$est,'after'=>$after]],JSON_UNESCAPED_UNICODE);
