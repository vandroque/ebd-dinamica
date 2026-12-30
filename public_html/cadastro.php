<?php
require __DIR__ . '/_app.php';

if (usuario_atual()) {
    redirecionar('conta.php');
}
$erros = [];
$nome = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nome = post('nome');
    $email = strtolower(post('email'));
    $senha = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';
    if (mb_strlen($nome) < 3) $erros[] = 'Informe seu nome.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
    if (!is_string($senha) || strlen($senha) < 8) $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
    if ($senha !== $senha2) $erros[] = 'As senhas não conferem.';
    if (empty($_POST['aceite'])) $erros[] = 'É preciso aceitar os termos de uso.';
    if (!$erros && q1('SELECT id FROM usuarios WHERE email = ?', [$email])) {
        $erros[] = 'Já existe uma conta com este e-mail. Entre ou recupere a senha.';
    }
    if (!$erros) {
        q('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?,?,?)', [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
        entrar_como((int)db()->lastInsertId());
        flash('Conta criada. Agora é só ativar a assinatura.');
        redirecionar('planos.php');
    }
}
cabecalho('Criar conta');
?>
<div class="caixa-form">
  <h1>Criar conta</h1>
  <?php foreach ($erros as $er): ?><div class="aviso aviso-erro"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post"><?= csrf_campo() ?>
    <label>Nome<input name="nome" value="<?= e($nome) ?>" required maxlength="120" autocomplete="name"></label>
    <label>E-mail<input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email"></label>
    <label>Senha (mínimo 8 caracteres)<input type="password" name="senha" required minlength="8" autocomplete="new-password"></label>
    <label>Repita a senha<input type="password" name="senha2" required minlength="8" autocomplete="new-password"></label>
    <label class="check"><input type="checkbox" name="aceite" value="1"> Li e aceito os <a href="termos.php" target="_blank">termos de uso e a política de privacidade</a>.</label>
    <button class="btn btn-ouro btn-g">Criar conta</button>
  </form>
  <p class="muted">Já tem conta? <a href="entrar.php">Entrar</a></p>
</div>
<?php rodape();
