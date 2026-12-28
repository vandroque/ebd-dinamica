<?php
require __DIR__ . '/_app.php';
$pix = pagamento_pix();
$valor = moeda((float)cfg('assinatura.valor'));
cabecalho('Perguntas frequentes');
?>
<article class="estudo">
  <h1>Perguntas frequentes</h1>
  <div class="est-corpo">
    <h2>O que é o <?= e((string)cfg('site_nome')) ?>?</h2>
    <p>Um portal com estudos semanais para quem dá aula na Escola Bíblica Dominical, separados por classe: Adultos, Jovens e Adolescentes. Cada estudo traz o texto bíblico da lição, explicação, aplicação e perguntas para a classe.</p>

    <h2>Os estudos copiam a revista?</h2>
    <p>Não. Os estudos são produção própria, feitos a partir do texto bíblico de cada lição, para ajudar o professor a se preparar.</p>

    <h2>O que eu consigo ver sem assinar?</h2>
    <p>Qualquer pessoa lê a prévia de cada estudo. O estudo completo e o download dos slides em PPTX são para assinantes.</p>

    <h2>Quanto custa e como pago?</h2>
    <?php if ($pix): ?>
      <p><?= e($valor) ?> por mês, pago por Pix. Crie sua conta, abra a página <a href="planos.php">Assinatura</a> para ver a chave Pix e envie o comprovante pelo WhatsApp. Assim que o pagamento é conferido, o acesso é liberado na sua conta.</p>
    <?php else: ?>
      <p><?= e($valor) ?> por mês, cobrado pelo Mercado Pago. Você assina pela página <a href="planos.php">Assinatura</a> e cancela quando quiser em Minha conta.</p>
    <?php endif; ?>

    <h2>A assinatura renova sozinha?</h2>
    <p><?= $pix
        ? 'Não. O acesso vale pelo período pago, e a data aparece em Minha conta. Para continuar, faça um novo Pix antes dessa data.'
        : 'Sim, todo mês pelo Mercado Pago, até você cancelar em Minha conta.' ?></p>

    <h2>Quando sai o estudo da semana?</h2>
    <p>Os estudos são publicados antes do domingo da aula, para dar tempo de preparar com calma.</p>

    <h2>Em que programa abro os slides?</h2>
    <p>O arquivo PPTX abre no PowerPoint, no Google Slides e no LibreOffice, e pode ser editado.</p>

    <h2>Esqueci a senha. E agora?</h2>
    <p>Use <a href="recuperar.php">Esqueci minha senha</a> na página de entrada. Você recebe um link por e-mail para criar uma nova.</p>
  </div>
</article>
<?php rodape();
