<?php
require __DIR__ . '/_app.php';

$u = exigir_login();
$id = (int)($_GET['id'] ?? 0);
$a = q1('SELECT a.*, l.status, l.publicar_em FROM arquivos a JOIN licoes l ON l.id = a.licao_id WHERE a.id = ?', [$id]);
$publicada = $a && $a['status'] === 'publicado' && strtotime($a['publicar_em']) <= time();

if (!$a || (!$publicada && $u['papel'] !== 'admin')) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}
if (!tem_acesso_completo()) {
    flash('O download dos slides é exclusivo para assinantes.', 'aviso');
    redirecionar('planos.php');
}
$caminho = rtrim((string)cfg('storage_dir'), '/') . '/arquivos/' . basename($a['nome_armazenado']);
if (!is_file($caminho)) {
    http_response_code(404);
    exit('Arquivo indisponível no momento.');
}
q('INSERT INTO downloads (arquivo_id, usuario_id, ip) VALUES (?,?,?)', [$a['id'], $u['id'], ip_cliente()]);

$mime = $a['tipo'] === 'pptx'
    ? 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    : 'application/pdf';
$nome = preg_replace('/[^A-Za-z0-9._-]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $a['nome_original']) ?: 'arquivo') ?: 'arquivo';
while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($caminho));
header('Content-Disposition: attachment; filename="' . $nome . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($caminho);
