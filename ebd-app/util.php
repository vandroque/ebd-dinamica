<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Endereço completo de uma página do portal. */
function url(string $caminho = ''): string
{
    return url_base() . '/' . ltrim($caminho, '/');
}

/**
 * Endereço base do portal, sem barra no final.
 * Nas páginas usa o domínio e a pasta reais (raiz ou subpasta); no cron, onde não há
 * pedido web, usa o base_url do config.php.
 */
function url_base(): string
{
    $base = rtrim((string)cfg('base_url'), '/');
    if (PHP_SAPI === 'cli' || !defined('EBD_PREFIXO_WEB') || EBD_PREFIXO_WEB === null) {
        return $base;
    }
    $partes = parse_url($base) ?: [];
    $esquema = $partes['scheme'] ?? 'https';
    $host = $partes['host'] ?? (string)($_SERVER['HTTP_HOST'] ?? '');
    if (isset($partes['port'])) {
        $host .= ':' . $partes['port'];
    }
    return $esquema . '://' . $host . EBD_PREFIXO_WEB;
}

function redirecionar(string $caminho): never
{
    header('Location: ' . (preg_match('#^https?://#', $caminho) ? $caminho : url($caminho)));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Sessão expirada. Volte, atualize a página e tente de novo.');
    }
}

function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function faixas(): array
{
    return ['adultos' => 'Adultos', 'jovens' => 'Jovens', 'adolescentes' => 'Adolescentes'];
}

function slugify(string $t): string
{
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t;
    $t = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $t));
    return trim($t, '-') ?: 'licao';
}

function data_br(?string $d): string
{
    if (!$d) {
        return '';
    }
    $ts = strtotime($d);
    $meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    return date('j', $ts) . ' de ' . $meses[(int)date('n', $ts) - 1] . ' de ' . date('Y', $ts);
}

function trimestre_rotulo(string $t): string
{
    if (preg_match('/^(\d{4})-([1-4])$/', $t, $m)) {
        return $m[2] . 'º trimestre de ' . $m[1];
    }
    return $t;
}

function moeda(float $v): string
{
    return 'R$ ' . number_format($v, 2, ',', '.');
}

function ip_cliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function post(string $k, string $padrao = ''): string
{
    $v = $_POST[$k] ?? $padrao;
    return is_string($v) ? trim($v) : $padrao;
}

function enviar_email(string $para, string $assunto, string $texto): bool
{
    $de = (string)cfg('email_remetente');
    $cab = "From: " . cfg('site_nome') . " <$de>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    if (cfg('debug')) {
        @file_put_contents(rtrim((string)cfg('storage_dir'), '/') . '/emails.log',
            date('c') . " PARA: $para\nASSUNTO: $assunto\n$texto\n\n", FILE_APPEND);
        return true;
    }
    return @mail($para, '=?UTF-8?B?' . base64_encode($assunto) . '?=', $texto, $cab);
}
