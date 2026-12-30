<?php
require __DIR__ . '/../_app.php';
exigir_admin();

$faixa = $_GET['faixa'] ?? '';
$faixa = is_string($faixa) && isset(faixas()[$faixa]) ? $faixa : '';
$situacao = ($_GET['situacao'] ?? '') === 'rascunho' ? 'rascunho' : '';
$onde = []; $par = [];
if ($faixa) { $onde[] = 'faixa = ?'; $par[] = $faixa; }
if ($situacao) { $onde[] = "status = 'rascunho'"; }
$lista = q('SELECT * FROM licoes' . ($onde ? ' WHERE ' . implode(' AND ', $onde) : '') . ' ORDER BY trimestre DESC, numero DESC, faixa', $par)->fetchAll();
$arqs = [];
foreach (q('SELECT licao_id, GROUP_CONCAT(tipo) t FROM arquivos GROUP BY licao_id')->fetchAll() as $r) {
    $arqs[$r['licao_id']] = strtoupper($r['t']);
}
cabecalho('Lições', 'licoes', true);
?>
<h1 class="pag-tit">Lições</h1>
<p><a class="btn btn-ouro" href="licao.php">+ Nova lição</a></p>
<div class="filtros">
  <a href="licoes.php" class="<?= $faixa === '' && !$situacao ? 'ativo' : '' ?>">Todas</a>
  <a href="licoes.php?situacao=rascunho" class="<?= $situacao ? 'ativo' : '' ?>">Aguardando revisão</a>
  <?php foreach (faixas() as $k => $rot): ?><a href="licoes.php?faixa=<?= $k ?>" class="<?= $faixa === $k ? 'ativo' : '' ?>"><?= e($rot) ?></a><?php endforeach; ?>
</div>
<table class="tabela">
  <tr><th>Trimestre</th><th>Nº</th><th>Título</th><th>Faixa</th><th>Aula</th><th>Arquivos</th><th>Situação</th><th></th></tr>
  <?php foreach ($lista as $l): ?>
  <tr>
    <td><?= e($l['trimestre']) ?></td>
    <td><?= (int)$l['numero'] ?></td>
    <td><?= e($l['titulo']) ?></td>
    <td><?= e(faixas()[$l['faixa']]) ?></td>
    <td><?= e($l['data_aula'] ? date('d/m/Y', strtotime($l['data_aula'])) : '') ?></td>
    <td><?= e($arqs[$l['id']] ?? '') ?></td>
    <td><?php
      if ($l['status'] === 'rascunho') echo '<span class="st st-rascunho">Rascunho</span>';
      elseif (strtotime($l['publicar_em']) > time()) echo '<span class="st st-pendente">Agendada</span>';
      else echo '<span class="st st-authorized">Publicada</span>'; ?></td>
    <td class="acoes-linha"><a href="licao.php?id=<?= (int)$l['id'] ?>">Editar</a> · <a href="../licao.php?s=<?= e($l['slug']) ?>" target="_blank">Ver</a>
      <form method="post" action="acao.php"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
      <?php if ($l['status'] === 'rascunho'): ?>
        <button class="btn btn-ouro btn-p" name="acao" value="aprovar_agendada" title="Publica no sábado 8h antes da aula (ou na data já definida)">Aprovar e agendar</button>
        <button class="btn btn-linha btn-p" name="acao" value="publicar_agora" onclick="return confirm('Publicar agora?')">Publicar agora</button>
      <?php else: ?>
        <button class="link-perigo" name="acao" value="voltar_rascunho">voltar a rascunho</button>
      <?php endif; ?>
      </form></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="8" class="muted">Nenhuma lição cadastrada.</td></tr><?php endif; ?>
</table>
<?php rodape(true);
