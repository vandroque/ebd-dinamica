<?php
require __DIR__ . '/../_app.php';
exigir_admin();

$busca = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT u.id, u.nome, u.email, u.papel, u.criado_em, u.ultimo_login,
          (SELECT a.id FROM assinaturas a WHERE a.usuario_id = u.id AND " . str_replace(['status', 'mp_preapproval_id', 'proximo_pagamento'], ['a.status', 'a.mp_preapproval_id', 'a.proximo_pagamento'], SQL_ASSINATURA_VIGENTE) . " ORDER BY a.id DESC LIMIT 1) vig_id,
          (SELECT a.status FROM assinaturas a WHERE a.usuario_id = u.id ORDER BY a.id DESC LIMIT 1) ult_status,
          (SELECT COUNT(*) FROM downloads d WHERE d.usuario_id = u.id) downloads
        FROM usuarios u";
$par = [];
if ($busca !== '') {
    $sql .= ' WHERE u.nome LIKE ? OR u.email LIKE ?';
    $par = ["%$busca%", "%$busca%"];
}
$sql .= ' ORDER BY u.criado_em DESC LIMIT 200';
$lista = q($sql, $par)->fetchAll();

cabecalho('Membros', 'membros', true);
?>
<h1 class="pag-tit">Membros</h1>
<?php if (pagamento_pix()): ?>
<p class="muted">Pagamento por Pix: quando chegar o comprovante no WhatsApp, procure o membro pelo e-mail e clique em <strong>Liberar</strong>. Se ele já tiver acesso, o período é somado ao que falta.</p>
<?php endif; ?>
<form class="busca" method="get"><input name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome ou e-mail"><button class="btn btn-linha">Buscar</button></form>
<table class="tabela">
  <tr><th>Nome</th><th>E-mail</th><th>Assinatura</th><th>Acesso</th><th>Downloads</th><th>Cadastro</th></tr>
  <?php foreach ($lista as $m):
      $vig = $m['vig_id'] ? q1('SELECT * FROM assinaturas WHERE id = ?', [$m['vig_id']]) : null;
      $st = $vig ? 'authorized' : (($m['ult_status'] === 'authorized') ? 'expirada' : $m['ult_status']); ?>
  <tr>
    <td><?= e($m['nome']) ?><?= $m['papel'] === 'admin' ? ' <span class="st st-rascunho">admin</span>' : '' ?></td>
    <td><?= e($m['email']) ?></td>
    <td><span class="st st-<?= e($st ?? 'nenhuma') ?>"><?= e(status_rotulo($st)) ?></span>
      <?php if ($vig && assinatura_e_pix($vig)): ?><br><span class="muted">até <?= e(data_br($vig['proximo_pagamento'])) ?></span><?php endif; ?></td>
    <td>
      <?php if ($m['papel'] !== 'admin' && pagamento_pix()): ?>
      <form method="post" action="acao.php" class="acoes-linha"><?= csrf_campo() ?>
        <input type="hidden" name="usuario_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="q" value="<?= e($busca) ?>">
        <select name="meses"><option value="1">1 mês</option><option value="3">3 meses</option><option value="6">6 meses</option><option value="12">12 meses</option></select>
        <button class="btn-p" name="acao" value="liberar_pix">Liberar</button>
        <?php if ($vig && assinatura_e_pix($vig)): ?>
          <button class="btn-p btn-linha" name="acao" value="revogar_pix" onclick="return confirm('Encerrar o acesso de <?= e($m['nome']) ?> agora?')">Encerrar</button>
        <?php endif; ?>
      </form>
      <?php endif; ?>
    </td>
    <td><?= (int)$m['downloads'] ?></td>
    <td><?= e(date('d/m/Y', strtotime($m['criado_em']))) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php rodape(true);
