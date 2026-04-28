<?php
/**
 * api/bot_stop.php - Para o bot em background usando o PID salvo em storage/bot.lock.
 */
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Metodo invalido'], 405);
}

$isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$lockFile  = __DIR__ . '/../storage/bot.lock';

function _botStopPidRunningWindows(int $pid): bool {
    exec('tasklist /FI "PID eq ' . $pid . '" /NH 2>NUL', $out);
    return !empty(array_filter($out, fn($line) => str_contains($line, (string)$pid)));
}

function _botStopPidRunningLinux(int $pid): bool {
    return file_exists("/proc/$pid");
}

function _botStopPidRunning(int $pid, bool $isWindows): bool {
    if ($pid <= 0) return false;
    return $isWindows ? _botStopPidRunningWindows($pid) : _botStopPidRunningLinux($pid);
}

if (!file_exists($lockFile)) {
    jsonResponse([
        'ok'      => true,
        'stopped' => false,
        'message' => 'Bot nao estava rodando.',
    ]);
}

$pid = (int)trim((string)@file_get_contents($lockFile));

if ($pid <= 0 || !_botStopPidRunning($pid, $isWindows)) {
    @unlink($lockFile);
    jsonResponse([
        'ok'      => true,
        'stopped' => false,
        'message' => 'Lock antigo removido. Bot nao estava rodando.',
    ]);
}

$code = 1;
if ($isWindows) {
    exec('taskkill /F /T /PID ' . $pid . ' 2>NUL', $out, $code);
} else {
    exec('kill -TERM ' . $pid . ' 2>/dev/null', $out, $code);
    usleep(500000);
    if (_botStopPidRunning($pid, false)) {
        exec('kill -KILL ' . $pid . ' 2>/dev/null', $out, $code);
    }
}

if (_botStopPidRunning($pid, $isWindows)) {
    jsonResponse([
        'ok'      => false,
        'stopped' => false,
        'error'   => 'Nao consegui parar o bot. PID ainda ativo: ' . $pid,
    ], 500);
}

@unlink($lockFile);

jsonResponse([
    'ok'      => true,
    'stopped' => true,
    'pid'     => $pid,
    'message' => 'Bot parado com sucesso.',
]);
