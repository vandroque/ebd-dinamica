<?php
declare(strict_types=1);

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Configuração ausente: copie ebd-app/config.exemplo.php para ebd-app/config.php e preencha.');
}
$GLOBALS['CFG'] = require __DIR__ . '/config.php';

date_default_timezone_set('America/Sao_Paulo');
error_reporting(E_ALL);
ini_set('display_errors', cfg('debug') ? '1' : '0');
ini_set('log_errors', '1');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('ebd_sessao');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => $https,
    'httponly' => true, 'samesite' => 'Lax',
]);
if (PHP_SAPI !== 'cli') {
    session_start();
}

require __DIR__ . '/util.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/markdown.php';
require __DIR__ . '/mercadopago.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/importador.php';

function cfg(string $chave, $padrao = null)
{
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $chave) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) {
            return $padrao;
        }
        $v = $v[$p];
    }
    return $v;
}
