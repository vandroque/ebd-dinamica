<?php
// Endereço para cadastrar no Mercado Pago (Webhooks, evento "Planos e assinaturas"):
// https://SEU-DOMINIO/webhook-mp.php
require __DIR__ . '/_app.php';

$corpo = json_decode((string)file_get_contents('php://input'), true) ?: [];
$tipo = (string)($corpo['type'] ?? ($_GET['type'] ?? ''));
$dataId = (string)($corpo['data']['id'] ?? ($_GET['data_id'] ?? ($_GET['data.id'] ?? '')));

$ok = 0;
$detalhe = '';
if ($dataId === '' || !preg_match('/^[A-Za-z0-9_-]{1,80}$/', $dataId)) {
    $detalhe = 'sem id';
} elseif (!mp_webhook_valido($dataId)) {
    $detalhe = 'assinatura invalida';
    http_response_code(401);
} elseif ($tipo === 'subscription_preapproval' || $tipo === 'preapproval') {
    try {
        $st = mp_sincronizar($dataId);
        $ok = 1;
        $detalhe = 'status ' . ($st ?? '-');
    } catch (Throwable $ex) {
        $detalhe = substr($ex->getMessage(), 0, 250);
        http_response_code(500);
    }
} else {
    $ok = 1;
    $detalhe = 'ignorado';
}
q('INSERT INTO webhook_log (tipo, dados_id, ok, detalhe) VALUES (?,?,?,?)', [substr($tipo, 0, 60), substr($dataId, 0, 80), $ok, $detalhe]);
if (http_response_code() === 200) {
    echo 'ok';
}
