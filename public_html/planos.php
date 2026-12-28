<?php
require __DIR__ . '/_app.php';

$u = usuario_atual();
$vigente = $u ? assinatura_vigente((int)$u['id']) : null;
$pix = pagamento_pix();

cabecalho('Assinatura', 'planos');
?>
<h1 class="pag-tit">Assinatura</h1>
<div class="plano">
  <h2><?= e((string)cfg('assinatura.nome')) ?></h2>
  <div class="preco"><?= e(moeda((float)cfg('assinatura.valor'))) ?><span>/mês</span></div>
  <p><?= e((string)cfg('assinatura.descricao')) ?></p>
  <ul class="lista-check">
    <li>Estudo completo de cada lição, toda semana</li>
    <li>Adultos, Jovens e Adolescentes</li>
    <li>Slides em PPTX editáveis para baixar</li>
    <li><?= $pix ? 'Pagamento por Pix, sem cartão e sem renovação automática' : 'Pagamento recorrente pelo Mercado Pago; cancele quando quiser' ?></li>
  </ul>
  <?php if ($vigente): ?>
    <p class="aviso aviso-ok">Sua assinatura está ativa<?= assinatura_e_pix($vigente) ? ' até ' . e(data_br($vigente['proximo_pagamento'])) : '' ?>.</p>
    <a class="btn btn-linha btn-g" href="conta.php">Ver minha conta</a>
  <?php elseif ($u && $pix && !pix_configurado()): ?>
    <div class="aviso aviso-aviso">O pagamento por Pix está sendo configurado. Volte em breve para assinar.</div>
  <?php elseif ($u && $pix):
      $msg = "Olá! Fiz o Pix da assinatura EBD Dinâmica.\nNome: {$u['nome']}\nE-mail do cadastro: {$u['email']}\nSegue o comprovante.";
      $wa = 'https://wa.me/' . pix_whatsapp() . '?text=' . rawurlencode($msg); ?>
    <div class="pix">
      <h3>Como assinar</h3>
      <ol>
        <li>Faça um Pix de <strong><?= e(moeda((float)cfg('assinatura.valor'))) ?></strong> para a chave abaixo.</li>
        <li>Envie o comprovante pelo WhatsApp, pelo botão verde.</li>
        <li>Assim que o pagamento for conferido, seu acesso é liberado nesta mesma conta (<?= e($u['email']) ?>).</li>
      </ol>
      <p class="pix-rot">Chave Pix (aleatória)</p>
      <div class="pix-chave">
        <code id="chave"><?= e(pix_chave()) ?></code>
        <button type="button" class="btn btn-linha" onclick="navigator.clipboard.writeText(document.getElementById('chave').textContent).then(()=>{this.textContent='Copiada!'})">Copiar chave</button>
      </div>
      <a class="btn btn-wa btn-g" href="<?= e($wa) ?>" target="_blank" rel="noopener">Enviar comprovante pelo WhatsApp</a>
      <p class="muted">Pagou para mais de um mês? Diga no WhatsApp: o acesso é liberado pelo período pago.</p>
    </div>
  <?php elseif ($u): ?>
    <form method="post" action="assinar.php"><?= csrf_campo() ?>
      <button class="btn btn-ouro btn-g">Assinar com Mercado Pago</button>
    </form>
    <?php if (mp_modo_teste()): ?><p class="muted">Modo de teste ativo: a assinatura é simulada, sem cobrança.</p><?php endif; ?>
  <?php else: ?>
    <a class="btn btn-ouro btn-g" href="cadastro.php">Criar conta para assinar</a>
    <p class="muted">Já tem conta? <a href="entrar.php">Entre aqui</a>.<?= $pix ? ' Depois de entrar, esta página mostra a chave Pix.' : '' ?></p>
  <?php endif; ?>
</div>
<?php rodape();
