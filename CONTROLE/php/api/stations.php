<?php
require __DIR__.'/../db.php';
require __DIR__.'/_auth.php';
require_api_key();

$pdo = db();
$order = order_clause('id');
$rows = $pdo->query("SELECT id FROM estacao ORDER BY $order, id")->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true, 'data' => $rows]);
