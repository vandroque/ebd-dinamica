<?php
declare(strict_types=1);

/*
 * Integração com Assinaturas do Mercado Pago (API "preapproval").
 * Documentação: https://www.mercadopago.com.br/developers/pt/docs/subscriptions
 */

function mp_modo_teste(): bool
{
    return cfg('mercadopago.modo') === 'teste';
}

function mp_api(string $metodo, string $caminho, ?array $corpo = null): array
{
    $ch = curl_init('https://api.mercadopago.com' . $caminho);
    $cab = [
        'Authorization: Bearer ' . cfg('mercadopago.access_token'),
        'Content-Type: application/json',
    ];
    if ($metodo === 'POST') {
        $cab[] = 'X-Idempotency-Key: ' . bin2hex(random_bytes(16));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $cab,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($corpo !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($corpo, JSON_UNESCAPED_UNICODE));
    }
    $resp = curl_exec($ch);
    $cod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    $dados = is_string($resp) ? (json_decode($resp, true) ?: []) : [];
    if ($cod < 200 || $cod >= 300) {
        throw new RuntimeException("Mercado Pago respondeu $cod: " . ($dados['message'] ?? $erro ?: 'erro desconhecido'));
    }
    return $dados;
}

/** Cria a assinatura e devolve o endereço de pagamento (init_point). */
function mp_criar_assinatura(array $usuario): string
{
    $valor = (float)cfg('assinatura.valor');
    if (mp_modo_teste()) {
        q("INSERT INTO assinaturas (usuario_id, mp_preapproval_id, status, valor, proximo_pagamento)
           VALUES (?, ?, 'authorized', ?, DATE_ADD(NOW(), INTERVAL 1 MONTH))",
           [$usuario['id'], 'TESTE-' . bin2hex(random_bytes(6)), $valor]);
        return url('conta.php?assinatura=teste');
    }
    $r = mp_api('POST', '/preapproval', [
        'reason' => (string)cfg('assinatura.nome'),
        'external_reference' => 'usuario-' . $usuario['id'],
        'payer_email' => $usuario['email'],
        'back_url' => url('conta.php?retorno=mp'),
        'status' => 'pending',
        'auto_recurring' => [
            'frequency' => 1,
            'frequency_type' => 'months',
            'transaction_amount' => $valor,
            'currency_id' => 'BRL',
        ],
    ]);
    if (empty($r['id']) || empty($r['init_point'])) {
        throw new RuntimeException('Resposta inesperada do Mercado Pago.');
    }
    q("INSERT INTO assinaturas (usuario_id, mp_preapproval_id, status, valor) VALUES (?, ?, 'pendente', ?)",
      [$usuario['id'], $r['id'], $valor]);
    return $r['init_point'];
}

/** Consulta a assinatura no Mercado Pago e atualiza o banco. */
function mp_sincronizar(string $preapprovalId): ?string
{
    if (str_starts_with($preapprovalId, 'TESTE-')) {
        return null;
    }
    $r = mp_api('GET', '/preapproval/' . rawurlencode($preapprovalId));
    $status = (string)($r['status'] ?? '');
    $prox = !empty($r['next_payment_date']) ? date('Y-m-d H:i:s', strtotime($r['next_payment_date'])) : null;
    $existe = q1('SELECT id FROM assinaturas WHERE mp_preapproval_id = ?', [$preapprovalId]);
    if ($existe) {
        q('UPDATE assinaturas SET status = ?, proximo_pagamento = ? WHERE id = ?', [$status, $prox, $existe['id']]);
    } elseif (preg_match('/^usuario-(\d+)$/', (string)($r['external_reference'] ?? ''), $m)) {
        q('INSERT INTO assinaturas (usuario_id, mp_preapproval_id, status, valor, proximo_pagamento) VALUES (?,?,?,?,?)',
          [(int)$m[1], $preapprovalId, $status, (float)($r['auto_recurring']['transaction_amount'] ?? 0), $prox]);
    }
    return $status;
}

function mp_cancelar(array $assinatura): void
{
    if (!str_starts_with((string)$assinatura['mp_preapproval_id'], 'TESTE-')) {
        mp_api('PUT', '/preapproval/' . rawurlencode((string)$assinatura['mp_preapproval_id']), ['status' => 'cancelled']);
    }
    q("UPDATE assinaturas SET status = 'cancelled' WHERE id = ?", [$assinatura['id']]);
}

/** Valida a assinatura (x-signature) das notificações do Mercado Pago. */
function mp_webhook_valido(string $dataId): bool
{
    $segredo = (string)cfg('mercadopago.webhook_secret');
    $assin = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $reqId = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    if ($segredo === '' || $assin === '') {
        return false;
    }
    $partes = [];
    foreach (explode(',', $assin) as $p) {
        [$k, $v] = array_map('trim', explode('=', $p, 2) + [1 => '']);
        $partes[$k] = $v;
    }
    if (empty($partes['ts']) || empty($partes['v1'])) {
        return false;
    }
    $manifesto = 'id:' . strtolower($dataId) . ';request-id:' . $reqId . ';ts:' . $partes['ts'] . ';';
    return hash_equals(hash_hmac('sha256', $manifesto, $segredo), $partes['v1']);
}
