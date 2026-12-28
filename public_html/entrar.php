<?php
require __DIR__ . '/_app.php';

if (usuario_atual()) {
    redirecionar('conta.php');
}
$erro = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = strtolower(post('email'));
    $senha = $_POST['senha'] ?? '';
    if (tentativas_excedidas($email)) {
        $erro = 'Muitas tentativas. Aguarde 15 minutos ou recupere a senha.';
    } else {
        $u = q1('SELECT id, senha_hash FROM usuarios WHERE email = ?', [$email]);
        if ($u && is_string($senha) && password_verify($senha, $u['senha_hash'])) {
            limpar_tentativas($email);
            if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
            }
            entrar_como((int)$u['id']);
            $volta = $_SESSION['voltar_para'] ?? '';
            unset($_SESSION['voltar_para']);
            if (is_string($volta) && preg_match('#^/[^/\\\\]#', $volta)) {
                header('Location: ' . $volta);
                exit;
            }
            redirecionar('conta.php');
        }
        registrar_tentativa($email);
        $erro = 'E-mail ou senha incorretos.';
    }
}
cabecalho('Entrar');
?>
<div class="caixa-form">
  <h1>Entrar</h1>
  <?php if ($erro): ?><div class="aviso aviso-erro"><?= e($erro) ?></div><?php endif; ?>
  <form method="post"><?= csrf_campo() ?>
    <label>E-mail<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
    <label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
    <button class="btn btn-ouro btn-g">Entrar</button>
  </form>
  <p class="muted"><a href="recuperar.php">Esqueci minha senha</a> · <a href="cadastro.php">Criar conta</a></p>
</div>
<?php rodape();
