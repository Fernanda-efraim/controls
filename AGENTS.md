# AGENTS.md — Regras do projeto EnemFlow

Este arquivo define as regras para qualquer pessoa ou agente que altere este repositório. Leia antes de mexer no código.

## 1. Projeto

**EnemFlow** — sistema de acompanhamento do ENEM com áreas fixas, questões, planos de estudo, cronograma e redações.

- Roda no XAMPP em `http://localhost/controls/`.
- Escopo atual: F1–F15 do `PRODUCT.md` mais a expansão descrita na Etapa 14 do `PLANO.md`.
- Multiusuário: cada aluno vê apenas os próprios dados.
- Público leigo: interface simples, direta e responsiva.

## 2. Tecnologias permitidas

| Permitido | Uso |
|---|---|
| PHP 8.x nativo | Backend: sessão, validação e CRUD |
| MySQL/MariaDB (XAMPP) | Única fonte de armazenamento |
| HTML5 + CSS3 | Páginas e layout responsivo |
| JavaScript ES6 (`fetch`/DOM) | Validação, confirmação, exclusão e filtros sem recarregar |
| FlyonUI v1.3.1 (exceção aprovada) | Componentes visuais via CSS compilado local em `assets/css/flyonui.css` |

**Proibido:** frameworks PHP (Laravel, Symfony), frameworks/bibliotecas JS (jQuery, React, Vue), pacotes Composer, ORM, frameworks CSS (Bootstrap, Tailwind), APIs externas, `localStorage`, Service Worker/offline, exportação de arquivos.

**Exceção do FlyonUI:** aprovada pelo responsável do projeto. Usar somente o CSS compilado local (`assets/css/flyonui.css`), sem Node, Tailwind ou CDN. As classes do FlyonUI complementam o `assets/css/estilo.css`, que continua sendo a fonte dos tokens e ajustes do DESIGN.md. Essa exceção não autoriza outros frameworks CSS nem bibliotecas JS.

Se a solução exigir algo fora desta lista, está fora do escopo.

## 3. Estrutura de arquivos

```
controls/
├── index.php                 # logado → dashboard.php; senão → login.php
├── login.php
├── cadastro.php
├── logout.php
├── dashboard.php             # lista + estatísticas + filtros
├── materias.php              # áreas fixas do ENEM (leitura) com resumo e conteúdos
├── questao.php               # registrar / editar questão (conteúdo opcional)
├── planos.php                # criar, listar, mudar status e excluir planos
├── cronograma.php            # itens do cronograma de um plano (?plano=ID)
├── redacoes.php              # registrar / editar / excluir redações (5 competências)
├── conta.php                 # perfil, senha e exclusão da própria conta
├── usuarios.php              # lista de cadastros (somente administrador)
├── api/
│   ├── dashboard.php         # JSON: lista + estatísticas (área, período, ordem)
│   └── excluir-questao.php   # JSON: exclui (POST + CSRF) e devolve estatísticas
├── includes/
│   ├── config.example.php    # modelo de configuração (versionado)
│   ├── config.php            # credenciais reais (fora do git)
│   ├── db.php                # conexão PDO
│   ├── auth.php              # session_start, require_login, require_admin, CSRF
│   ├── funcoes.php           # e(), redirecionar(), helpers de período, status e datas
│   ├── consultas.php         # consultas PDO de usuário, áreas, edições, questões, planos, cronograma e redações
│   ├── head.php              # <head>, CSS e cabeçalho comum
│   └── footer.php            # rodapé + JS
├── assets/
│   ├── css/flyonui.css       # FlyonUI v1.3.1 compilado localmente (exceção aprovada)
│   ├── css/estilo.css        # tokens do DESIGN.md e ajustes do app
│   └── js/dashboard.js
├── design/
│   └── telas/                # imagens de referência do DESIGN.md (não usadas pelo app)
├── sql/
│   ├── schema.sql
│   ├── migracao-v2.sql       # migração única do modelo antigo (matérias) para áreas
│   └── seed.sql              # usuário padrão + 2 contas de teste + áreas, planos, questões e redações
├── AGENTS.md
├── PLANO.md
├── NAVEGACAO.md
├── DESIGN.md
├── .gitignore
└── README.md
```

Regras:
- Uma página = um arquivo `.php` na raiz.
- Endpoints JSON ficam em `api/`.
- Código compartilhado fica em `includes/`.
- Nada de lógica de banco duplicada nos endpoints: usar `includes/db.php` e helpers.
- Links e redirecionamentos relativos à pasta `/controls/`.

## 4. Convenções de código

### PHP
- Indentação de 4 espaços; UTF-8; sem tag de fechamento `?>`.
- Funções e variáveis em português, `snake_case` (`buscar_questoes`, `$usuario_id`).
- Um arquivo, uma responsabilidade; funções curtas.
- `require_once` com caminhos via `__DIR__`.
- Toda saída HTML passa por `e()` de `includes/funcoes.php`.
- Criar/excluir somente via `POST`, nunca via `GET`.
- Página interna começa com `require_login()`.
- A área administrativa começa com `require_admin()`.
- Redirecionar com `header('Location: ...'); exit;`.

### SQL
- Tabelas e colunas em `snake_case` e português (`usuarios`, `questoes`, `usuario_id`, `acertou`, `data_registro`).
- Charset `utf8mb4`; engine InnoDB.
- Sempre PDO com prepared statements e parâmetros `:nome`; nunca concatenar valores.
- Toda consulta de dados do aluno filtra por `usuario_id` da sessão.
- Áreas e edições do ENEM são fixas no banco: o aluno apenas as referencia, nunca cria nem exclui.
- Excluir plano remove os itens do cronograma; excluir a conta remove planos, questões e redações em cascata.

### JavaScript
- `camelCase`; sem variáveis globais; um arquivo `assets/js/dashboard.js`.
- `fetch` com `credentials: 'same-origin'`; tratar resposta JSON e erro.
- Inserir dados do usuário com `textContent`, nunca com `innerHTML`.

### CSS
- Classes em `kebab-case`; mobile-first; `!important` só com motivo.
- Acerto = verde; erro = vermelho.
- Classes do FlyonUI (`card`, `btn`, `input`, `select`…) são permitidas; cores, espaçamento e componentes próprios ficam no `estilo.css`.

### Formulários
- Validação no JS e no PHP (mensagem do servidor prevalece).
- Token CSRF obrigatório em todo POST.
- Mensagens de erro curtas, em português.

## 5. Segredos e credenciais

- `includes/config.php` guarda host, banco, usuário e senha e **nunca** é versionado (está no `.gitignore`).
- `includes/config.example.php` é o modelo versionado, sem valores reais.
- Nunca commitar senha, token, chave ou dump com dados reais.
- Nunca embutir token em URL de remote, arquivo, print ou commit.
- Se um segredo vazar: revogar imediatamente, gerar outro, limpar o histórico (ou recriar o repositório) e avisar.
- O remote configurado é `https://github.com/Fernanda-efraim/controls.git`, sem token embutido. Se algum token aparecer no histórico ou em um remote, revogar e limpar o histórico.

## 6. Banco de dados

| Tabela | Colunas | Regras |
|---|---|---|
| `usuarios` | `id`, `nome`, `email` (UNIQUE), `perfil`, `senha_hash`, `criado_em` | `perfil` `aluno` ou `admin`; senha com `password_hash`; email único |
| `areas_enem` | `id`, `nome` (UNIQUE), `descricao`, `criado_em` | Fixas: Linguagens, Humanas, Natureza e Matemática; o aluno não cria nem exclui |
| `edicoes_enem` | `id`, `ano`, `nome`, `data_prova`, `criado_em` | UNIQUE(`ano`, `nome`); edições de referência (ENEM 2024, 2025, 2026) |
| `planos_estudos` | `id`, `usuario_id` (FK), `edicao_id` (FK), `nome`, `objetivo`, `data_inicio`, `data_fim`, `status`, timestamps | `status` `rascunho` → `ativo` → `concluido` → `arquivado`; plano concluído/arquivado é somente leitura |
| `itens_cronograma` | `id`, `plano_id` (FK), `area_id` (FK), `assunto`, `descricao`, `data_prevista`, `duracao_prevista`, `status`, `concluido_em`, timestamps | `status` `pendente` ↔ `concluido`/`cancelado`; `ON DELETE CASCADE` do plano |
| `questoes` | `id`, `usuario_id` (FK), `area_id` (FK), `edicao_id` (FK, opcional), `assunto`, `enunciado`, `alternativa_a..e`, `resposta_correta`, `resposta_marcada`, `acertou` TINYINT(1), `fonte`, `data_registro`, timestamps | `acertou` coerente com as respostas quando informadas; índice em `data_registro` |
| `redacoes` | `id`, `usuario_id` (FK), `edicao_id` (FK, opcional), `tema`, `competencia_1..5`, `nota_total`, `data_registro`, `feedback`, timestamps | Competências de 0 a 200; `nota_total` calculada no servidor |

- Setup: importar `sql/schema.sql` no phpMyAdmin; `sql/seed.sql` cria o usuário padrão, as contas de demonstração e os dados fixos.
- Banco antigo (modelo de matérias): importar `sql/migracao-v2.sql` uma única vez antes do seed.
- Alterar o schema exige atualizar `sql/schema.sql`, `PLANO.md` e o PRODUCT.md.

## 7. Procedimento de testes

Sem framework de teste; verificação manual guiada.

**Preparação**
1. Iniciar Apache e MySQL no painel do XAMPP.
2. Banco novo: importar `sql/schema.sql` e depois `sql/seed.sql`.
3. Banco antigo: importar `sql/migracao-v2.sql` uma única vez e depois o `seed.sql`.
4. Configurar `includes/config.php` a partir do exemplo.
5. Acessar `http://localhost/controls/`.

**Antes de cada teste**
- Rodar `php -l` em todos os arquivos alterados.
- Conferir `git diff` sem segredos.

**Testes funcionais**
- Seguir o critério de verificação da etapa atual no `PLANO.md`.
- Testar caminho feliz e erros: campos vazios, email duplicado, senha curta, ID inexistente.
- Áreas: confirmar que `materias.php` apenas lista as quatro áreas e seus conteúdos, sem criar nem excluir.
- Questões: registrar e editar, com e sem conteúdo (enunciado, alternativas e respostas); conferir a coerência entre respostas e resultado.
- Planos: criar em `rascunho`, ativar, concluir, arquivar e excluir; confirmar que concluído/arquivado bloqueia novos itens.
- Cronograma: criar item, concluir, cancelar, reabrir e excluir; conferir `concluido_em`.
- Redações: registrar e editar as cinco competências; confirmar que `nota_total` é recalculada no servidor.
- Conta: alterar nome/email, trocar senha com senha atual correta e excluir a própria conta.

**Isolamento entre usuários**
- Criar dois usuários de teste (ex.: `ana@teste.com`, `joao@teste.com`).
- Confirmar que um não vê, não altera e não exclui dados do outro, inclusive manipulando IDs na URL/POST.

**Responsivo**
- DevTools em 360 px e 1280 px.

**Persistência**
- Recarregar a página, relogar e confirmar que os dados continuam.

**Segurança (checagem rápida)**
- Tentar excluir questão, plano, item ou redação de outro usuário manipulando IDs.
- Inserir `<script>alert(1)</script>` como assunto e conferir que aparece como texto.
- Enviar POST sem token CSRF e conferir que é recusado.
- Abrir `dashboard.php` sem sessão.
- Abrir `usuarios.php` como aluno e conferir o redirecionamento para o dashboard.
- Excluir a conta de teste e confirmar que planos, questões e redações foram removidos em cascata.

**Logs**
- Erros PHP: `C:\xampp\apache\logs\error.log`.

**Git**
- Um commit por etapa concluída, mensagem curta em português.
- Nunca commitar `vendor/`, `includes/config.php` ou logs.

## 8. Definition of Done

Uma tarefa está concluída quando:
- `php -l` passa nos arquivos alterados;
- o critério de verificação da etapa no `PLANO.md` foi cumprido manualmente;
- nenhum segredo aparece em `git diff`;
- o checkbox correspondente no `PLANO.md` está marcado.
