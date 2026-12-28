<?php
require __DIR__ . '/_app.php';

$u = exigir_login();

// Retorno do Mercado Pago: sincroniza a assinatura mais recente.
if (($_GET['retorno'] ?? '') === 'mp') {
    $ult = ultima_assinatura((int)$u['id']);
    $pid = $_GET['preapproval_id'] ?? ($ult['mp_preapproval_id'] ?? '');
    if (is_string($pid) && $pid !== '') {
        try {
            $dono = q1('SELECT usuario_id FROM assinaturas WHERE mp_preapproval_id = ?', [$pid]);
            if (!$dono || (int)$dono['usuario_id'] === (int)$u['id']) {
                mp_sincronizar($pid);
            }
        } catch (Throwable $ex) {
            error_log('Retorno MP: ' . $ex->getMessage());
        }
    }
}
if (($_GET['assinatura'] ?? '') === 'teste') {
    flash('Assinatura de teste ativada (modo de teste, sem cobrança).');
    redirecionar('conta.php');
}

$vig = assinatura_vigente((int)$u['id']);
$ult = $vig ?: ultima_assinatura((int)$u['id']);
if (!$vig && $ult && assinatura_e_pix($ult) && $ult['status'] === 'authorized') {
    $ult['status'] = 'expirada';
}
cabecalho('Minha conta');
?>
<h1 class="pag-tit">Minha conta</h1>
<div class="duas-col">
  <div class="cartao">
    <h2>Dados</h2>
    <p><strong><?= e($u['nome']) ?></strong><br><?= e($u['email']) ?></p>
    <form method="post" action="sair.php"><?= csrf_campo() ?><button class="btn btn-linha">Sair</button></form>
  </div>
  <div class="cartao">
    <h2>Assinatura</h2>
    <p>Situação: <strong class="st st-<?= e($ult['status'] ?? 'nenhuma') ?>"><?= e(status_rotulo($ult['status'] ?? null)) ?></strong></p>
    <?php if ($vig && assinatura_e_pix($vig)): ?>
      <p>Acesso liberado até <strong><?= e(data_br($vig['proximo_pagamento'])) ?></strong>. Para renovar, faça um novo Pix antes dessa data.</p>
      <p><a class="btn btn-ouro" href="licoes.php">Ir para as lições</a> <a class="btn btn-linha" href="planos.php">Renovar</a></p>
    <?php elseif ($vig): ?>
      <p><?= e(moeda((float)$vig['valor'])) ?> por mês<?= $vig['proximo_pagamento'] ? ' · próxima cobrança em ' . e(data_br($vig['proximo_pagamento'])) : '' ?></p>
      <p><a class="btn btn-ouro" href="licoes.php">Ir para as lições</a></p>
      <form method="post" action="cancelar.php" onsubmit="return confirm('Cancelar a assinatura? O acesso ao estudo completo e aos downloads será encerrado.');">
        <?= csrf_campo() ?><button class="btn btn-linha">Cancelar assinatura</button>
      </form>
    <?php elseif (($ult['status'] ?? '') === 'pendente' || ($ult['status'] ?? '') === 'pending'): ?>
      <p>Estamos aguardando a confirmação do Mercado Pago. Isso costuma levar alguns minutos.</p>
      <p><a class="btn btn-linha" href="conta.php?retorno=mp">Atualizar situação</a></p>
    <?php else: ?>
      <p><?= ($ult && assinatura_e_pix($ult)) ? 'Seu período de acesso terminou. Renove para continuar.' : 'Assine para ler o estudo completo e baixar os slides.' ?></p>
      <p><a class="btn btn-ouro" href="planos.php">Assinar</a></p>
    <?php endif; ?>
  </div>
</div>
<?php rodape();
