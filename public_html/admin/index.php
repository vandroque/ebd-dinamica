<?php
require __DIR__ . '/../_app.php';
exigir_admin();

$n = [
    'publicadas' => (int)q("SELECT COUNT(*) FROM licoes WHERE status='publicado' AND publicar_em <= NOW()")->fetchColumn(),
    'agendadas'  => (int)q("SELECT COUNT(*) FROM licoes WHERE status='publicado' AND publicar_em > NOW()")->fetchColumn(),
    'rascunhos'  => (int)q("SELECT COUNT(*) FROM licoes WHERE status='rascunho'")->fetchColumn(),
    'membros'    => (int)q("SELECT COUNT(*) FROM usuarios WHERE papel='membro'")->fetchColumn(),
    'ativos'     => (int)q("SELECT COUNT(DISTINCT usuario_id) FROM assinaturas WHERE " . SQL_ASSINATURA_VIGENTE)->fetchColumn(),
    'downloads'  => (int)q("SELECT COUNT(*) FROM downloads WHERE criado_em > (NOW() - INTERVAL 30 DAY)")->fetchColumn(),
];
$proximas = q("SELECT * FROM licoes ORDER BY publicar_em DESC LIMIT 8")->fetchAll();
$webhooks = q("SELECT * FROM webhook_log ORDER BY id DESC LIMIT 5")->fetchAll();

cabecalho('Painel', 'painel', true);
?>
<h1 class="pag-tit">Painel</h1>
<?php $imp = importacao_status(); ?>
<?php if ($imp && !$imp['ok']): ?>
  <div class="aviso aviso-erro">A última busca de lições (<?= e(date('d/m/Y H:i', strtotime($imp['quando']))) ?>) falhou: <?= e($imp['detalhe']) ?>
    <?php if ($dica = importacao_dica($imp['detalhe'])): ?><br><?= e($dica) ?><?php endif; ?></div>
<?php endif; ?>
<?php if (pagamento_pix() && !pix_configurado()): ?>
  <div class="aviso aviso-erro">A chave Pix e o WhatsApp não estão no config.php, então os membros não conseguem assinar. Preencha o bloco 'pagamento' (o modelo está no config.exemplo.php).</div>
<?php endif; ?>
<?php if (is_file(__DIR__ . '/../instalar.php')): ?>
  <div class="aviso aviso-aviso">O arquivo instalar.php ainda está no servidor. Apague-o pelo Gerenciador de Arquivos do cPanel.</div>
<?php endif; ?>
<div class="numeros">
  <div><strong><?= $n['publicadas'] ?></strong>lições publicadas</div>
  <div><strong><?= $n['agendadas'] ?></strong>agendadas</div>
  <div><strong><?= $n['rascunhos'] ?></strong>rascunhos</div>
  <div><strong><?= $n['ativos'] ?></strong>assinantes ativos</div>
  <div><strong><?= $n['membros'] ?></strong>contas de membros</div>
  <div><strong><?= $n['downloads'] ?></strong>downloads em 30 dias</div>
</div>
<div class="botoes" style="margin-bottom:10px">
  <a class="btn btn-ouro btn-g" href="licoes.php?situacao=rascunho">Revisar rascunhos (<?= $n['rascunhos'] ?>)</a>
  <form method="post" action="acao.php"><?= csrf_campo() ?><button class="btn btn-linha btn-g" name="acao" value="importar">Buscar lições novas agora</button></form>
  <a class="btn btn-linha btn-g" href="licao.php">+ Nova lição manual</a>
</div>
<?php $ultImp = q1('SELECT MAX(atualizado_em) m FROM importacoes'); ?>
<p class="muted">A busca automática roda pelo agendamento (cron) do servidor. Última lição importada: <?= $ultImp && $ultImp['m'] ? e(date('d/m/Y H:i', strtotime($ultImp['m']))) : 'nenhuma ainda' ?>.</p>
<h2 class="sec">Últimas lições</h2>
<table class="tabela">
  <tr><th>Lição</th><th>Faixa</th><th>Aula</th><th>Situação</th><th></th></tr>
  <?php foreach ($proximas as $l): ?>
    <tr>
      <td><?= (int)$l['numero'] ?> · <?= e($l['titulo']) ?></td>
      <td><?= e(faixas()[$l['faixa']]) ?></td>
      <td><?= e($l['data_aula'] ? date('d/m/Y', strtotime($l['data_aula'])) : '') ?></td>
      <td><?= situacao_licao($l) ?></td>
      <td><a href="licao.php?id=<?= (int)$l['id'] ?>">Editar</a></td>
    </tr>
  <?php endforeach; ?>
</table>
<?php if ($webhooks): ?>
<h2 class="sec">Últimos avisos do Mercado Pago</h2>
<table class="tabela">
  <tr><th>Quando</th><th>Tipo</th><th>Resultado</th></tr>
  <?php foreach ($webhooks as $w): ?>
    <tr><td><?= e(date('d/m H:i', strtotime($w['recebido_em']))) ?></td><td><?= e($w['tipo']) ?></td><td><?= $w['ok'] ? 'ok' : 'falha' ?> · <?= e($w['detalhe']) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php rodape(true);

function situacao_licao(array $l): string
{
    if ($l['status'] === 'rascunho') return '<span class="st st-rascunho">Rascunho</span>';
    if (strtotime($l['publicar_em']) > time()) return '<span class="st st-pendente">Agendada · ' . e(date('d/m H:i', strtotime($l['publicar_em']))) . '</span>';
    return '<span class="st st-authorized">Publicada</span>';
}
