<?php
declare(strict_types=1);

function cabecalho(string $titulo, string $ativo = '', bool $admin = false): void
{
    $u = usuario_atual();
    $f = flash();
    $nome = cfg('site_nome');
    $base = $admin ? '../' : '';
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    ?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · <?= e($nome) ?></title>
<link rel="stylesheet" href="<?= $base ?>assets/estilo.css">
</head>
<body class="<?= $admin ? 'admin' : '' ?>">
<header class="topo">
  <div class="faixa-topo">
    <a class="marca" href="<?= $base ?>index.php">EBD <span>Dinâmica</span></a>
    <nav class="menu">
      <?php if ($admin): ?>
        <a href="index.php" class="<?= $ativo === 'painel' ? 'ativo' : '' ?>">Painel</a>
        <a href="licoes.php" class="<?= $ativo === 'licoes' ? 'ativo' : '' ?>">Lições</a>
        <a href="membros.php" class="<?= $ativo === 'membros' ? 'ativo' : '' ?>">Membros</a>
        <a href="../index.php">Ver o portal</a>
      <?php else: ?>
        <?php foreach (faixas() as $k => $rot): ?>
          <a href="licoes.php?faixa=<?= $k ?>" class="<?= $ativo === $k ? 'ativo' : '' ?>"><?= e($rot) ?></a>
        <?php endforeach; ?>
        <a href="planos.php" class="<?= $ativo === 'planos' ? 'ativo' : '' ?>">Assinatura</a>
      <?php endif; ?>
    </nav>
    <div class="acoes">
      <?php if ($u): ?>
        <?php if ($u['papel'] === 'admin' && !$admin): ?><a class="btn btn-linha" href="admin/index.php">Administração</a><?php endif; ?>
        <a class="btn btn-linha" href="<?= $base ?>conta.php">Minha conta</a>
      <?php else: ?>
        <a class="btn btn-linha" href="<?= $base ?>entrar.php">Entrar</a>
        <a class="btn btn-ouro" href="<?= $base ?>cadastro.php">Assinar</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="conteudo">
<?php if ($f): ?><div class="aviso aviso-<?= e($f['tipo']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
}

function rodape(bool $admin = false): void
{
    $nome = cfg('site_nome');
    ?>
</main>
<footer class="rodape">
  <div class="faixa-topo">
    <div><strong><?= e($nome) ?></strong> · <?= e((string)cfg('site_slogan')) ?></div>
    <div class="rod-links">Estudos próprios baseados no texto bíblico de cada lição · <a href="<?= $admin ? '../' : '' ?>perguntas.php" style="color:inherit">Perguntas frequentes</a> · <a href="<?= $admin ? '../' : '' ?>termos.php" style="color:inherit">Termos e privacidade</a></div>
  </div>
</footer>
</body>
</html>
<?php
}

function cartao_licao(array $l): string
{
    $faixa = faixas()[$l['faixa']] ?? $l['faixa'];
    return '<a class="cartao-licao" href="licao.php?s=' . e($l['slug']) . '">'
        . '<div class="cl-topo"><span class="selo selo-' . e($l['faixa']) . '">' . e($faixa) . '</span>'
        . '<span class="cl-num">Lição ' . (int)$l['numero'] . '</span></div>'
        . '<h3>' . e($l['titulo']) . '</h3>'
        . ($l['data_aula'] ? '<div class="cl-data">' . e(data_br($l['data_aula'])) . '</div>' : '')
        . '<p>' . e(mb_strimwidth((string)$l['resumo'], 0, 180, '…')) . '</p>'
        . '<span class="cl-mais">Ler o estudo →</span></a>';
}
