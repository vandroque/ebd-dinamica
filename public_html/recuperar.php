<?php
require __DIR__ . '/_app.php';

$enviado = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = strtolower(post('email'));
    if (!tentativas_excedidas('recuperar|' . $email)) {
        registrar_tentativa('recuperar|' . $email);
        $u = q1('SELECT id, nome FROM usuarios WHERE email = ?', [$email]);
        if ($u) {
            $token = bin2hex(random_bytes(32));
            q('UPDATE redefinicoes_senha SET usado = 1 WHERE usuario_id = ?', [$u['id']]);
            q('INSERT INTO redefinicoes_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))',
              [$u['id'], hash('sha256', $token)]);
            $link = url('redefinir.php?t=' . $token);
            enviar_email($email, 'Redefinição de senha · ' . cfg('site_nome'),
                "Olá, {$u['nome']}.\n\nPara criar uma nova senha, acesse o link abaixo (válido por 1 hora):\n$link\n\nSe você não pediu a redefinição, ignore esta mensagem.");
        }
    }
    $enviado = true; // mesma resposta para e-mail existente ou não
}
cabecalho('Recuperar senha');
?>
<div class="caixa-form">
  <h1>Recuperar senha</h1>
  <?php if ($enviado): ?>
    <div class="aviso aviso-ok">Se o e-mail estiver cadastrado, você receberá em instantes um link para criar uma nova senha.</div>
  <?php else: ?>
    <form method="post"><?= csrf_campo() ?>
      <label>E-mail da conta<input type="email" name="email" required autocomplete="email"></label>
      <button class="btn btn-ouro btn-g">Enviar link</button>
    </form>
  <?php endif; ?>
  <p class="muted"><a href="entrar.php">Voltar para entrar</a></p>
</div>
<?php rodape();
