<?php
declare(strict_types=1);

function usuario_atual(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q1('SELECT id, nome, email, papel FROM usuarios WHERE id = ?', [(int)$_SESSION['uid']]);
            if (!$u) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $u;
}

function e_admin(): bool
{
    $u = usuario_atual();
    return $u !== null && $u['papel'] === 'admin';
}

function exigir_login(): array
{
    $u = usuario_atual();
    if (!$u) {
        $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI'] ?? '/';
        flash('Entre na sua conta para continuar.', 'aviso');
        redirecionar('entrar.php');
    }
    return $u;
}

function exigir_admin(): array
{
    $u = exigir_login();
    if ($u['papel'] !== 'admin') {
        http_response_code(403);
        exit('Acesso restrito à administração.');
    }
    return $u;
}

function entrar_como(int $uid): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $uid;
    q('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?', [$uid]);
}

/** Assinatura que dá acesso: autorizada no Mercado Pago. */
function assinatura_vigente(int $uid): ?array
{
    return q1('SELECT * FROM assinaturas WHERE usuario_id = ? AND ' . SQL_ASSINATURA_VIGENTE . '
               ORDER BY atualizado_em DESC LIMIT 1', [$uid]);
}

/* Assinatura vigente: autorizada e, se for Pix manual, ainda dentro do prazo liberado. */
const SQL_ASSINATURA_VIGENTE = "status = 'authorized' AND (COALESCE(mp_preapproval_id, '') NOT LIKE 'PIX-%' OR proximo_pagamento >= NOW())";

/* Pagamento manual por Pix: o membro paga, envia o comprovante pelo WhatsApp e o administrador libera. */
function pagamento_pix(): bool
{
    return cfg('pagamento.metodo', 'pix') === 'pix';
}

/* A chave Pix e o WhatsApp ficam só no config.php do servidor, nunca no código. */
function pix_chave(): string
{
    return trim((string)cfg('pagamento.pix_chave', ''));
}

function pix_whatsapp(): string
{
    return preg_replace('/\D/', '', (string)cfg('pagamento.whatsapp', ''));
}

/** O Pix só pode ser oferecido quando a chave e o WhatsApp estão configurados. */
function pix_configurado(): bool
{
    return pix_chave() !== '' && strlen(pix_whatsapp()) >= 10;
}

function assinatura_e_pix(?array $a): bool
{
    return $a !== null && str_starts_with((string)($a['mp_preapproval_id'] ?? ''), 'PIX-');
}

/** Libera (ou prorroga) o acesso por Pix. Devolve a nova data-limite. */
function liberar_pix(int $uid, int $meses): string
{
    $meses = max(1, min(24, $meses));
    $atual = q1("SELECT * FROM assinaturas WHERE usuario_id = ? AND mp_preapproval_id LIKE 'PIX-%' AND " . SQL_ASSINATURA_VIGENTE . ' ORDER BY proximo_pagamento DESC LIMIT 1', [$uid]);
    $base = $atual ? new DateTime($atual['proximo_pagamento']) : new DateTime('today 23:59:59');
    $base->modify("+$meses month");
    $ate = $base->format('Y-m-d 23:59:59');
    if ($atual) {
        q('UPDATE assinaturas SET proximo_pagamento = ? WHERE id = ?', [$ate, $atual['id']]);
    } else {
        q("INSERT INTO assinaturas (usuario_id, mp_preapproval_id, status, valor, proximo_pagamento) VALUES (?, ?, 'authorized', ?, ?)",
          [$uid, 'PIX-' . $uid . '-' . bin2hex(random_bytes(6)), (float)cfg('assinatura.valor') * $meses, $ate]);
    }
    return $ate;
}

function revogar_pix(int $uid): void
{
    q("UPDATE assinaturas SET status = 'cancelled' WHERE usuario_id = ? AND mp_preapproval_id LIKE 'PIX-%' AND status = 'authorized'", [$uid]);
}

function ultima_assinatura(int $uid): ?array
{
    return q1('SELECT * FROM assinaturas WHERE usuario_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
}

function tem_acesso_completo(): bool
{
    $u = usuario_atual();
    if (!$u) {
        return false;
    }
    return $u['papel'] === 'admin' || assinatura_vigente((int)$u['id']) !== null;
}

/* Limite simples de tentativas de login: 8 por e-mail+IP a cada 15 minutos. */
function tentativas_excedidas(string $email): bool
{
    $chave = hash('sha256', strtolower($email) . '|' . ip_cliente());
    q('DELETE FROM login_tentativas WHERE criado_em < (NOW() - INTERVAL 1 DAY)');
    $n = (int)q("SELECT COUNT(*) FROM login_tentativas WHERE chave = ? AND criado_em > (NOW() - INTERVAL 15 MINUTE)", [$chave])->fetchColumn();
    return $n >= 8;
}

function registrar_tentativa(string $email): void
{
    q('INSERT INTO login_tentativas (chave) VALUES (?)', [hash('sha256', strtolower($email) . '|' . ip_cliente())]);
}

function limpar_tentativas(string $email): void
{
    q('DELETE FROM login_tentativas WHERE chave = ?', [hash('sha256', strtolower($email) . '|' . ip_cliente())]);
}

function status_rotulo(?string $s): string
{
    return [
        'authorized' => 'Ativa',
        'pendente'   => 'Aguardando pagamento',
        'pending'    => 'Aguardando pagamento',
        'paused'     => 'Pausada',
        'cancelled'  => 'Cancelada',
        'expirada'   => 'Vencida',
    ][$s ?? ''] ?? 'Sem assinatura';
}
