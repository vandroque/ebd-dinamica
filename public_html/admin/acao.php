<?php
require __DIR__ . '/../_app.php';
exigir_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('admin/index.php');
}
csrf_verificar();
$acao = post('acao');

if ($acao === 'importar') {
    try {
        $rel = importar_conteudo();
        importacao_registrar(!$rel['erros'], implode(' | ', $rel['erros']));
        importacao_avisar($rel);
        $n = count($rel['criadas']) + count($rel['atualizadas']);
        $msg = $n ? "$n lição(ões) importada(s) como rascunho." : 'Nenhuma lição nova no repositório.';
        if ($rel['erros']) $msg .= ' Erros: ' . implode(' | ', $rel['erros']);
        flash($msg, $rel['erros'] ? 'erro' : 'ok');
    } catch (Throwable $ex) {
        importacao_registrar(false, $ex->getMessage());
        $dica = importacao_dica($ex->getMessage());
        flash('Não foi possível ler o repositório de conteúdo: ' . $ex->getMessage() . ($dica ? ' ' . $dica : ''), 'erro');
    }
    redirecionar('admin/index.php');
}

if ($acao === 'liberar_pix' || $acao === 'revogar_pix') {
    $m = q1('SELECT id, nome FROM usuarios WHERE id = ?', [(int)post('usuario_id')]);
    if ($m && $acao === 'liberar_pix') {
        $ate = liberar_pix((int)$m['id'], (int)post('meses'));
        flash('Acesso liberado para ' . $m['nome'] . ' até ' . date('d/m/Y', strtotime($ate)) . '.');
    } elseif ($m) {
        revogar_pix((int)$m['id']);
        flash('Acesso de ' . $m['nome'] . ' encerrado.');
    }
    redirecionar('admin/membros.php' . (post('q') !== '' ? '?q=' . rawurlencode(post('q')) : ''));
}

$l = q1('SELECT * FROM licoes WHERE id = ?', [(int)post('id')]);
if (!$l) {
    redirecionar('admin/licoes.php');
}
if ($acao === 'publicar_agora') {
    q("UPDATE licoes SET status = 'publicado', publicar_em = NOW() WHERE id = ?", [$l['id']]);
    flash('Lição publicada: ' . $l['titulo']);
} elseif ($acao === 'aprovar_agendada') {
    $quando = strtotime($l['publicar_em']) > time() ? $l['publicar_em'] : imp_sabado_antes($l['data_aula']);
    if (strtotime($quando) <= time()) $quando = date('Y-m-d H:i:s');
    q("UPDATE licoes SET status = 'publicado', publicar_em = ? WHERE id = ?", [$quando, $l['id']]);
    flash('Lição aprovada e agendada para ' . date('d/m/Y H:i', strtotime($quando)) . ': ' . $l['titulo']);
} elseif ($acao === 'voltar_rascunho') {
    q("UPDATE licoes SET status = 'rascunho' WHERE id = ?", [$l['id']]);
    flash('Lição voltou para rascunho: ' . $l['titulo']);
}
redirecionar('admin/licoes.php');
