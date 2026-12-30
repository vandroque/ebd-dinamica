# EBD Dinâmica · Portal de estudos · Instalação na HostGator

Versão 1.3 · dezembro de 2026 · PHP 8.1+ e MySQL (sem bibliotecas externas)

A partir da 1.3 o portal é o site inteiro, na raiz de ebd-dinamica.com.br, e a publicação é feita pelo GitHub (veja "Publicação automática pelo GitHub" abaixo). Se o portal hoje está em ebd-dinamica.com.br/portal, siga "Mudar o portal de /portal para a raiz".

## O que tem no repositório

```
public_html/   páginas do portal (vão para o public_html do site)
ebd-app/       código interno e configuração (fica FORA do public_html)
sql/schema.sql estrutura do banco (instalação nova)
sql/atualizacao-v1.1.sql  só para quem já instalou a versão 1
```

Os PPTX e PDF enviados ficam em `/home/SEU_USUARIO/ebd-storage/arquivos`, também fora do public_html.

Os slides e PDFs ficam fora do public_html. Só são entregues pelo download.php, depois de conferir login e assinatura ativa. Ninguém consegue baixar por um link direto.

## Passo a passo

1. **Versão do PHP**: cPanel > "Selecionar versão do PHP" (ou "MultiPHP Manager"), escolha 8.1, 8.2 ou 8.3 para o domínio. Deixe as extensões `pdo_mysql`, `curl`, `mbstring`, `fileinfo` e `iconv` ativas.

2. **Banco de dados**: cPanel > "Bancos de dados MySQL":
   - crie o banco (ex.: `seuusuario_ebd`);
   - crie um usuário com senha forte;
   - adicione o usuário ao banco com TODOS os privilégios.
   Depois, phpMyAdmin > selecione o banco > Importar > `sql/schema.sql`.

3. **Enviar os arquivos** (Gerenciador de Arquivos do cPanel):
   - o conteúdo de `public_html/` vai para dentro do `public_html` do domínio (inclui os arquivos ocultos `.htaccess` e `.user.ini`; ative "Mostrar arquivos ocultos");
   - a pasta `ebd-app/` vai para a sua pasta inicial, ao lado do public_html: `/home/SEU_USUARIO/ebd-app` (pode ser renomeada para `portal`; o site encontra os dois nomes);
   - crie `/home/SEU_USUARIO/ebd-storage/arquivos` com permissão 755.
   - **Apague do servidor a pasta `.git` e o protótipo antigo** que estão hoje no public_html.

4. **Configuração**: em `/home/SEU_USUARIO/ebd-app/`, copie `config.exemplo.php` para `config.php` e preencha:
   - `base_url`: `https://ebd-dinamica.com.br`
   - dados do banco (passo 2)
   - `storage_dir`: `/home/SEU_USUARIO/ebd-storage`
   - valor da assinatura
   - bloco `pagamento`: chave Pix e WhatsApp que recebe os comprovantes. Sem eles a página Assinatura avisa que o Pix está sendo configurado;
   - comece com `'modo' => 'teste'` no Mercado Pago, se for usá-lo, para conferir tudo sem cobrança.

5. **Instalação**: acesse `https://ebd-dinamica.com.br/instalar.php`, confira os itens e crie o administrador. **Depois apague o `instalar.php` do servidor.**

6. **Primeira lição**: entre com o administrador > Administração > Nova lição. Preencha, anexe o PPTX (e o PDF, se tiver), escolha "Publicar na data abaixo" e salve. Para agendar, coloque uma data futura em "Publicar em".

## Publicação automática (versão 1.1)

Toda segunda-feira o Claude prepara o estudo e os slides da lição do domingo seguinte e grava tudo no repositório privado `ebd-dinamica-conteudo` no GitHub. O portal busca esse repositório de hora em hora, cria a lição como **rascunho** e manda um e-mail avisando. Nada vai ao ar sem a sua aprovação.

### Se você já instalou a versão 1

phpMyAdmin > selecione o banco > Importar > `sql/atualizacao-v1.1.sql`. Depois envie por cima os arquivos novos de `ebd-app/` e `public_html/` (o seu `config.php` não vem no pacote e continua como está).

### 1. Token de leitura do GitHub

1. Entre em https://github.com/settings/personal-access-tokens/new (Fine-grained token).
2. Nome: `portal-ebd`. Validade: 1 ano (anote para renovar).
3. Repository access: **Only select repositories** > `ebd-dinamica-conteudo`.
4. Permissions > Repository permissions > **Contents: Read-only**. Nada mais.
5. Gere e copie o token (`github_pat_...`).

Esse token só consegue ler aquele repositório. Mesmo que vaze, ninguém altera nada com ele.

### 2. Configuração

No `config.php`, acrescente (o modelo está no `config.exemplo.php`):

```php
'importacao' => [
    'fonte'        => 'github',
    'github_repo'  => 'vandroque/ebd-dinamica-conteudo',
    'github_branch' => 'main',
    'github_token' => 'github_pat_...cole aqui...',
    'avisar_email' => true,
],
```

### 3. Tarefa agendada (cron) no cPanel

cPanel > **Trabalhos Cron** (Cron Jobs) > Adicionar (troque `ebd-app` por `portal` se você renomeou a pasta):

- Configuração comum: **Uma vez por hora** (`0 * * * *`)
- Comando:

```
/usr/local/bin/php /home/SEU_USUARIO/ebd-app/cron-importar.php >/dev/null 2>&1
```

Para testar sem esperar a hora cheia, use o botão **Buscar lições novas agora** no Painel da administração.

### 4. Aprovar as lições

Quando chegar o e-mail "Nova lição aguardando revisão":

1. Administração > **Revisar rascunhos**.
2. Clique em **Ver** e leia o estudo; baixe o PPTX e confira os slides.
3. Escolha:
   - **Aprovar e agendar**: publica sozinho no sábado anterior à aula, às 8h;
   - **Publicar agora**: vai ao ar na hora;
   - **Editar**: corrige algo antes de aprovar.
4. Se precisar tirar do ar, use **voltar a rascunho**.

Se o Claude corrigir uma lição que ainda está em rascunho, o portal atualiza sozinho. Lição já publicada nunca é alterada pela automação; mudanças nela só pelo botão Editar.

## Mercado Pago (assinatura recorrente)

1. Em https://www.mercadopago.com.br/developers, crie uma aplicação (produto: Assinaturas).
2. **Credenciais de produção**: copie o Access Token (`APP_USR-...`) para `mercadopago.access_token`.
3. **Webhooks**: em "Webhooks", cadastre a URL `https://ebd-dinamica.com.br/webhook-mp.php`, marque o evento **Planos e assinaturas** e copie a **assinatura secreta** para `mercadopago.webhook_secret`.
4. Faça um teste real com um cartão seu e o menor valor possível, antes de divulgar. Confira:
   - depois de pagar, você volta para "Minha conta" com a assinatura "Ativa";
   - em Administração > Painel aparece o aviso do Mercado Pago com "ok";
   - o cancelamento em "Minha conta" também aparece cancelado no Mercado Pago.
5. Troque `'modo' => 'teste'` por `'modo' => 'producao'`.

Situações da assinatura: o acesso fica liberado enquanto o Mercado Pago informar a assinatura como autorizada (`authorized`). Se um pagamento falhar e o Mercado Pago pausar ou cancelar, o webhook atualiza o portal e o acesso é suspenso automaticamente.

## E-mail (recuperação de senha)

O portal usa o `mail()` da HostGator. Crie a conta `nao-responda@seudominio` no cPanel e use esse endereço em `email_remetente`, para os e-mails não caírem no spam.

## Formatação dos estudos

No editor da lição:

```
## Título de seção
### Subtítulo
**negrito**  *itálico*
> “prossigo para o alvo” (Fp 3.14)     ← citação bíblica em destaque
- item de lista
1. item numerado
[texto do link](https://endereco)
```

Linha em branco separa parágrafos. HTML não é aceito, por segurança.

## Segurança já incluída

- Senhas com hash (bcrypt) e limite de tentativas de login.
- Proteção contra CSRF em todos os formulários.
- Sessão com cookie HttpOnly e SameSite.
- Arquivos fora da pasta pública e validação do tipo real do arquivo no envio.
- Notificações do Mercado Pago aceitas só com assinatura HMAC válida.
- Bloqueio de arquivos ocultos (.git, .env) e de listagem de pastas.

## Pendências antes de abrir ao público

- Revisar o texto de `termos.php` (modelo inicial) com um advogado.
- Fazer o teste real de pagamento descrito acima.
- Ativar o SSL (AutoSSL do cPanel) antes de qualquer cadastro.

## Publicação automática pelo GitHub

Na HostGator, ebd-dinamica.com.br é um domínio adicional: as páginas ficam na pasta `ebd-dinamica.com.br`, na raiz da conta, e não no `public_html`, que é de outro site. A Action "Publicar na HostGator" (`.github/workflows/publicar-hostgator.yml`) envia o conteúdo de `public_html/` do repositório para `ebd-dinamica.com.br/` no servidor e `ebd-app/` para `ebd-app/`, por FTP, sempre que a branch `main` muda nessas pastas. O `config.php` do servidor e o `instalar.php` nunca são enviados nem apagados.

1. No cPanel > **Contas FTP**, use uma conta cuja pasta (Diretório) seja a raiz da conta, a que contém `ebd-dinamica.com.br`, `ebd-app` e `public_html`.
2. No GitHub, repositório `ebd-dinamica` > **Settings > Secrets and variables > Actions > New repository secret**, crie:
   - `FTP_SERVIDOR`: o servidor FTP que o cPanel mostra (ex.: `ftp.ebd-dinamica.com.br`)
   - `FTP_USUARIO`: o usuário de FTP
   - `FTP_SENHA`: a senha desse usuário
3. Se a pasta do código no servidor se chama `portal` e não `ebd-app`, crie em **Variables** a variável `FTP_PASTA_APP` com o valor `portal/`. Se o FTP recusar conexão segura, crie `FTP_PROTOCOLO` com o valor `ftp`.
4. Aba **Actions > Publicar na HostGator > Run workflow** para a primeira publicação. Depois disso, cada mudança aprovada na `main` publica sozinha.

A senha fica só nos Secrets do GitHub: ninguém a vê depois de salva, nem nos registros da Action.

## Mudar o portal de /portal para a raiz

1. Faça um backup da pasta `ebd-dinamica.com.br` pelo Gerenciador de Arquivos (Compactar).
2. Confira o `config.php` do servidor: `base_url` deve ser `https://ebd-dinamica.com.br`, sem `/portal`, e o bloco `pagamento` deve ter a chave Pix e o WhatsApp.
3. Rode a primeira publicação (passo 4 acima). As páginas do portal passam a abrir em ebd-dinamica.com.br.
4. A publicação troca o `.htaccess` da pasta `ebd-dinamica.com.br`. Se o cPanel guardava ali a versão do PHP, abra **cPanel > MultiPHP Manager** (ou "Selecionar versão do PHP") e escolha de novo 8.1 ou mais nova para o domínio; isso regrava o bloco da versão.
5. Abra o site, entre com o administrador e confira o Painel.
6. Apague de dentro de `ebd-dinamica.com.br` (nunca do `public_html`, que é de outro site): a pasta `portal` antiga, o `index.html` e o `prototipo.html` do protótipo, as pastas `site` e `ebd-dinamica` e qualquer pasta `.git`. Depois disso, quem abrir os endereços antigos de /portal é levado para a página certa.
7. Se o cron usa `/home/SEU_USUARIO/portal/cron-importar.php`, ele continua igual se a pasta do código seguir com esse nome.
