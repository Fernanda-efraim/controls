# PLANO.md — EnemFlow

Roteiro de execução do MVP. Convenções, segurança e procedimento de testes estão no `AGENTS.md`.

## Como usar

- Executar as etapas em ordem; não avançar sem cumprir o critério de verificação.
- Marcar `[x]` somente depois de verificar manualmente.
- Um commit por etapa, mensagem curta em português.
- Tempo-alvo total: 3 dias.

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

Arquivos: `sql/schema.sql`, opcional `sql/seed.sql`.

- [x] Criar `usuarios`, `materias` e `questoes` com FKs, UNIQUE(`usuario_id`, `nome`) e índice em `questoes.criado_em`; `usuarios.perfil` (`aluno`/`admin`) define o acesso administrativo.
- [x] Verificação: importar no phpMyAdmin → 3 tabelas; matéria duplicada do mesmo usuário é recusada; excluir matéria com questões remove as questões (cascade).

## Etapa 3 — Cadastro (F1)

Arquivos: `cadastro.php`.

- [x] Formulário com nome, email e senha; validação JS e PHP; senha mínima de 6; `password_hash`.
- [x] Verificação: cadastro válido funciona; email duplicado e senha curta recusados nas duas camadas; `SELECT senha_hash` mostra hash.

## Etapa 4 — Login, sessão e logout (F1)

Arquivos: `login.php`, `logout.php`, `includes/auth.php`.

- [x] Login por email + senha com `password_verify`; sessão criada; `require_login()` nas páginas internas; logout destrói a sessão.
- [x] Verificação: login correto entra; senha errada mostra erro; `dashboard.php` sem sessão redireciona; logout impede voltar pelo histórico.

## Etapa 5 — Matérias (F2)

Arquivos: `materias.php`.

- [x] Criar, listar e excluir matérias do próprio usuário; confirmação antes de excluir; bloquear nome repetido.
- [x] Tabela "Matérias registradas" com nome, conteúdos registrados, acertos, erros e percentual; linha expansível com assunto, resultado e data de cada questão.
- [x] Verificação: CRUD completo; duplicata recusada; usuário B não vê nem exclui matéria de A; excluir matéria com questões remove em cascata após confirmação; a tabela reflete os registros (contagens conferem) e a expansão mostra os conteúdos da matéria; em 360 px a tabela vira cartões sem rolagem horizontal.

## Etapa 6 — Registro de questão (F3)

Arquivos: `questao.php`.

- [x] Formulário com matéria (somente do usuário), assunto e acertou/errou; data automática; validação JS e PHP.
- [x] Verificação: registro aparece na lista imediatamente; campos vazios bloqueados; enviar ID de matéria de outro usuário é recusado.

## Etapa 7 — Listagem e filtros (F4)

Arquivos: `dashboard.php`, `includes/funcoes.php`.

- [x] Listar matéria, assunto, resultado e data; filtrar por matéria; ordenar por data (recente/antiga).
- [x] Verificação: linhas corretas; filtros e ordenação funcionam; outro usuário não vê os registros.

## Etapa 8 — Estatísticas (F6)

Arquivos: `api/dashboard.php`.

- [x] JSON com acertos, erros, total e percentual — geral, por matéria e por assunto — respeitando os filtros.
- [x] Verificação: números conferem com contagem manual; percentual = acertos ÷ total × 100; por assunto dentro de cada matéria.

## Etapa 9 — Exclusão sem recarregar (F7/F9)

Arquivos: `api/excluir-questao.php`, `assets/js/dashboard.js`.

- [x] POST com CSRF; JS pede confirmação, remove a linha e atualiza estatísticas; posse verificada no servidor.
- [x] Verificação: cancelar não exclui; confirmar remove sem recarregar; estatísticas atualizam; excluir ID de outro usuário falha.

## Etapa 10 — Visual e responsividade (F8)

Arquivos: `assets/css/estilo.css`, `includes/head.php`, `includes/footer.php`.

- [x] Verde para acerto, vermelho para erro; barra de progresso por matéria; total de questões; mensagem de lista vazia; layout responsivo.
- [x] Verificação: 360 px e 1280 px sem quebra; cores corretas; barra proporcional; mensagem quando não há registros.

## Etapa 11 — Filtro por período dinâmico (F5/RN21)

Arquivos: `assets/js/dashboard.js`, `api/dashboard.php`.

- [x] Seleção de período (últimos 7 dias, mês atual, todo o período) via `fetch`, atualizando lista e estatísticas sem recarregar.
- [x] Verificação: cada opção muda lista e números sem reload; estatísticas respeitam o período.

## Etapa 12 — Revisão final

Arquivos: `README.md`, ajustes finais.

- [x] Revisar SQLi, XSS, CSRF e posse; testar com dois usuários; percorrer os critérios de aceitação do PRODUCT.md; documentar no README como rodar o projeto.
- [x] Verificação: F1–F9 marcados; dois usuários isolados; dados persistem após recarregar/relogar; funciona em celular e desktop.

## Etapa 13 — Área do administrador

Arquivos: `usuarios.php`, `includes/auth.php`, `includes/consultas.php`, `includes/head.php`, `assets/css/estilo.css`.

- [x] Perfil `admin` no usuário padrão; `require_admin()` protege a página e o link “Usuários” aparece só para administradores.
- [x] Lista de cadastros com nome, email, perfil, data de cadastro e totais de matérias/questões; tabela no desktop e cartões em 360 px.
- [x] Verificação: admin vê os três cadastros; aluno é redirecionado com aviso; sem sessão volta ao login; 360 px e 1280 px sem rolagem horizontal.
