<?php
/**
 * api/health.php — Health check endpoint para EasyPanel/Docker.
 * Verifica banco, última execução do bot, e estado básico.
 *
 * Retorna 200 se tudo OK, 503 se algo crítico está fora.
 * NÃO requer autenticação (é health check).
 */
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$checks = [];
$ok     = true;

// ── 1. Banco SQLite ─────────────────────────────────────────────────────────
try {
    $db    = getDB();
    $count = (int)$db->query('SELECT COUNT(*) FROM config')->fetchColumn();
    $checks['database'] = ['ok' => true, 'config_keys' => $count];
} catch (\Throwable $e) {
    $checks['database'] = ['ok' => false, 'error' => $e->getMessage()];
    $ok = false;
}

// ── 2. Última execução do bot ────────────────────────────────────────────────
$ultimo = getConfig('bot_ultimo_run');
if ($ultimo) {
    $segundos_atras = time() - strtotime($ultimo);
    $horas_atras    = round($segundos_atras / 3600, 1);
    $checks['bot_ultima_execucao'] = [
        'ok'             => true,
        'timestamp'      => $ultimo,
        'horas_atras'    => $horas_atras,
    ];
} else {
    $checks['bot_ultima_execucao'] = ['ok' => true, 'note' => 'bot ainda não executou'];
}

// ── 3. Lock file (detecta bot travado) ──────────────────────────────────────
$lock_path = __DIR__ . '/../storage/bot.lock';
if (file_exists($lock_path)) {
    $lock_age   = time() - filemtime($lock_path);
    $lock_pid   = (int)trim(@file_get_contents($lock_path) ?: '0');
    $checks['bot_lock'] = [
        'ativo'           => true,
        'pid'             => $lock_pid,
        'segundos_ativo'  => $lock_age,
        'aviso'           => $lock_age > 1800 ? 'Lock ativo há mais de 30min — bot pode estar travado' : null,
    ];
} else {
    $checks['bot_lock'] = ['ativo' => false];
}

// ── 4. Diretórios graváveis ─────────────────────────────────────────────────
foreach (['uploads', 'storage', 'database'] as $dir) {
    $path = __DIR__ . '/../' . $dir;
    $checks['dirs'][$dir] = [
        'existe'   => is_dir($path),
        'gravavel' => is_writable($path),
    ];
    if (!is_dir($path) || !is_writable($path)) $ok = false;
}

// ── 5. Configs essenciais ───────────────────────────────────────────────────
$checks['evolution_configurada'] = getConfig('evolution_url') !== '' && getConfig('evolution_apikey') !== '';

http_response_code($ok ? 200 : 503);
echo json_encode([
    'ok'     => $ok,
    'time'   => date('c'),
    'checks' => $checks,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
