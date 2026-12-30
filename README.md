# EBD Dinâmica

Portal de estudos semanais para professores da Escola Bíblica Dominical, em ebd-dinamica.com.br. PHP 8.1+ e MySQL, sem bibliotecas externas, hospedado na HostGator.

## Estrutura

```text
public_html/      páginas do portal (vão para a pasta ebd-dinamica.com.br no servidor)
  admin/          painel: lições, rascunhos, membros e liberação do Pix
ebd-app/          código interno e config.php (fica FORA do public_html)
sql/              estrutura do banco (schema.sql) e atualizações
docs/             instalação, backlog, modelo editorial e documento-base
arquivo/prototipo protótipo HTML de 2026 (fora do ar, só para consulta)
.github/workflows publicação automática na HostGator por FTP
```

O conteúdo semanal (estudos e slides) fica no repositório privado `vandroque/ebd-dinamica-conteudo`. O portal busca esse repositório de hora em hora pelo cron e cria as lições como rascunho para aprovação.

## Publicação

Cada mudança que entra na branch `main` em `public_html/` ou `ebd-app/` é enviada para a HostGator pela Action "Publicar na HostGator". Ela também pode ser rodada à mão na aba Actions. Os dados do FTP ficam em Secrets do repositório; o passo a passo está em [docs/INSTALACAO.md](docs/INSTALACAO.md#publicação-automática-pelo-github).

Nunca vão para o repositório: `ebd-app/config.php` (senhas, token, chave Pix) e as revistas de referência.

## Testar localmente

Com PHP 8.1+ e MySQL: importe `sql/schema.sql`, copie `ebd-app/config.exemplo.php` para `ebd-app/config.php`, preencha e rode

```bash
php -S 127.0.0.1:8080 -t public_html
```
