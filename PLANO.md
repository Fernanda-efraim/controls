# PLANO.md — EnemFlow

Roteiro de execução do EnemFlow. Convenções, segurança e procedimento de testes estão no `AGENTS.md`.

## Como usar

- Executar as etapas em ordem; não avançar sem cumprir o critério de verificação.
- Marcar `[x]` somente depois de verificar manualmente.
- Um commit por etapa, mensagem curta em português.

## Etapa 0 — Higiene e segurança do repositório

- [ ] Revogar o token do GitHub que hoje está no remote (GitHub → Settings → Developer settings → Tokens). Verificação: o token antigo deixa de autenticar e o push funciona pela credencial do Git Credential Manager.
- [x] Trocar o remote para `https://github.com/Fernanda-efraim/controls.git`. Verificação: `git remote -v` sem token.
- [x] Criar `.gitignore` com `vendor/`, `includes/config.php`, `*.log`, `.env`. Verificação: `git status` ignora esses caminhos.
- [ ] Remover `vendor/` do controle de versão (`git rm -r --cached vendor`). Verificação: `git ls-files` não lista `vendor/`.
- [ ] Opcional: remover `composer.json` e `composer.lock`, sem dependências. Verificação: projeto funciona sem eles.
- [ ] Commit `chore: limpa repositório e protege segredos`.

## Etapa 1 — Estrutura e conexão

Arquivos: pastas `includes/`, `api/`, `assets/css/`, `assets/js/`, `sql/`; `includes/config.example.php`, `includes/config.php`, `includes/db.php`, `includes/funcoes.php`, `includes/head.php`, `includes/footer.php`; `index.php`.

- [x] Criar pastas e arquivos base; `index.php` redireciona para `login.php` (ou `dashboard.php` se logado).
- [x] `db.php` abre conexão PDO com `utf8mb4` e fuso `America/Sao_Paulo`.
- [x] Verificação: `php -l` passa; `http://localhost/controls/` responde sem erro; consulta simples de teste na conexão funciona.

## Etapa 2 — Banco de dados

Arquivos: `sql/schema.sql`, `sql/seed.sql`.

- [x] Criar `usuarios`, `areas_enem`, `edicoes_enem`, `planos_estudos`, `itens_cronograma`, `questoes` e `redacoes` com FKs, `utf8mb4`, InnoDB e índices em datas.
- [x] Áreas e edições fixas; `usuarios.perfil` (`aluno`/`admin`) define o acesso administrativo.
- [x] Verificação: importar no phpMyAdmin → 7 tabelas; excluir plano remove itens do cronograma; excluir usuário remove planos, questões e redações (cascade).

## Etapa 3 — Cadastro (F1)

Arquivos: `cadastro.php`.

- [x] Formulário com nome, email e senha; validação JS e PHP; senha mínima de 6; `password_hash`.
- [x] Verificação: cadastro válido funciona; email duplicado e senha curta recusados nas duas camadas; `SELECT senha_hash` mostra hash.

## Etapa 4 — Login, sessão e logout (F1)

Arquivos: `login.php`, `logout.php`, `includes/auth.php`.

- [x] Login por email + senha com `password_verify`; sessão criada; `require_login()` nas páginas internas; logout destrói a sessão.
- [x] Verificação: login correto entra; senha errada mostra erro; `dashboard.php` sem sessão redireciona; logout impede voltar pelo histórico.

## Etapa 5 — Áreas do ENEM (F2)

Arquivos: `materias.php`.

- [x] Listar as quatro áreas fixas com totais, acertos, erros, percentual e barra de progresso.
- [x] Conteúdos registrados por área com expansão, link para o dashboard filtrado e para registrar questão; sem criar nem excluir áreas.
- [x] Verificação: as quatro áreas aparecem; totais conferem com os registros; a expansão mostra assunto, resultado e data; em 360 px os cartões não geram rolagem horizontal.

## Etapa 6 — Registro e edição de questão (F3/F4)

Arquivos: `questao.php`.

- [x] Formulário com área, edição opcional, assunto, data e acertou/errou; conteúdo opcional com enunciado, alternativas A–E, resposta correta, resposta marcada e fonte.
- [x] Edição das próprias questões via `?editar=ID`, com posse verificada no servidor.
- [x] Validação de coerência: respostas incompletas ou conflitantes com o resultado são recusadas.
- [x] Verificação: registrar e editar funcionam; campos vazios bloqueados; área de outro contexto não é aceita; ID de outro usuário é recusado.

## Etapa 7 — Listagem e filtros (F5/F6)

Arquivos: `dashboard.php`, `includes/funcoes.php`.

- [x] Listar área, edição, assunto, resultado e data; filtrar por área; ordenar por data (recente/antiga); filtrar por período.
- [x] Verificação: linhas corretas; filtros e ordenação funcionam; outro usuário não vê os registros.

## Etapa 8 — Estatísticas (F7)

Arquivos: `api/dashboard.php`.

- [x] JSON com acertos, erros, total e percentual — geral, por área e por assunto — respeitando os filtros.
- [x] Verificação: números conferem com contagem manual; percentual = acertos ÷ total × 100; por assunto dentro de cada área.

## Etapa 9 — Exclusão sem recarregar (F8/F9)

Arquivos: `api/excluir-questao.php`, `assets/js/dashboard.js`.

- [x] POST com CSRF; JS pede confirmação, remove a linha e atualiza estatísticas; posse verificada no servidor.
- [x] Verificação: cancelar não exclui; confirmar remove sem recarregar; estatísticas atualizam; excluir ID de outro usuário falha.

## Etapa 10 — Visual e responsividade (F9)

Arquivos: `assets/css/estilo.css`, `includes/head.php`, `includes/footer.php`.

- [x] Verde para acerto, vermelho para erro; barra de progresso por área; total de questões; mensagem de lista vazia; layout responsivo.
- [x] Verificação: 360 px e 1280 px sem quebra; cores corretas; barra proporcional; mensagem quando não há registros.

## Etapa 11 — Filtro por período dinâmico (F6/F9)

Arquivos: `assets/js/dashboard.js`, `api/dashboard.php`.

- [x] Seleção de período (últimos 7 dias, mês atual, todo o período) via `fetch`, atualizando lista e estatísticas sem recarregar.
- [x] Verificação: cada opção muda lista e números sem reload; estatísticas respeitam o período.

## Etapa 12 — Revisão do MVP

Arquivos: `README.md`, ajustes finais.

- [x] Revisar SQLi, XSS, CSRF e posse; testar com dois usuários; percorrer os critérios de aceitação do PRODUCT.md; documentar no README como rodar o projeto.
- [x] Verificação: F1–F9 atendidos; dois usuários isolados; dados persistem após recarregar/relogar; funciona em celular e desktop.

## Etapa 13 — Área do administrador

Arquivos: `usuarios.php`, `includes/auth.php`, `includes/consultas.php`, `includes/head.php`, `assets/css/estilo.css`.

- [x] Perfil `admin` no usuário padrão; `require_admin()` protege a página e o link “Usuários” aparece só para administradores.
- [x] Lista de cadastros com nome, email, perfil, data de cadastro e totais de planos, questões e redações; tabela no desktop e cartões em 360 px.
- [x] Verificação: admin vê os três cadastros; aluno é redirecionado com aviso; sem sessão volta ao login; 360 px e 1280 px sem rolagem horizontal.

## Etapa 14 — Modelo expandido (áreas, planos, cronograma, redações e conta)

Arquivos: `sql/schema.sql`, `sql/migracao-v2.sql`, `sql/seed.sql`, `includes/consultas.php`, `includes/funcoes.php`, `planos.php`, `cronograma.php`, `redacoes.php`, `conta.php`, `assets/css/estilo.css`.

- [x] Edições do ENEM (2024, 2025, 2026) e vínculo opcional em questões, planos e redações.
- [x] Planos de estudo com objetivo, período e status (`rascunho` → `ativo` → `concluido` → `arquivado`); transições validadas no servidor.
- [x] Cronograma por plano com área, assunto, descrição, data prevista e duração; concluir/cancelar/reabrir/excluir; plano concluído ou arquivado é somente leitura.
- [x] Redações com tema, edição opcional e cinco competências (0–200); `nota_total` calculada no servidor e prévia no JS.
- [x] Conta do aluno: atualizar nome/email, trocar senha com confirmação da atual e excluir a própria conta com senha e confirmação.
- [x] Navegação com Planos, Redações e Conta; dashboard, áreas e usuários atualizados para o novo modelo.
- [x] Verificação: criar/editar/excluir em todas as páginas; transições de status corretas; plano concluído bloqueia novos itens; exclusão de conta remove dados em cascata; isolamento entre Ana e João em questão, plano e redação.

## Etapa 15 — Documentação do modelo expandido

Arquivos: `AGENTS.md`, `PRODUCT.md`, `PLANO.md`, `README.md`, `COMANDOS.md`, `NAVEGACAO.md`, `DESIGN.md`.

- [x] Atualizar regras, escopo, estrutura de arquivos, tabelas e procedimento de testes no `AGENTS.md`.
- [x] Reescrever o `PRODUCT.md` para o escopo atual e as sete tabelas.
- [x] Atualizar instalação, migração, contas de demonstração e testes no `README.md` e no `COMANDOS.md`.
- [x] Atualizar o mapa de telas e fluxos no `NAVEGACAO.md`.
- [x] Verificação: nenhum documento cita matérias criadas pelo aluno como funcionalidade atual; comandos de banco novo e de migração estão corretos.
