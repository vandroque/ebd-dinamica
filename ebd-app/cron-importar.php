<?php
// Importação automática. Agende no cPanel > Cron Jobs (ex.: de hora em hora):
//   /usr/local/bin/php /home/SEU_USUARIO/ebd-app/cron-importar.php >/dev/null 2>&1
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/bootstrap.php';

$trava = fopen(rtrim((string)cfg('storage_dir'), '/') . '/importacao.lock', 'c');
if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) {
    exit(0); // outra importação em andamento
}
try {
    $rel = importar_conteudo();
    importacao_registrar(!$rel['erros'], implode(' | ', $rel['erros']));
    importacao_avisar($rel);
    echo json_encode($rel, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
} catch (Throwable $ex) {
    error_log('Importação: ' . $ex->getMessage());
    importacao_registrar(false, $ex->getMessage());
    fwrite(STDERR, 'Erro: ' . $ex->getMessage() . "\n");
    exit(1);
}
