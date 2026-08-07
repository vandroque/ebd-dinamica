# EBD Dinâmica

Protótipo de uma plataforma de preparação e apoio a professores da Escola Bíblica Dominical, com conteúdo semanal, recursos didáticos e uma futura experiência de assistência por IA.

## Estado atual

- Protótipo navegável e responsivo em HTML, sem dependências de build.
- Catálogo ilustrativo para Adultos, Jovens e Adolescentes.
- Lição demonstrativa de Adultos com estudo em DOCX/PDF e apresentação editável.
- Downloads reais do PDF e da apresentação disponíveis no protótipo.
- Assistente apenas simulado, com respostas pré-configuradas.
- Área administrativa para organizar e adicionar materiais durante a sessão do navegador.
- Mapa mental, revisão editorial completa e testes críticos da base de IA ainda pendentes.

As referências curriculares atuais são as revistas de professores de Adultos, Jovens e Adolescentes do 3º trimestre de 2026. As três cópias ficam exclusivamente em `Materiais/`, como pesquisa interna protegida e ignorada pelo Git.

O estado detalhado e as decisões em aberto estão em [BACKLOG.md](BACKLOG.md). Os critérios obrigatórios de produção estão em [MODELO-EDITORIAL.md](MODELO-EDITORIAL.md).

## Executar o protótipo

Abra `prototipo.html` diretamente no navegador ou, para testar downloads e navegação em um servidor local, execute:

```powershell
python -m http.server 8765 --bind 127.0.0.1
```

Depois acesse `http://127.0.0.1:8765/prototipo.html`.

## Estrutura

```text
assets/                 Imagens usadas pelo protótipo
licoes/licao-05/        Entregáveis da lição demonstrativa
Materiais/              Pesquisa interna ignorada pelo Git; não publicar
BACKLOG.md              Fases, prioridades e status
MODELO-EDITORIAL.md     Padrão obrigatório das lições
Projeto_Base_*.docx     Visão e escopo inicial do produto
prototipo.html          Experiência navegável do produto
```

## Critérios antes de publicar

Uma lição só deve ser marcada como concluída após cumprir o modelo editorial, incluir todos os recursos mínimos e passar pelas revisões bíblica, doutrinária, pedagógica, textual e autoral. Arquivos da pasta `Materiais/` servem apenas como referência interna e não podem ser expostos no site ou versionados.
