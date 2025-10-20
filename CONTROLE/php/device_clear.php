<?php
require __DIR__.'/db.php';
$pdo=db();
$est=$_POST['estacao_id']??'';
if($est==='') err('Selecione a estação.',422);
$st=$pdo->prepare('UPDATE alocacao SET mouse=NULL,teclado=NULL,fone=NULL,monitor1=NULL,monitor2=NULL,updated_at=CURRENT_TIMESTAMP WHERE estacao_id=?');
$st->execute([$est]);
ok();
