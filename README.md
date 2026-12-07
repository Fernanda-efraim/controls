# EnemFlow

Sistema simples para registrar acertos e erros por matéria e acompanhar o desempenho no ENEM. Roda no XAMPP em `http://localhost/controls/`, com uma conta por aluno e isolamento total entre usuários.

## Funcionalidades

- Cadastro, login e logout com sessão e senha protegida (`password_hash`).
- Área do administrador com a lista de usuários cadastrados, perfil, data de cadastro e totais.
- Matérias por usuário: criar, listar e excluir (com confirmação e exclusão em cascata).
- Registro de questão com matéria, assunto, acertou/errou e data automática.
- Dashboard com filtros por matéria, período (7 dias, mês atual, tudo) e ordem, atualizados via `fetch` sem recarregar.
- Estatísticas gerais, por matéria e por assunto; barra de progresso e selos de acerto/erro.
- Exclusão de questão sem recarregar, com confirmação, CSRF e atualização dos números.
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
4. No phpMyAdmin, importe `sql/schema.sql` (cria o banco `controle` e as três tabelas).
5. Importe `sql/seed.sql` para criar o usuário padrão, as contas de demonstração e os dados.
6. Acesse `http://localhost/controls/`.

Atalho: os comandos de preparação do banco estão em [COMANDOS.md](COMANDOS.md).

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
| `ana@teste.com` | `123456` | 4 matérias e 17 questões |
| `joao@teste.com` | `123456` | 3 matérias e 8 questões |

As contas são independentes: uma não vê, altera nem exclui os dados da outra.

## Estrutura

```
controls/
├── index.php               # escolhe login ou dashboard
├── login.php / cadastro.php / logout.php
├── dashboard.php           # filtros, estatísticas e registros
├── materias.php            # criar, listar e excluir matérias
├── questao.php             # registrar questão
├── usuarios.php            # lista de cadastros (somente administrador)
├── api/                    # JSON de dashboard e exclusão
├── includes/               # conexão, sessão, consultas e layout
├── assets/                 # CSS (FlyonUI + estilo próprio) e JS
├── sql/                    # schema.sql e seed.sql
└── design/telas/           # imagens de referência (não usadas pelo app)
```

## Segurança

- PDO com prepared statements e parâmetros nomeados em todas as consultas.
- Toda consulta de dados do aluno filtra pelo `usuario_id` da sessão; exclusões verificam a posse no servidor.
- CSRF obrigatório em todos os POSTs.
- Saída HTML escapada com `e()`; dados do usuário no JS entram via `textContent`.
- Sessão com cookie `HttpOnly`, `SameSite=Lax` e regeneração de ID no login.
- Página `usuarios.php` exige perfil `admin`; aluno autenticado é redirecionado ao dashboard.

## Testes manuais

1. Inicie Apache e MySQL e importe `schema.sql` (e `seed.sql`).
2. Rode `php -l` nos arquivos alterados.
3. Teste cadastro, login, logout, criação/exclusão de matérias e registro de questões.
4. No dashboard, altere matéria/período/ordem e confirme que números e lista mudam sem recarregar.
5. Entre com as duas contas de teste e confirme o isolamento dos dados.
6. Entre como administrador e abra “Usuários”; depois entre como Ana e confirme que a página é bloqueada.
7. Confira 360 px e 1280 px no DevTools, sem rolagem horizontal.
8. Tente excluir questão de outro usuário, enviar POST sem CSRF e inserir `<script>` em um assunto.

## Observações

- O FlyonUI entra apenas como CSS compilado local, sem Node, Tailwind, CDN ou JavaScript de terceiros.
- A higiene do repositório (revogar token antigo, remover `vendor/` do controle de versão e commitar) está descrita na Etapa 0 do `PLANO.md`.
