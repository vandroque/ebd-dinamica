<?php
require __DIR__ . '/_app.php';

$recentes = q("SELECT * FROM licoes WHERE status = 'publicado' AND publicar_em <= NOW()
               ORDER BY data_aula DESC, publicar_em DESC LIMIT 6")->fetchAll();
$porFaixa = [];
foreach (faixas() as $k => $rot) {
    $porFaixa[$k] = q1("SELECT * FROM licoes WHERE faixa = ? AND status = 'publicado' AND publicar_em <= NOW()
                        ORDER BY data_aula DESC, publicar_em DESC LIMIT 1", [$k]);
}

cabecalho('Início');
?>
<section class="hero">
  <div>
    <span class="rotulo">Portal de estudos</span>
    <h1>Prepare a aula da Escola Bíblica Dominical com estudos semanais</h1>
    <p class="lead">Toda semana, um estudo para Adultos, Jovens e Adolescentes, com o texto bíblico da lição, explicação, aplicação e perguntas para a classe. Assinantes leem o estudo completo e baixam os slides em PPTX, prontos para editar.</p>
    <div class="botoes">
      <a class="btn btn-ouro btn-g" href="planos.php">Conhecer a assinatura</a>
      <a class="btn btn-linha btn-g" href="licoes.php">Ver as lições</a>
    </div>
  </div>
  <div class="hero-cartoes">
    <?php foreach ($porFaixa as $k => $l): ?>
      <div class="mini">
        <span class="selo selo-<?= $k ?>"><?= e(faixas()[$k]) ?></span>
        <?php if ($l): ?>
          <a href="licao.php?s=<?= e($l['slug']) ?>"><strong>Lição <?= (int)$l['numero'] ?></strong> · <?= e($l['titulo']) ?></a>
        <?php else: ?>
          <span class="muted">Em breve</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section>
  <h2 class="sec">Estudos mais recentes</h2>
  <?php if (!$recentes): ?>
    <p class="muted">Os primeiros estudos serão publicados em breve.</p>
  <?php else: ?>
    <div class="grade"><?php foreach ($recentes as $l) echo cartao_licao($l); ?></div>
  <?php endif; ?>
</section>

<section class="faixa-beneficios">
  <div><h3>Estudo completo</h3><p>Explicação de cada tópico, contexto, termos originais quando ajudam, aplicação para a faixa etária e perguntas para a classe.</p></div>
  <div><h3>Slides em PPTX</h3><p>Apresentação editável de cada lição para abrir no PowerPoint, no Google Slides ou no LibreOffice.</p></div>
  <div><h3>Toda semana</h3><p>Publicação antes do domingo, para você preparar a aula com calma.</p></div>
</section>
<?php rodape();
