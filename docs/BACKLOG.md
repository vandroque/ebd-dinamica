# Backlog de Desenvolvimento — EBD Dinâmica

Derivado do Documento-Base v1.0 (julho/2026). Prioridade: P1 = essencial para o MVP, P2 = importante, P3 = pós-lançamento.

**Status possíveis:** ⬜ Pendente · 🔄 Em andamento · ✅ Concluído

---

## Fase 1 — Definição

| # | Item | Prioridade | Responsável | Status |
|---|------|-----------|-------------|--------|
| 1.1 | Definir o recorte do piloto (recomendação atual: iniciar com Adultos e expandir após validação) | P1 | Vanderlei | 🔄 |
| 1.2 | Referências curriculares definidas para o 3º trimestre de 2026: revistas de Adultos, Jovens e Adolescentes, mantidas apenas como pesquisa interna em `Materiais/` | P1 | Vanderlei | ✅ |
| 1.3 | Redigir declaração doutrinária oficial (evangélica, pentecostal, arminiana) | P1 | Vanderlei | ⬜ |
| 1.4 | Mapear materiais próprios × materiais que exigem autorização | P1 | Conteúdo/Jurídico | ⬜ |
| 1.5 | Aprovar modelo editorial padrão da lição (ver MODELO-EDITORIAL.md) | P1 | Vanderlei | 🔄 |
| 1.6 | Definir preço do plano fundador | P2 | Negócio | ⬜ |
| 1.7 | Definir limites de IA por plano | P2 | Negócio | ⬜ |

## Fase 2 — Protótipo

| # | Item | Prioridade | Responsável | Status |
|---|------|-----------|-------------|--------|
| 2.1 | Protótipo navegável: home, lição, premium, IA e biblioteca administrativa de materiais (`prototipo.html`) | P1 | Produto | ✅ |
| 2.2 | Validar protótipo com 3–5 professores | P1 | Produto | ⬜ |
| 2.3 | Ajustar protótipo com base no feedback | P2 | Produto | ⬜ |

## Fase 3 — Desenvolvimento (MVP)

### Infraestrutura
| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 3.1 | Escolher stack e hospedagem (VPS ou gerenciada, SSL, backups) | P1 | ⬜ |
| 3.2 | Configurar banco PostgreSQL (classes, trimestres, lições, tópicos, materiais, assinaturas) | P1 | ⬜ |
| 3.3 | Armazenamento externo de arquivos com links protegidos/temporários | P1 | ⬜ |
| 3.4 | Ambiente de testes separado de produção | P2 | ⬜ |

### Usuários e assinatura
| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 3.5 | Cadastro, login e recuperação de senha (e-mail e senha) | P1 | ⬜ |
| 3.6 | Integração com provedor de pagamento recorrente | P1 | ⬜ |
| 3.7 | Controle de assinatura (planos, status, cancelamento) | P1 | ⬜ |
| 3.8 | Login social | P3 | ⬜ |

### Conteúdo
| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 3.9 | Página inicial pública orientada à conversão | P1 | ⬜ |
| 3.10 | Catálogo de lições por classe e trimestre | P1 | ⬜ |
| 3.11 | Página pública da lição (prévia) + página premium | P1 | ⬜ |
| 3.12 | Downloads protegidos (slides, PDF, mapa mental) | P1 | ⬜ |
| 3.13 | Artigos gratuitos, FAQ, termos e privacidade | P2 | ⬜ |
| 3.14 | Favoritos e histórico do assinante | P2 | ⬜ |

### Assistente IA
| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 3.15 | Integração com API de modelo de linguagem + busca na base autorizada | P1 | ⬜ |
| 3.16 | Regras de resposta (doutrina, referências, declaração de incerteza) | P1 | ⬜ |
| 3.17 | Limites por plano e registro de consumo (usuário, lição, pergunta, custo) | P1 | ⬜ |
| 3.18 | Demonstração limitada da IA na área pública | P2 | ⬜ |
| 3.19 | Cache de respostas frequentes | P3 | ⬜ |

### Painel administrativo
| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 3.20 | CRUD de classes, trimestres e lições | P1 | ⬜ |
| 3.21 | Editor de conteúdo público e premium + upload de materiais | P1 | ⬜ |
| 3.22 | Associação de documentos à base da IA | P1 | ⬜ |
| 3.23 | Agendamento de publicação | P2 | ⬜ |
| 3.24 | Gestão de usuários, planos e assinaturas | P1 | ⬜ |
| 3.25 | Monitoramento (acessos, downloads, perguntas, custo de IA) | P2 | ⬜ |
| 3.26 | Registro de revisões (bíblica, doutrinária, pedagógica) | P2 | ⬜ |

## Fase 4 — Conteúdo

| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 4.1 | Produzir 4 lições completas seguindo o modelo editorial | P1 | ⬜ |
| 4.2 | Concluir 1 lição demonstrativa gratuita (estudo DOCX/PDF e slides existentes; mapa mental e adequação dos slides ao mínimo editorial pendentes) | P1 | 🔄 |
| 4.3 | Revisão bíblica, doutrinária, pedagógica, ortográfica e autoral de cada lição | P1 | ⬜ |
| 4.4 | Inserir arquivos revisados na base da IA e testar perguntas críticas | P1 | ⬜ |

## Fase 5 — Validação

| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 5.1 | Convidar professores para teste e entrevistas | P1 | ⬜ |
| 5.2 | Validar preço, benefícios e limites de IA | P1 | ⬜ |
| 5.3 | Corrigir conteúdo e produto com base no feedback | P1 | ⬜ |

## Fase 6 — Lançamento

| # | Item | Prioridade | Status |
|---|------|-----------|--------|
| 6.1 | Lançar plano fundador | P1 | ⬜ |
| 6.2 | Divulgação (igrejas, redes, indicações) | P1 | ⬜ |
| 6.3 | Ativar rotina editorial semanal (10 etapas do processo) | P1 | ⬜ |
| 6.4 | Acompanhar indicadores: conversão, ativação, retenção 30/60/90, uso da IA | P1 | ⬜ |

---

## Itens explicitamente fora do MVP (P3 / futuro)
Aplicativo móvel · comunidade e fórum · certificados · marketplace de professores · gerador automático de apresentações · gestão avançada para igrejas · biblioteca histórica completa · programa de afiliados.
