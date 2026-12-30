<?php
require __DIR__ . '/../_app.php';
exigir_admin();

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
$l = $id ? q1('SELECT * FROM licoes WHERE id = ?', [$id]) : null;
if ($id && !$l) {
    http_response_code(404);
    exit('Lição não encontrada.');
}
$padrao = [
    'faixa' => 'adultos', 'trimestre' => date('Y') . '-' . (int)ceil(date('n') / 3), 'numero' => '',
    'titulo' => '', 'slug' => '', 'data_aula' => '', 'texto_biblico' => '', 'resumo' => '',
    'previa_md' => '', 'conteudo_md' => '', 'status' => 'rascunho', 'publicar_em' => date('Y-m-d H:i:s'),
];
$d = $l ?: $padrao;
$erros = [];
$dirArq = rtrim((string)cfg('storage_dir'), '/') . '/arquivos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    // Excluir arquivo
    if (isset($_POST['excluir_arquivo']) && $l) {
        $a = q1('SELECT * FROM arquivos WHERE id = ? AND licao_id = ?', [(int)$_POST['excluir_arquivo'], $l['id']]);
        if ($a) {
            @unlink($dirArq . '/' . basename($a['nome_armazenado']));
            q('DELETE FROM arquivos WHERE id = ?', [$a['id']]);
            flash('Arquivo removido.');
        }
        redirecionar('admin/licao.php?id=' . $l['id']);
    }
    // Excluir lição
    if (isset($_POST['excluir_licao']) && $l) {
        foreach (q('SELECT nome_armazenado FROM arquivos WHERE licao_id = ?', [$l['id']])->fetchAll() as $a) {
            @unlink($dirArq . '/' . basename($a['nome_armazenado']));
        }
        q('DELETE FROM licoes WHERE id = ?', [$l['id']]);
        flash('Lição excluída.');
        redirecionar('admin/licoes.php');
    }

    foreach (array_keys($padrao) as $k) {
        $d[$k] = post($k);
    }
    $d['publicar_em'] = str_replace('T', ' ', $d['publicar_em']);
    if (!isset(faixas()[$d['faixa']])) $erros[] = 'Escolha a faixa etária.';
    if (!preg_match('/^\d{4}-[1-4]$/', $d['trimestre'])) $erros[] = 'Trimestre no formato 2026-4.';
    if ((int)$d['numero'] < 1) $erros[] = 'Informe o número da lição.';
    if (mb_strlen($d['titulo']) < 3) $erros[] = 'Informe o título.';
    if ($d['data_aula'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['data_aula'])) $erros[] = 'Data da aula inválida.';
    if (!in_array($d['status'], ['rascunho', 'publicado'], true)) $d['status'] = 'rascunho';
    if (!strtotime($d['publicar_em'])) $erros[] = 'Data de publicação inválida.';
    if (trim($d['resumo']) === '') $erros[] = 'Escreva o resumo (aparece para todos).';

    $slug = slugify($d['slug'] !== '' ? $d['slug'] : $d['faixa'] . '-' . $d['trimestre'] . '-licao-' . $d['numero'] . '-' . $d['titulo']);
    $dup = q1('SELECT id FROM licoes WHERE slug = ? AND id <> ?', [$slug, $l['id'] ?? 0]);
    if ($dup) $erros[] = 'Já existe outra lição com este endereço (slug). Altere o campo "Endereço".';
    $d['slug'] = $slug;

    // Validação dos uploads
    $uploads = [];
    foreach (['pptx' => 'arquivo_pptx', 'pdf' => 'arquivo_pdf'] as $tipo => $campo) {
        $f = $_FILES[$campo] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if ($f['error'] !== UPLOAD_ERR_OK) { $erros[] = "Falha no envio do $tipo (código {$f['error']})."; continue; }
        if ($f['size'] > (int)cfg('upload_max_mb', 50) * 1048576) { $erros[] = "O arquivo $tipo passa do limite de " . cfg('upload_max_mb', 50) . ' MB.'; continue; }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $okMime = $tipo === 'pdf'
            ? $mime === 'application/pdf'
            : in_array($mime, ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'], true);
        if ($ext !== $tipo || !$okMime) { $erros[] = "O arquivo enviado em \"$tipo\" não parece ser um .$tipo válido."; continue; }
        $uploads[$tipo] = $f;
    }
    if ($uploads && (!is_dir($dirArq) || !is_writable($dirArq))) {
        $erros[] = 'A pasta de arquivos não existe ou não permite escrita: ' . $dirArq;
    }

    if (!$erros) {
        $campos = [$d['faixa'], $d['trimestre'], (int)$d['numero'], $d['titulo'], $d['slug'], $d['data_aula'] ?: null,
                   $d['texto_biblico'], $d['resumo'], $d['previa_md'], $d['conteudo_md'], $d['status'], date('Y-m-d H:i:s', strtotime($d['publicar_em']))];
        if ($l) {
            q('UPDATE licoes SET faixa=?, trimestre=?, numero=?, titulo=?, slug=?, data_aula=?, texto_biblico=?, resumo=?, previa_md=?, conteudo_md=?, status=?, publicar_em=? WHERE id=?',
              array_merge($campos, [$l['id']]));
            $lid = (int)$l['id'];
        } else {
            q('INSERT INTO licoes (faixa, trimestre, numero, titulo, slug, data_aula, texto_biblico, resumo, previa_md, conteudo_md, status, publicar_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $campos);
            $lid = (int)db()->lastInsertId();
        }
        foreach ($uploads as $tipo => $f) {
            $nomeArm = bin2hex(random_bytes(16)) . '.' . $tipo;
            if (move_uploaded_file($f['tmp_name'], $dirArq . '/' . $nomeArm)) {
                foreach (q('SELECT * FROM arquivos WHERE licao_id = ? AND tipo = ?', [$lid, $tipo])->fetchAll() as $velho) {
                    @unlink($dirArq . '/' . basename($velho['nome_armazenado']));
                    q('DELETE FROM arquivos WHERE id = ?', [$velho['id']]);
                }
                q('INSERT INTO arquivos (licao_id, tipo, nome_original, nome_armazenado, tamanho) VALUES (?,?,?,?,?)',
                  [$lid, $tipo, mb_substr(basename($f['name']), 0, 255), $nomeArm, (int)$f['size']]);
            } else {
                flash("Lição salva, mas o arquivo $tipo não pôde ser gravado.", 'erro');
                redirecionar('admin/licao.php?id=' . $lid);
            }
        }
        flash('Lição salva.');
        redirecionar('admin/licao.php?id=' . $lid);
    }
}

$arquivos = $l ? q('SELECT * FROM arquivos WHERE licao_id = ? ORDER BY tipo', [$l['id']])->fetchAll() : [];
cabecalho($l ? 'Editar lição' : 'Nova lição', 'licoes', true);
?>
<h1 class="pag-tit"><?= $l ? 'Editar lição' : 'Nova lição' ?></h1>
<?php foreach ($erros as $er): ?><div class="aviso aviso-erro"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="form-admin"><?= csrf_campo() ?>
  <?php if ($l): ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><?php endif; ?>
  <div class="linha4">
    <label>Faixa<select name="faixa"><?php foreach (faixas() as $k => $r): ?><option value="<?= $k ?>" <?= $d['faixa'] === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></label>
    <label>Trimestre<input name="trimestre" value="<?= e($d['trimestre']) ?>" placeholder="2026-4"></label>
    <label>Nº da lição<input type="number" name="numero" min="1" max="20" value="<?= e((string)$d['numero']) ?>"></label>
    <label>Data da aula<input type="date" name="data_aula" value="<?= e((string)$d['data_aula']) ?>"></label>
  </div>
  <label>Título<input name="titulo" value="<?= e($d['titulo']) ?>" maxlength="200" required></label>
  <div class="linha2">
    <label>Texto bíblico<input name="texto_biblico" value="<?= e($d['texto_biblico']) ?>" placeholder="Filipenses 3.12-21"></label>
    <label>Endereço (slug, opcional)<input name="slug" value="<?= e($d['slug']) ?>" placeholder="gerado automaticamente"></label>
  </div>
  <label>Resumo (aparece para todos, nas listas e no topo do estudo)<textarea name="resumo" rows="3" required><?= e($d['resumo']) ?></textarea></label>
  <label>Prévia aberta (todos leem)<textarea name="previa_md" rows="8"><?= e($d['previa_md']) ?></textarea></label>
  <label>Estudo completo (só assinantes)<textarea name="conteudo_md" rows="18"><?= e($d['conteudo_md']) ?></textarea></label>
  <p class="dica">Formatação: <code>## Título</code> · <code>### Subtítulo</code> · <code>**negrito**</code> · <code>*itálico*</code> · <code>&gt; citação bíblica</code> · <code>- item de lista</code> · <code>1. item numerado</code> · <code>[texto](https://link)</code>. Linha em branco separa parágrafos.</p>

  <div class="linha2">
    <label>Slides (.pptx)<input type="file" name="arquivo_pptx" accept=".pptx"></label>
    <label>Estudo em PDF (.pdf, opcional)<input type="file" name="arquivo_pdf" accept=".pdf"></label>
  </div>
  <?php if ($arquivos): ?>
    <ul class="arquivos">
      <?php foreach ($arquivos as $a): ?>
        <li><?= strtoupper(e($a['tipo'])) ?> · <?= e($a['nome_original']) ?> (<?= number_format($a['tamanho'] / 1048576, 1, ',', '.') ?> MB)
          <button class="link-perigo" name="excluir_arquivo" value="<?= (int)$a['id'] ?>" formnovalidate onclick="return confirm('Remover este arquivo?')">remover</button></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <div class="linha2">
    <label>Situação<select name="status">
      <option value="rascunho" <?= $d['status'] === 'rascunho' ? 'selected' : '' ?>>Rascunho (não aparece no portal)</option>
      <option value="publicado" <?= $d['status'] === 'publicado' ? 'selected' : '' ?>>Publicar na data abaixo</option>
    </select></label>
    <label>Publicar em<input type="datetime-local" name="publicar_em" value="<?= e(date('Y-m-d\TH:i', strtotime($d['publicar_em']) ?: time())) ?>"></label>
  </div>
  <div class="botoes">
    <button class="btn btn-ouro btn-g">Salvar</button>
    <?php if ($l): ?><a class="btn btn-linha btn-g" href="../licao.php?s=<?= e($l['slug']) ?>" target="_blank">Visualizar</a>
      <button class="btn btn-perigo" name="excluir_licao" value="1" formnovalidate onclick="return confirm('Excluir esta lição e seus arquivos?')">Excluir lição</button><?php endif; ?>
  </div>
</form>
<?php rodape(true);
