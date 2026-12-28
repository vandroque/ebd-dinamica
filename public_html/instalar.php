<?php
// Instalação inicial: cria o primeiro administrador.
// Depois de usar, APAGUE este arquivo do servidor.
require __DIR__ . '/_app.php';

$msgs = [];
$pronto = false;
try {
    $tabelas = q("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $ex) {
    exit('Não foi possível conectar ao banco. Confira os dados em ebd-app/config.php.');
}
$faltando = array_diff(['usuarios','assinaturas','licoes','arquivos','downloads','redefinicoes_senha','login_tentativas','webhook_log'], $tabelas);
$temAdmin = !$faltando && q1("SELECT id FROM usuarios WHERE papel = 'admin' LIMIT 1");
$dirArq = rtrim((string)cfg('storage_dir'), '/') . '/arquivos';

if (!$faltando && !$temAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nome = post('nome');
    $email = strtolower(post('email'));
    $senha = $_POST['senha'] ?? '';
    if (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($senha) || strlen($senha) < 10) {
        $msgs[] = 'Preencha nome, e-mail válido e senha com pelo menos 10 caracteres.';
    } else {
        q("INSERT INTO usuarios (nome, email, senha_hash, papel) VALUES (?,?,?,'admin')", [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
        $pronto = true;
    }
}
cabecalho('Instalação');
?>
<div class="caixa-form">
  <h1>Instalação</h1>
  <ul class="lista-check">
    <li><?= $faltando ? '✗ Faltam tabelas: ' . e(implode(', ', $faltando)) . '. Importe sql/schema.sql no phpMyAdmin.' : 'Banco de dados conectado e tabelas criadas.' ?></li>
    <li><?= is_dir($dirArq) && is_writable($dirArq) ? 'Pasta de arquivos pronta: ' . e($dirArq) : '✗ Crie a pasta ' . e($dirArq) . ' com permissão de escrita (755).' ?></li>
    <li><?= function_exists('curl_init') ? 'Extensão cURL disponível.' : '✗ Ative a extensão cURL do PHP.' ?></li>
    <li>PHP <?= e(PHP_VERSION) ?><?= version_compare(PHP_VERSION, '8.1', '<') ? ' ✗ use PHP 8.1 ou mais novo (cPanel > Selecionar versão do PHP)' : '' ?></li>
    <li>Mercado Pago: modo <strong><?= e((string)cfg('mercadopago.modo')) ?></strong></li>
  </ul>
  <?php foreach ($msgs as $m): ?><div class="aviso aviso-erro"><?= e($m) ?></div><?php endforeach; ?>
  <?php if ($pronto || $temAdmin): ?>
    <div class="aviso aviso-ok">Administrador criado. <strong>Apague o arquivo instalar.php do servidor</strong> e <a href="entrar.php">entre no portal</a>.</div>
  <?php elseif (!$faltando): ?>
    <h2>Criar administrador</h2>
    <form method="post"><?= csrf_campo() ?>
      <label>Nome<input name="nome" required></label>
      <label>E-mail<input type="email" name="email" required></label>
      <label>Senha (mínimo 10 caracteres)<input type="password" name="senha" required minlength="10"></label>
      <button class="btn btn-ouro btn-g">Criar administrador</button>
    </form>
  <?php endif; ?>
</div>
<?php rodape();
