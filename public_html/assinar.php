<?php
require __DIR__ . '/_app.php';

$u = exigir_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('planos.php');
}
csrf_verificar();
if (pagamento_pix()) {
    redirecionar('planos.php');
}
if (assinatura_vigente((int)$u['id'])) {
    redirecionar('conta.php');
}
try {
    $destino = mp_criar_assinatura($u);
    header('Location: ' . $destino);
    exit;
} catch (Throwable $ex) {
    error_log('Assinar: ' . $ex->getMessage());
    flash('Não foi possível iniciar a assinatura agora. Tente novamente em alguns minutos.', 'erro');
    redirecionar('planos.php');
}
