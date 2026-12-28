<?php
require __DIR__ . '/_app.php';

$faixa = $_GET['faixa'] ?? '';
$faixa = is_string($faixa) && isset(faixas()[$faixa]) ? $faixa : '';
$pag = max(1, (int)($_GET['p'] ?? 1));
$porPagina = 12;

$onde = "status = 'publicado' AND publicar_em <= NOW()";
$par = [];
if ($faixa) {
    $onde .= ' AND faixa = ?';
    $par[] = $faixa;
}
$total = (int)q("SELECT COUNT(*) FROM licoes WHERE $onde", $par)->fetchColumn();
$offset = ($pag - 1) * $porPagina;
$lista = q("SELECT * FROM licoes WHERE $onde ORDER BY data_aula DESC, publicar_em DESC LIMIT $porPagina OFFSET $offset", $par)->fetchAll();

cabecalho($faixa ? 'Lições · ' . faixas()[$faixa] : 'Lições', $faixa);
?>
<h1 class="pag-tit"><?= $faixa ? 'Lições para ' . e(faixas()[$faixa]) : 'Todas as lições' ?></h1>
<div class="filtros">
  <a href="licoes.php" class="<?= $faixa === '' ? 'ativo' : '' ?>">Todas</a>
  <?php foreach (faixas() as $k => $rot): ?>
    <a href="licoes.php?faixa=<?= $k ?>" class="<?= $faixa === $k ? 'ativo' : '' ?>"><?= e($rot) ?></a>
  <?php endforeach; ?>
</div>
<?php if (!$lista): ?>
  <p class="muted">Nenhum estudo publicado aqui ainda.</p>
<?php else: ?>
  <div class="grade"><?php foreach ($lista as $l) echo cartao_licao($l); ?></div>
  <?php if ($total > $porPagina): ?>
    <div class="paginas">
      <?php for ($i = 1; $i <= (int)ceil($total / $porPagina); $i++): ?>
        <a class="<?= $i === $pag ? 'ativo' : '' ?>" href="licoes.php?<?= $faixa ? 'faixa=' . $faixa . '&' : '' ?>p=<?= $i ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php rodape();
