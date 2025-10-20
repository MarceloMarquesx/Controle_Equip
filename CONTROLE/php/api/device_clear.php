<?php
require __DIR__.'/../db.php';
require __DIR__.'/_auth.php';
require_api_key();

$pdo = db();
$est = $_POST['estacao_id'] ?? '';

if ($est === '') {
  http_response_code(422);
  echo json_encode(['ok' => false, 'error' => 'Selecione a estação.']);
  exit;
}

$pdo->prepare('UPDATE alocacao SET mouse=NULL,teclado=NULL,fone=NULL,monitor1=NULL,monitor2=NULL,updated_at=CURRENT_TIMESTAMP WHERE estacao_id=?')->execute([$est]);

echo json_encode(['ok'=>true]);
