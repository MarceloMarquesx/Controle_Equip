<?php
function get_headers_lower(){
  $h = function_exists('getallheaders') ? getallheaders() : [];
  $o = [];
  foreach($h as $k=>$v){ $o[strtolower($k)] = $v; }
  return $o;
}
function require_api_key(){
  $cfg = require __DIR__.'/../config.php';
  $key = $cfg['api_key'] ?? '';
  $h = get_headers_lower();
  $provided = $h['x-api-key'] ?? ($_GET['api_key'] ?? '');
  if(!$key || $provided !== $key){
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'error'=>'API key inválida']);
    exit;
  }
}
