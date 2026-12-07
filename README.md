# EnemFlow

Sistema simples para acompanhar o ENEM: registrar questões por área, montar planos de estudo com cronograma e registrar redações. Roda no XAMPP em `http://localhost/controls/`, com uma conta por aluno e isolamento total entre usuários.

## Funcionalidades

- Cadastro, login e logout com sessão e senha protegida (`password_hash`).
- Áreas fixas do ENEM (Linguagens, Humanas, Natureza e Matemática) com resumo, barra de progresso e conteúdos registrados.
- Registro e edição de questão com área, assunto, data, resultado e conteúdo opcional (enunciado, alternativas A–E, respostas e fonte).
- Edições do ENEM (2024, 2025 e 2026) como vínculo opcional em questões, planos e redações.
- Dashboard com filtros por área, período (7 dias, mês atual, tudo) e ordem, atualizados via `fetch` sem recarregar.
- Estatísticas gerais, por área e por assunto; selos de acerto/erro e barra de progresso.
- Exclusão de questão sem recarregar, com confirmação, CSRF e atualização dos números.
- Planos de estudo com objetivo, período e status (`rascunho`, `ativo`, `concluido`, `arquivado`).
- Cronograma por plano com área, assunto, data prevista e duração; concluir, cancelar, reabrir e excluir itens.
- Redações com tema, edição opcional e cinco competências (0–200); nota total calculada no servidor.
- Conta do aluno: alterar nome/email, trocar senha e excluir a própria conta.
- Área do administrador com a lista de cadastros e totais de planos, questões e redações.
- Layout responsivo em 360 px e 1280 px, com cartões no celular e tabelas no computador.

## Tecnologias

PHP 8 nativo, MySQL/MariaDB (XAMPP), HTML5, CSS3 e JavaScript ES6. Sem frameworks de backend e sem bibliotecas JS. A interface usa o CSS compilado do FlyonUI v1.3.1 (`assets/css/flyonui.css`) como base de componentes, com os tokens e ajustes do projeto em `assets/css/estilo.css`.

## Requisitos

- XAMPP com Apache e MySQL/MariaDB iniciados.
- PHP 8.x.
- Banco `controle` no MySQL local.

## Instalação

1. Coloque o projeto em `C:\xampp\htdocs\controls`.
2. Copie `includes/config.example.php` para `includes/config.php` e ajuste host, porta, banco, usuário e senha.
3. Inicie Apache e MySQL no painel do XAMPP.
4. No phpMyAdmin, importe `sql/schema.sql` (cria o banco `controle` e as sete tabelas).
5. Importe `sql/seed.sql` para criar o usuário padrão, as contas de demonstração e os dados.
6. Acesse `http://localhost/controls/`.

Se o banco já existe no modelo antigo (tabela `materias`), importe `sql/migracao-v2.sql` uma única vez antes do seed.

Atalho: os comandos de preparação e migração estão em [COMANDOS.md](COMANDOS.md).

`includes/config.php` contém credenciais locais e não é versionado. Nunca faça commit dele, de logs ou de dumps com dados reais.

## Usuário padrão

Criado ao importar `sql/seed.sql`:

| Conta | Senha | Perfil |
|---|---|---|
| `admin@controle.com.br` | `Contr013` | Administrador |

## Contas de demonstração

Disponíveis após importar `sql/seed.sql`:

| Conta | Senha | Dados |
|---|---|---|
| `ana@teste.com` | `123456` | 8 questões, 1 plano com 5 itens e 2 redações |
| `joao@teste.com` | `123456` | 5 questões, 1 plano com 3 itens e 1 redação |

As contas são independentes: uma não vê, altera nem exclui os dados da outra.

## Estrutura

```
controls/
├── index.php               # escolhe login ou dashboard
├── login.php / cadastro.php / logout.php
├── dashboard.php           # filtros, estatísticas e registros
├── materias.php            # áreas fixas do ENEM (leitura)
├── questao.php             # registrar e editar questão
├── planos.php              # planos de estudo
├── cronograma.php          # itens de um plano
├── redacoes.php            # redações e competências
├── conta.php               # perfil, senha e exclusão da conta
├── usuarios.php            # lista de cadastros (somente administrador)
├── api/                    # JSON de dashboard e exclusão
├── includes/               # conexão, sessão, consultas e layout
├── assets/                 # CSS (FlyonUI + estilo próprio) e JS
├── sql/                    # schema.sql, migracao-v2.sql e seed.sql
└── design/telas/           # imagens de referência (não usadas pelo app)
```

## Segurança

- PDO com prepared statements e parâmetros nomeados em todas as consultas.
- Toda consulta de dados do aluno filtra pelo `usuario_id` da sessão; planos, itens e redações verificam a posse no servidor.
- CSRF obrigatório em todos os POSTs.
- Saída HTML escapada com `e()`; dados do usuário no JS entram via `textContent`.
- Sessão com cookie `HttpOnly`, `SameSite=Lax` e regeneração de ID no login e na troca de senha.
- Página `usuarios.php` exige perfil `admin`; aluno autenticado é redirecionado ao dashboard.
- Excluir a conta exige a senha atual e remove planos, questões e redações em cascata.

## Testes manuais

1. Inicie Apache e MySQL e importe `schema.sql` (e `seed.sql`).
2. Rode `php -l` nos arquivos alterados.
3. Teste cadastro, login, logout, edição de questão, planos, cronograma e redações.
4. No dashboard, altere área/período/ordem e confirme que números e lista mudam sem recarregar.
5. Avance um plano por todos os status e confirme que concluído/arquivado bloqueia novos itens.
6. Entre com as duas contas de teste e confirme o isolamento dos dados.
7. Entre como administrador e abra “Usuários”; depois entre como Ana e confirme que a página é bloqueada.
8. Confira 360 px e 1280 px no DevTools, sem rolagem horizontal.
9. Tente excluir questão de outro usuário, enviar POST sem CSRF e inserir `<script>` em um assunto.
10. Exclua uma conta de teste e confirme a remoção em cascata.

## Observações

- O FlyonUI entra apenas como CSS compilado local, sem Node, Tailwind, CDN ou JavaScript de terceiros.
- A higiene do repositório (revogar token antigo, remover `vendor/` do controle de versão e commitar) está descrita na Etapa 0 do `PLANO.md`.
