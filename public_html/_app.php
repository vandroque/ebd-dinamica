<?php
// Localiza a pasta do código interno (fora do public_html).
// Aceita os nomes "ebd-app" ou "portal", ao lado do public_html,
// e funciona com as páginas na raiz do site ou numa subpasta.
$EBD_APP = null;
foreach ([dirname(__DIR__), dirname(__DIR__, 2)] as $base) {
    foreach (['ebd-app', 'portal'] as $nome) {
        if (is_file("$base/$nome/bootstrap.php")) {
            $EBD_APP = "$base/$nome";
            break 2;
        }
    }
}
if ($EBD_APP === null) {
    http_response_code(500);
    exit('Pasta do código interno (ebd-app ou portal) não encontrada ao lado do public_html.');
}

// Caminho público das páginas do portal: "" na raiz do site, "/portal" numa subpasta.
// Com isso os endereços e redirecionamentos funcionam nos dois casos,
// mesmo que o base_url do config.php esteja sem a subpasta.
$ebdRaizDoc = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
$ebdAqui = realpath(__DIR__);
$ebdPrefixo = null;
if ($ebdRaizDoc && $ebdAqui && str_starts_with($ebdAqui . '/', rtrim($ebdRaizDoc, '/') . '/')) {
    $ebdPrefixo = rtrim(str_replace('\\', '/', substr($ebdAqui, strlen(rtrim($ebdRaizDoc, '/')))), '/');
}
define('EBD_PREFIXO_WEB', $ebdPrefixo);
unset($ebdRaizDoc, $ebdAqui, $ebdPrefixo);

require $EBD_APP . '/bootstrap.php';
