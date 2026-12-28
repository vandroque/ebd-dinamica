<?php
// Copie este arquivo para config.php e preencha. Nunca publique o config.php.
return [
    'site_nome'   => 'EBD Dinâmica',
    'site_slogan' => 'Estudos semanais para a Escola Bíblica Dominical',
    // Endereço público do portal, sem barra no final. Ex.: https://ebd-dinamica.com.br
    // As páginas descobrem sozinhas se estão na raiz ou numa subpasta; este valor é
    // usado nos e-mails enviados pelo cron. Com o portal na raiz, deixe sem "/portal".
    'base_url'    => 'https://ebd-dinamica.com.br',

    'db' => [
        'host' => 'localhost',
        'nome' => 'usuario_ebd',      // nome do banco criado no cPanel
        'usuario' => 'usuario_ebd',   // usuário do banco
        'senha' => 'TROQUE-AQUI',
    ],

    // Pasta FORA do public_html onde ficam os PPTX e PDF enviados.
    // Na HostGator: /home/SEU_USUARIO_CPANEL/ebd-storage
    'storage_dir' => '/home/SEU_USUARIO_CPANEL/ebd-storage',
    'upload_max_mb' => 50,

    'assinatura' => [
        'nome'  => 'Assinatura EBD Dinâmica',
        'valor' => 19.90,           // valor mensal em reais
        'descricao' => 'Estudo completo de todas as lições e download dos slides em PPTX.',
    ],

    // Forma de pagamento. 'pix' = Pix manual: o membro paga, manda o comprovante
    // pelo WhatsApp e você libera em Administração > Membros. 'mercadopago' = assinatura recorrente.
    'pagamento' => [
        'metodo'    => 'pix',
        'pix_chave' => 'COLE-AQUI-A-CHAVE-PIX',
        // WhatsApp que recebe os comprovantes, com DDI e DDD, só números. Ex.: 5511999999999
        'whatsapp'  => '55DDDNUMERO',
    ],

    'mercadopago' => [
        // 'teste' = simula a assinatura sem cobrar (use só para conferir o portal).
        // 'producao' = usa o Mercado Pago de verdade.
        'modo' => 'producao',
        'access_token'   => 'APP_USR-TROQUE-AQUI',
        // Chave secreta do webhook (Mercado Pago > Suas integrações > Webhooks)
        'webhook_secret' => 'TROQUE-AQUI',
    ],

    // Importação automática do conteúdo semanal (repositório privado no GitHub)
    'importacao' => [
        'fonte' => 'github',
        'github_repo' => 'vandroque/ebd-dinamica-conteudo',
        'github_branch' => 'main',
        // Token "fine-grained" do GitHub, só leitura (Contents: Read-only) neste repositório
        'github_token' => 'github_pat_TROQUE-AQUI',
        // E-mails que recebem o aviso de lições novas (vazio = todos os administradores)
        'avisar_email' => '',
    ],

    'email_remetente' => 'nao-responda@ebd-dinamica.com.br',
    'debug' => false,
];
