<?php
declare(strict_types=1);

/**
 * Markdown simples e seguro para os estudos:
 * ## Título, ### Subtítulo, > citação, - lista, 1. lista numerada,
 * **negrito**, *itálico*, [texto](https://link), linha em branco separa parágrafos.
 * Todo o texto é escapado antes da formatação (não aceita HTML).
 */
function md(string $texto): string
{
    $linhas = preg_split("/\r\n|\n|\r/", $texto);
    $html = [];
    $para = [];
    $lista = null; // 'ul' | 'ol'
    $citacao = [];

    $fecharPara = function () use (&$para, &$html) {
        if ($para) {
            $html[] = '<p>' . md_inline(implode(' ', $para)) . '</p>';
            $para = [];
        }
    };
    $fecharLista = function () use (&$lista, &$html) {
        if ($lista) {
            $html[] = "</$lista>";
            $lista = null;
        }
    };
    $fecharCitacao = function () use (&$citacao, &$html) {
        if ($citacao) {
            $html[] = '<blockquote><p>' . md_inline(implode(' ', $citacao)) . '</p></blockquote>';
            $citacao = [];
        }
    };

    foreach ($linhas as $l) {
        $t = rtrim($l);
        if (trim($t) === '') {
            $fecharPara(); $fecharLista(); $fecharCitacao();
            continue;
        }
        if (preg_match('/^(#{2,3})\s+(.+)$/', $t, $m)) {
            $fecharPara(); $fecharLista(); $fecharCitacao();
            $n = strlen($m[1]);
            $html[] = "<h$n>" . md_inline($m[2]) . "</h$n>";
            continue;
        }
        if (preg_match('/^>\s?(.*)$/', $t, $m)) {
            $fecharPara(); $fecharLista();
            $citacao[] = $m[1];
            continue;
        }
        if (preg_match('/^\s*[-*]\s+(.+)$/', $t, $m) || preg_match('/^\s*\d+[.)]\s+(.+)$/', $t, $m2)) {
            $tipo = isset($m2) && $m2 ? 'ol' : 'ul';
            $item = $tipo === 'ol' ? $m2[1] : $m[1];
            $fecharPara(); $fecharCitacao();
            if ($lista !== $tipo) {
                $fecharLista();
                $html[] = "<$tipo>";
                $lista = $tipo;
            }
            $html[] = '<li>' . md_inline($item) . '</li>';
            unset($m2);
            continue;
        }
        unset($m2);
        $fecharLista(); $fecharCitacao();
        $para[] = trim($t);
    }
    $fecharPara(); $fecharLista(); $fecharCitacao();
    return implode("\n", $html);
}

function md_inline(string $s): string
{
    $s = e($s);
    $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u', function ($m) {
        return '<a href="' . $m[2] . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
    }, $s);
    return $s;
}
