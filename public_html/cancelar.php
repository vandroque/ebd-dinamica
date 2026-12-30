<?php
require __DIR__ . '/_app.php';

$u = exigir_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('conta.php');
}
csrf_verificar();
$a = assinatura_vigente((int)$u['id']);
if ($a && !assinatura_e_pix($a)) {
    try {
        mp_cancelar($a);
        flash('Assinatura cancelada.');
    } catch (Throwable $ex) {
        error_log('Cancelar: ' . $ex->getMessage());
        flash('Não foi possível cancelar agora. Tente de novo ou fale conosco.', 'erro');
    }
}
redirecionar('conta.php');
