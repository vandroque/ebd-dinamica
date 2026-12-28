<?php
declare(strict_types=1);

/*
 * Importador do conteúdo semanal.
 * Lê o indice.json do repositório de conteúdo (GitHub privado) e cadastra as lições
 * novas como RASCUNHO, já com os slides. Lições ainda em rascunho são atualizadas se o
 * pacote mudar; lições já publicadas nunca são alteradas pelo importador.
 */

function imp_ler(string $caminho): string
{
    $fonte = (string)cfg('importacao.fonte', 'github');
    if ($fonte === 'local') {
        $arq = rtrim((string)cfg('importacao.local_dir'), '/') . '/' . ltrim($caminho, '/');
        $real = realpath($arq);
        $base = realpath((string)cfg('importacao.local_dir'));
        if ($real === false || $base === false || !str_starts_with($real, $base)) {
            throw new RuntimeException("Arquivo não encontrado: $caminho");
        }
        return (string)file_get_contents($real);
    }
    $api = rtrim((string)cfg('importacao.github_api', 'https://api.github.com'), '/');
    $url = $api . '/repos/' . cfg('importacao.github_repo') . '/contents/'
        . implode('/', array_map('rawurlencode', explode('/', ltrim($caminho, '/'))))
        . '?ref=' . rawurlencode((string)cfg('importacao.github_branch', 'main'));
    $cab = ['Accept: application/vnd.github.raw+json', 'User-Agent: ebd-dinamica-portal', 'X-GitHub-Api-Version: 2022-11-28'];
    if ((string)cfg('importacao.github_token') !== '') {
        $cab[] = 'Authorization: Bearer ' . cfg('importacao.github_token');
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $cab, CURLOPT_TIMEOUT => 120, CURLOPT_FOLLOWLOCATION => true]);
    $r = curl_exec($ch);
    $cod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    if ($r === false || $cod !== 200) {
        throw new RuntimeException("GitHub respondeu $cod ao ler $caminho" . ($erro ? " ($erro)" : ''));
    }
    return (string)$r;
}

function imp_sabado_antes(?string $dataAula): string
{
    if (!$dataAula) {
        return date('Y-m-d H:i:s', strtotime('+1 day'));
    }
    $d = new DateTime($dataAula . ' 08:00:00');
    $d->modify('-1 day'); // sábado 8h antes do domingo da aula
    return $d->format('Y-m-d H:i:s');
}

/** @return array{criadas:array,atualizadas:array,ignoradas:array,erros:array} */
function importar_conteudo(): array
{
    $rel = ['criadas' => [], 'atualizadas' => [], 'ignoradas' => [], 'erros' => []];
    $indice = json_decode(imp_ler('indice.json'), true);
    if (!is_array($indice) || !isset($indice['licoes'])) {
        throw new RuntimeException('indice.json inválido.');
    }
    $dirArq = rtrim((string)cfg('storage_dir'), '/') . '/arquivos';
    foreach ($indice['licoes'] as $item) {
        $pid = (string)($item['id'] ?? '');
        try {
            if (!preg_match('/^[a-z0-9-]{3,80}$/', $pid)) {
                throw new RuntimeException('id de pacote inválido');
            }
            $ja = q1('SELECT i.*, l.status, l.id AS lid FROM importacoes i LEFT JOIN licoes l ON l.id = i.licao_id WHERE i.pacote_id = ?', [$pid]);
            if ($ja && $ja['hash'] === ($item['hash'] ?? '')) {
                continue; // nada mudou
            }
            if ($ja && $ja['lid'] && $ja['status'] !== 'rascunho') {
                $rel['ignoradas'][] = "$pid: já publicada; a versão nova do pacote não foi aplicada";
                q('UPDATE importacoes SET hash = ?, atualizado_em = NOW() WHERE id = ?', [$item['hash'] ?? '', $ja['id']]);
                continue;
            }
            $L = json_decode(imp_ler((string)$item['arquivos']['json']), true);
            if (!is_array($L) || ($L['id'] ?? '') !== $pid || !isset(faixas()[$L['faixa'] ?? ''])) {
                throw new RuntimeException('licao.json inválido');
            }
            $pptx = isset($item['arquivos']['pptx']) ? imp_ler((string)$item['arquivos']['pptx']) : null;
            $pdf = isset($item['arquivos']['pdf']) ? imp_ler((string)$item['arquivos']['pdf']) : null;
            if ($pptx !== null && substr($pptx, 0, 2) !== 'PK') throw new RuntimeException('slides.pptx inválido');
            if ($pdf !== null && substr($pdf, 0, 4) !== '%PDF') throw new RuntimeException('estudo.pdf inválido');

            $campos = [
                $L['faixa'], (string)$L['trimestre'], (int)$L['numero'], mb_substr((string)$L['titulo'], 0, 200),
                $L['data_aula'] ?: null, mb_substr((string)($L['texto_biblico'] ?? ''), 0, 200),
                (string)$L['resumo'], (string)$L['previa_md'], (string)$L['conteudo_md'],
            ];
            db()->beginTransaction();
            if ($ja && $ja['lid']) {
                $lid = (int)$ja['lid'];
                q('UPDATE licoes SET faixa=?, trimestre=?, numero=?, titulo=?, data_aula=?, texto_biblico=?, resumo=?, previa_md=?, conteudo_md=? WHERE id=?',
                  array_merge($campos, [$lid]));
                $ok = ['atualizadas', "{$L['titulo']} ({$pid})"];
            } else {
                $base = slugify($L['faixa'] . '-' . $L['trimestre'] . '-licao-' . $L['numero'] . '-' . $L['titulo']);
                $slug = $base;
                for ($i = 2; q1('SELECT id FROM licoes WHERE slug = ?', [$slug]); $i++) {
                    $slug = $base . '-' . $i;
                }
                q("INSERT INTO licoes (faixa, trimestre, numero, titulo, data_aula, texto_biblico, resumo, previa_md, conteudo_md, slug, status, publicar_em)
                   VALUES (?,?,?,?,?,?,?,?,?,?,'rascunho',?)", array_merge($campos, [$slug, imp_sabado_antes($L['data_aula'] ?? null)]));
                $lid = (int)db()->lastInsertId();
                $ok = ['criadas', "{$L['titulo']} ({$pid})"];
            }
            foreach (['pptx' => $pptx, 'pdf' => $pdf] as $tipo => $bytes) {
                if ($bytes === null) continue;
                $nome = bin2hex(random_bytes(16)) . '.' . $tipo;
                if (!is_dir($dirArq) || @file_put_contents($dirArq . '/' . $nome, $bytes) === false) {
                    throw new RuntimeException("não foi possível gravar o $tipo em $dirArq");
                }
                foreach (q('SELECT * FROM arquivos WHERE licao_id = ? AND tipo = ?', [$lid, $tipo])->fetchAll() as $velho) {
                    @unlink($dirArq . '/' . basename($velho['nome_armazenado']));
                    q('DELETE FROM arquivos WHERE id = ?', [$velho['id']]);
                }
                $nomeOrig = 'Licao-' . str_pad((string)$L['numero'], 2, '0', STR_PAD_LEFT) . '-' . ucfirst($L['faixa']) . ($tipo === 'pptx' ? '-Slides' : '-Estudo') . '.' . $tipo;
                q('INSERT INTO arquivos (licao_id, tipo, nome_original, nome_armazenado, tamanho) VALUES (?,?,?,?,?)', [$lid, $tipo, $nomeOrig, $nome, strlen($bytes)]);
            }
            if ($ja) {
                q('UPDATE importacoes SET licao_id = ?, hash = ?, atualizado_em = NOW() WHERE id = ?', [$lid, $item['hash'] ?? '', $ja['id']]);
            } else {
                q('INSERT INTO importacoes (pacote_id, licao_id, hash) VALUES (?,?,?)', [$pid, $lid, $item['hash'] ?? '']);
            }
            db()->commit();
            $rel[$ok[0]][] = $ok[1];
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $rel['erros'][] = "$pid: " . $ex->getMessage();
        }
    }
    return $rel;
}

function importacao_avisar(array $rel): void
{
    if (!$rel['criadas'] && !$rel['atualizadas'] && !$rel['erros'] && !$rel['ignoradas']) {
        return;
    }
    $txt = "Importação do conteúdo semanal · " . date('d/m/Y H:i') . "\n\n";
    foreach (['criadas' => 'Novas lições (em rascunho, aguardando sua revisão)', 'atualizadas' => 'Rascunhos atualizados',
              'ignoradas' => 'Não aplicadas', 'erros' => 'Erros'] as $k => $rot) {
        if ($rel[$k]) {
            $txt .= "$rot:\n- " . implode("\n- ", $rel[$k]) . "\n\n";
        }
    }
    $txt .= "Revise e publique em: " . url('admin/licoes.php?situacao=rascunho') . "\n";
    $destinos = array_filter(array_map('trim', explode(',', (string)cfg('importacao.avisar_email', ''))));
    if (!$destinos) {
        $destinos = q("SELECT email FROM usuarios WHERE papel = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
    }
    foreach ($destinos as $para) {
        enviar_email($para, 'Lições novas para revisar · ' . cfg('site_nome'), $txt);
    }
}

/*
 * Situação da última busca no repositório de conteúdo, para o painel avisar quando a
 * importação está falhando (por exemplo, token do GitHub vencido). Fica no storage_dir.
 */
function importacao_status_arquivo(): string
{
    return rtrim((string)cfg('storage_dir'), '/') . '/importacao-status.json';
}

function importacao_registrar(bool $ok, string $detalhe = ''): void
{
    $dados = ['quando' => date('Y-m-d H:i:s'), 'ok' => $ok, 'detalhe' => mb_substr($detalhe, 0, 300)];
    @file_put_contents(importacao_status_arquivo(), json_encode($dados, JSON_UNESCAPED_UNICODE));
}

/** @return array{quando:string,ok:bool,detalhe:string}|null */
function importacao_status(): ?array
{
    $arq = importacao_status_arquivo();
    if (!is_file($arq)) {
        return null;
    }
    $d = json_decode((string)@file_get_contents($arq), true);
    return is_array($d) && isset($d['quando'], $d['ok']) ? $d + ['detalhe' => ''] : null;
}

/** Texto curto que explica o erro mais comum ao administrador. */
function importacao_dica(string $detalhe): string
{
    if (preg_match('/respondeu (401|403|404)/', $detalhe)) {
        return 'O GitHub recusou o acesso. O token de leitura no config.php pode ter vencido: gere um novo (Contents: Read-only, só no repositório de conteúdo) e troque o github_token.';
    }
    return '';
}
