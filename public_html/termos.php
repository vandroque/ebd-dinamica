<?php
require __DIR__ . '/_app.php';
cabecalho('Termos de uso e privacidade');
?>
<article class="estudo">
  <div class="aviso aviso-aviso">Modelo inicial. Revise este texto (de preferência com um advogado) antes de abrir o portal ao público.</div>
  <h1>Termos de uso e privacidade</h1>
  <div class="est-corpo">
    <h2>Uso do conteúdo</h2>
    <p>Os estudos e slides do <?= e((string)cfg('site_nome')) ?> são produções próprias, destinados ao uso pessoal do assinante na preparação e na condução de aulas da Escola Bíblica Dominical. Não é permitido revender, redistribuir ou publicar os arquivos em outros sites.</p>
    <h2>Assinatura</h2>
    <?php if (pagamento_pix()): ?>
    <p>A assinatura é paga por Pix, sem renovação automática. Depois de conferido o pagamento, o acesso ao conteúdo exclusivo fica liberado pelo período pago, que aparece em Minha conta. Para continuar depois dessa data, basta fazer um novo Pix.</p>
    <?php else: ?>
    <p>A assinatura é mensal, cobrada de forma recorrente pelo Mercado Pago. Você pode cancelar a qualquer momento em Minha conta; o acesso ao conteúdo exclusivo é encerrado com o cancelamento.</p>
    <?php endif; ?>
    <h2>Dados pessoais (LGPD)</h2>
    <p>Coletamos nome, e-mail e senha (guardada de forma criptografada) para criar sua conta, além do registro de downloads. <?= pagamento_pix() ? 'Os comprovantes de Pix enviados pelo WhatsApp servem só para conferir o pagamento.' : 'Os dados de pagamento são tratados pelo Mercado Pago e não ficam armazenados neste site.' ?> Para pedir a exclusão da sua conta, escreva para <?= e((string)cfg('email_remetente')) ?>.</p>
  </div>
</article>
<?php rodape();
