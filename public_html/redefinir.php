<?php
require __DIR__ . '/_app.php';

$token = $_GET['t'] ?? ($_POST['t'] ?? '');
$token = is_string($token) ? $token : '';
$reg = $token !== '' ? q1('SELECT * FROM redefinicoes_senha WHERE token_hash = ? AND usado = 0 AND expira_em > NOW()', [hash('sha256', $token)]) : null;
$erro = '';
if ($reg && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $s1 = $_POST['senha'] ?? '';
    $s2 = $_POST['senha2'] ?? '';
    if (!is_string($s1) || strlen($s1) < 8) {
        $erro = 'A senha precisa ter pelo menos 8 caracteres.';
    } elseif ($s1 !== $s2) {
        $erro = 'As senhas não conferem.';
    } else {
        q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($s1, PASSWORD_DEFAULT), $reg['usuario_id']]);
        q('UPDATE redefinicoes_senha SET usado = 1 WHERE usuario_id = ?', [$reg['usuario_id']]);
        flash('Senha alterada. Entre com a nova senha.');
        redirecionar('entrar.php');
    }
}
cabecalho('Nova senha');
?>
<div class="caixa-form">
  <h1>Nova senha</h1>
  <?php if (!$reg): ?>
    <div class="aviso aviso-erro">Link inválido ou expirado. <a href="recuperar.php">Peça um novo link</a>.</div>
  <?php else: ?>
    <?php if ($erro): ?><div class="aviso aviso-erro"><?= e($erro) ?></div><?php endif; ?>
    <form method="post"><?= csrf_campo() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <label>Nova senha<input type="password" name="senha" required minlength="8" autocomplete="new-password"></label>
      <label>Repita a nova senha<input type="password" name="senha2" required minlength="8" autocomplete="new-password"></label>
      <button class="btn btn-ouro btn-g">Salvar nova senha</button>
    </form>
  <?php endif; ?>
</div>
<?php rodape();
