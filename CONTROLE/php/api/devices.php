<?php
require __DIR__.'/../db.php';
require __DIR__.'/_auth.php';
require_api_key();

$pdo = db();

$q = trim($_GET['q'] ?? '');
$station = trim($_GET['station'] ?? '');

$order = order_clause('e.id');

$params = [];
$where = [];

if ($station !== '') {
  $where[] = "e.id = ?";
  $params[] = $station;
}

if ($q !== '') {
  $qUp = strtoupper($q);
  $where[] = "(a.mouse LIKE ? OR a.teclado LIKE ? OR a.fone LIKE ? OR a.monitor1 LIKE ? OR a.monitor2 LIKE ?)";
  array_push($params, "%$qUp%", "%$qUp%", "%$qUp%", "%$qUp%", "%$qUp%");
}

$sql = "SELECT e.id AS estacao_id, a.mouse, a.teclado, a.fone, a.monitor1, a.monitor2
        FROM estacao e
        LEFT JOIN alocacao a ON a.estacao_id = e.id
        " . ($where ? "WHERE " . implode(" AND ", $where) : "") . "
        ORDER BY $order, e.id";

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true, 'data' => $rows]);
