<?php
// Criador de Carrossel · reswe
// Recebe o pedido do navegador e chama a API da Anthropic com a chave guardada no servidor.
// A chave NUNCA vai para o navegador.

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function fail($status, $code, $msg) {
  http_response_code($status);
  echo json_encode(['code' => $code, 'error' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'method', 'Use POST.');

// Configuração: variáveis de ambiente (Docker/VPS) ou config.php (hospedagem comum)
$cfg = [];
$cfgFile = __DIR__ . '/config.php';
if (is_file($cfgFile)) $cfg = require $cfgFile;
foreach (['ANTHROPIC_API_KEY', 'APP_PASSWORD', 'MODEL', 'MAX_REQUESTS_PER_MINUTE'] as $k) {
  $v = getenv($k);
  if ($v !== false && $v !== '') $cfg[$k] = $v;
}

$apiKey   = $cfg['ANTHROPIC_API_KEY'] ?? '';
$appPass  = $cfg['APP_PASSWORD'] ?? '';
$model    = $cfg['MODEL'] ?? 'claude-sonnet-4-5';
$maxPerMin = (int)($cfg['MAX_REQUESTS_PER_MINUTE'] ?? 6);

// Senha de acesso
$sent = $_SERVER['HTTP_X_APP_PASS'] ?? '';
if ($appPass === '' || !hash_equals($appPass, $sent)) fail(401, 'unauthorized', 'Senha incorreta.');

$raw = file_get_contents('php://input');
if (strlen($raw) > 12 * 1024 * 1024) fail(413, 'too_large', 'Pedido grande demais.');
$in = json_decode($raw, true);
if (!is_array($in)) fail(400, 'bad_request', 'JSON inválido.');

if (!empty($in['ping'])) { echo json_encode(['ok' => true]); exit; }

if ($apiKey === '' || str_starts_with($apiKey, 'COLE_')) fail(500, 'no_key', 'Chave da API não configurada.');

// Limite simples por IP
$ip = preg_replace('/[^0-9a-f:.]/i', '', $_SERVER['REMOTE_ADDR'] ?? 'x');
$bucket = sys_get_temp_dir() . '/cc_rl_' . md5($ip);
$now = time();
$hits = array_filter(is_file($bucket) ? (json_decode(@file_get_contents($bucket), true) ?: []) : [], fn($t) => $t > $now - 60);
if (count($hits) >= $maxPerMin) fail(429, 'rate_limited', 'Muitas gerações seguidas.');
$hits[] = $now;
@file_put_contents($bucket, json_encode(array_values($hits)));

$prompt = (string)($in['prompt'] ?? '');
if ($prompt === '' || strlen($prompt) > 60000) fail(400, 'too_large', 'Texto vazio ou grande demais.');

$content = [];
foreach (array_slice((array)($in['images'] ?? []), 0, 5) as $b64) {
  if (!is_string($b64) || !preg_match('/^[A-Za-z0-9+\/=]+$/', $b64)) continue;
  $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => $b64]];
}
$content[] = ['type' => 'text', 'text' => $prompt];

$payload = json_encode([
  'model' => $model,
  'max_tokens' => 4096,
  'messages' => [['role' => 'user', 'content' => $content]],
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
  CURLOPT_POST => true,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 120,
  CURLOPT_HTTPHEADER => [
    'content-type: application/json',
    'x-api-key: ' . $apiKey,
    'anthropic-version: 2023-06-01',
  ],
  CURLOPT_POSTFIELDS => $payload,
]);
$res = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($res === false) fail(502, 'upstream_error', 'Falha ao falar com a IA: ' . $err);
$data = json_decode($res, true);
if ($status === 429) fail(429, 'rate_limited', 'Limite da API atingido.');
if ($status >= 400 || !is_array($data)) fail(502, 'upstream_error', $data['error']['message'] ?? 'Erro da IA.');

$text = '';
foreach ($data['content'] ?? [] as $block) {
  if (($block['type'] ?? '') === 'text') $text .= $block['text'];
}
echo json_encode(['text' => $text], JSON_UNESCAPED_UNICODE);
