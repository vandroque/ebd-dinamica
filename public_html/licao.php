<?php
require __DIR__ . '/_app.php';

$slug = $_GET['s'] ?? '';
$l = is_string($slug) ? q1('SELECT * FROM licoes WHERE slug = ?', [$slug]) : null;
$visivel = $l && $l['status'] === 'publicado' && strtotime($l['publicar_em']) <= time();
if (!$l || (!$visivel && !e_admin())) {
    http_response_code(404);
    cabecalho('Lição não encontrada');
    echo '<h1 class="pag-tit">Lição não encontrada</h1><p><a href="licoes.php">Ver todas as lições</a></p>';
    rodape();
    exit;
}

$acesso = tem_acesso_completo();
$arquivos = q('SELECT id, tipo, nome_original, tamanho FROM arquivos WHERE licao_id = ? ORDER BY tipo', [$l['id']])->fetchAll();
$faixaRot = faixas()[$l['faixa']] ?? $l['faixa'];

cabecalho($l['titulo'], $l['faixa']);
?>
<article class="estudo">
  <?php if (!$visivel): ?><div class="aviso aviso-aviso">Prévia do administrador: esta lição ainda não está publicada.</div><?php endif; ?>
  <div class="est-meta">
    <span class="selo selo-<?= e($l['faixa']) ?>"><?= e($faixaRot) ?></span>
    <span>Lição <?= (int)$l['numero'] ?> · <?= e(trimestre_rotulo($l['trimestre'])) ?></span>
    <?php if ($l['data_aula']): ?><span>Aula de <?= e(data_br($l['data_aula'])) ?></span><?php endif; ?>
  </div>
  <h1><?= e($l['titulo']) ?></h1>
  <?php if ($l['texto_biblico']): ?><p class="est-texto">Texto bíblico: <strong><?= e($l['texto_biblico']) ?></strong></p><?php endif; ?>
  <p class="est-resumo"><?= e($l['resumo']) ?></p>

  <div class="est-corpo"><?= md($l['previa_md']) ?></div>

  <?php if ($acesso): ?>
    <div class="est-corpo est-completo"><?= md($l['conteudo_md']) ?></div>
    <?php if ($arquivos): ?>
      <div class="downloads">
        <h2>Materiais para baixar</h2>
        <?php foreach ($arquivos as $a): ?>
          <a class="btn btn-ouro" href="download.php?id=<?= (int)$a['id'] ?>">
            Baixar <?= $a['tipo'] === 'pptx' ? 'slides (PPTX)' : 'estudo (PDF)' ?>
            <small><?= number_format($a['tamanho'] / 1048576, 1, ',', '.') ?> MB</small>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="bloqueio">
      <h2>Continue o estudo como assinante</h2>
      <p>O estudo completo<?= $arquivos ? ' e o download dos slides em PPTX' : '' ?> desta lição estão disponíveis para assinantes.</p>
      <p><strong><?= e(moeda((float)cfg('assinatura.valor'))) ?> por mês</strong>, <?= pagamento_pix() ? 'pago por Pix, sem renovação automática' : 'cancele quando quiser' ?>.</p>
      <div class="botoes">
        <?php if (usuario_atual()): ?>
          <a class="btn btn-ouro btn-g" href="planos.php">Assinar agora</a>
        <?php else: ?>
          <a class="btn btn-ouro btn-g" href="cadastro.php">Criar conta e assinar</a>
          <a class="btn btn-linha btn-g" href="entrar.php">Já sou assinante</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
  <p class="voltar"><a href="licoes.php?faixa=<?= e($l['faixa']) ?>">← Mais lições para <?= e($faixaRot) ?></a></p>
</article>
<?php rodape();
