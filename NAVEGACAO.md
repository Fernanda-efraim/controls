# NAVEGACAO.md — Telas e fluxo do EnemFlow

Documento derivado do `PRODUCT.md`. Define as telas, o fluxo principal e, para cada tela, campos, botões, mensagens e estados. Regras de código e segurança ficam no `AGENTS.md`; o visual fica no `DESIGN.md`.

## 1. Princípios de navegação

- Toda tela interna exige login; sem sessão, volta ao login com aviso.
- Uma ação principal por tela (Entrar, Criar conta, Registrar questão, Salvar, Criar plano).
- Nenhum beco sem saída: todo estado vazio ou de erro oferece o próximo passo.
- Ações destrutivas sempre pedem confirmação e usam POST com CSRF.
- Navegação curta: o cabeçalho leva a Dashboard, Áreas, Nova questão, Planos, Redações e Conta.
- Plano concluído ou arquivado é somente leitura no cronograma.

## 2. Mapa de telas

| Tela | Arquivo | Acesso | Objetivo |
|---|---|---|---|
| Entrada | `index.php` | Pública | Redirecionar conforme a sessão |
| Login | `login.php` | Pública | Autenticar o aluno |
| Cadastro | `cadastro.php` | Pública | Criar conta |
| Dashboard | `dashboard.php` | Logado | Ver registros + estatísticas + filtros |
| Áreas do ENEM | `materias.php` | Logado | Consultar as quatro áreas e seus conteúdos |
| Registrar/editar questão | `questao.php` | Logado | Registrar ou editar acerto/erro e o conteúdo da questão |
| Planos | `planos.php` | Logado | Criar, listar, mudar status e excluir planos |
| Cronograma | `cronograma.php?plano=ID` | Logado (dono) | Gerenciar os itens de um plano |
| Redações | `redacoes.php` | Logado | Registrar, editar e excluir redações |
| Conta | `conta.php` | Logado | Perfil, senha e exclusão da própria conta |
| Usuários | `usuarios.php` | Admin | Ver cadastros, perfis e totais |
| Sair | `logout.php` | Logado | Encerrar sessão (ação, sem tela) |

## 3. Fluxo principal

```
[Abre /controls/]
        |
        v
    index.php
    /        \
(logado)   (sem sessão)
    |           |
    v           v
dashboard <-- login.php <--> cadastro.php
    |  \                       |
    |   \                  (cadastro ok)
    |    \                     |
    |     \                    v
    |   materias.php        login.php
    |   questao.php
    |   planos.php --> cronograma.php?plano=ID
    |   redacoes.php
    |   conta.php
    |
    +--> filtros (fetch) --> api/dashboard.php
    +--> excluir (fetch) --> api/excluir-questao.php
    +--> sair -----------> logout.php --> login.php
```

Fluxo resumido:

1. `index.php` decide entre `login.php` (sem sessão) e `dashboard.php` (logado).
2. No login, o aluno entra ou abre o cadastro.
3. Cadastro válido volta ao login com aviso de sucesso.
4. Login válido abre o dashboard.
5. Pelo cabeçalho, o aluno alterna entre Dashboard, Áreas, Nova questão, Planos, Redações e Conta.
6. Em Planos, “Abrir cronograma” leva aos itens do plano.
7. Filtros e exclusão atualizam o dashboard via `fetch`, sem recarregar.
8. Sair encerra a sessão e volta ao login.

## 4. Telas em detalhe

### 4.1 Login — `login.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Email | `email` | Sim | Formato válido; pré-preenchido com `ana@teste.com` |
| Senha | `password` | Sim | Não vazio |

Há um botão “Conta de demonstração” que preenche email e senha da Ana.

**Botões**

| Botão | Ação |
|---|---|
| Entrar | Envia o formulário e valida as credenciais |
| Conta de demonstração | Preenche as credenciais de teste |
| Criar conta | Link para `cadastro.php` |

**Mensagens**

- Validação: "Informe seu email." / "Informe um email válido." / "Informe sua senha."
- Erro de credencial: "Email ou senha inválidos." (genérica)
- Sucesso de cadastro: "Conta criada. Faça login."
- Conta excluída: "Conta excluída com sucesso." (via `?conta=excluida`)
- Logout: "Você saiu da sua conta."
- CSRF: "Sessão expirada. Recarregue a página e tente novamente."

**Estados**

- Carregando: botão muda para "Entrando..." e fica desabilitado.
- Sucesso: redireciona ao dashboard.
- Erro: alerta acima do formulário; o email digitado é mantido.

### 4.2 Cadastro — `cadastro.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Nome | `text` | Sim | 2 a 100 caracteres |
| Email | `email` | Sim | Formato válido e não cadastrado |
| Senha | `password` | Sim | Mínimo de 6 caracteres |

**Botões**

| Botão | Ação |
|---|---|
| Criar conta | Valida e grava o usuário com `password_hash` |
| Já tenho conta | Link para `login.php` |

**Mensagens**

- Validação: "Informe seu nome." / "O nome deve ter entre 2 e 100 caracteres." / "Informe um email válido." / "A senha deve ter pelo menos 6 caracteres."
- Email repetido: "Este email já está cadastrado."
- Sucesso: "Conta criada. Faça login."
- Erro inesperado: "Não foi possível criar a conta. Tente novamente."

**Estados**

- Carregando: botão "Criando conta..." desabilitado.
- Sucesso: redireciona ao login com aviso.
- Erro: mensagem junto ao campo ou alerta acima do formulário.

### 4.3 Dashboard — `dashboard.php`

**Campos (filtros)**

| Campo | Tipo | Padrão | Opções |
|---|---|---|---|
| Área | `select` | Todas | Todas + quatro áreas do ENEM |
| Período | `select` | Todo o período | Últimos 7 dias, Mês atual, Todo o período |
| Ordem | `select` | Mais recentes | Mais recentes, Mais antigas |

**Conteúdo**

- Quatro cartões: Total de questões, Acertos, Erros, Percentual de acerto.
- Por área: nome, acertos/total e barra de progresso com percentual.
- Por assunto: agrupado por área em `<details>`.
- Lista de registros: área, edição (quando houver), assunto, selo Acertou/Errou, data, link Editar e botão Excluir.

**Botões**

| Botão | Ação |
|---|---|
| Nova questão | Link para `questao.php` |
| Áreas | Link para `materias.php` |
| Editar | Abre `questao.php?editar=ID` |
| Excluir | Exclui a questão via `fetch`, após confirmação |
| Tentar novamente | Repete a carga após erro |
| Limpar filtros | Volta área para "Todas" e período para "Todo o período" |

**Mensagens**

- Confirmação: "Excluir esta questão? Essa ação não pode ser desfeita."
- Sucesso vindo de outra tela: "Questão registrada." / "Questão atualizada."
- Sucesso na própria tela: "Questão excluída."
- Erro de carga: "Não foi possível carregar os dados. Tente novamente."
- Erro de exclusão: "Não foi possível excluir a questão. Tente novamente."
- Vazio geral: "Você ainda não registrou nenhuma questão."
- Vazio por filtro: "Nenhuma questão neste período."

**Estados**

- Carregando inicial: esqueleto nos cartões e na lista.
- Carregando filtro: selects desabilitados, esqueleto e `aria-busy` ativo.
- Lista vazia geral: cartões com 0 e 0%, mensagem e botão para registrar questão.
- Lista vazia por filtro: mensagem, botão "Limpar filtros" e estatísticas zeradas.
- Área sem registros no período: barra em 0% com a legenda correspondente.
- Erro: alerta acima da seção com "Tentar novamente"; os dados atuais permanecem.

**Regras dos filtros**

- O período afeta lista e estatísticas.
- A área selecionada afeta a lista, os totais gerais e o detalhe por assunto; a comparação por área continua mostrando todas as áreas do período.
- A ordem afeta apenas a lista.

### 4.4 Áreas do ENEM — `materias.php`

**Conteúdo**

- Quatro cartões fixos, um por área, com nome, descrição, total de questões, acertos, erros, percentual e barra de progresso.
- Lista expansível “Ver conteúdos” com assunto, resultado, data e link Editar de cada questão da área.
- Atalhos para o dashboard filtrado pela área e para registrar questão.
- Sem formulário de criação: as áreas são fixas e não podem ser excluídas.

**Botões**

| Botão | Ação |
|---|---|
| Ver conteúdos | Expande ou recolhe a lista de questões da área |
| Filtrar no dashboard | Abre `dashboard.php?area=ID` |
| Registrar questão | Abre `questao.php` com a área pré-selecionada |
| Voltar ao dashboard | Link para `dashboard.php` |

**Mensagens**

- Conteúdos: "Nenhum conteúdo registrado nesta área."
- Erro de carga: mensagem de erro com ação para voltar ao dashboard.

**Estados**

- Área sem questões: totais zerados, barra em 0% e mensagem no expansível.
- Todas as áreas aparecem mesmo sem registros, porque são fixas.
- No celular, os cartões se empilham sem rolagem horizontal.

### 4.5 Registrar/editar questão — `questao.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Área | `select` | Sim | Uma das quatro áreas fixas |
| Edição | `select` | Não | ENEM 2024, 2025, 2026 ou “Sem edição” |
| Assunto | `text` | Sim | 2 a 100 caracteres, texto livre |
| Data | `date` | Sim | Padrão: hoje |
| Resultado | `radio` | Sim | Acertou ou Errou |
| Enunciado | `textarea` | Não | Até 5000 caracteres |
| Alternativas A–E | `text` | Não | Até 500 caracteres cada |
| Resposta correta | `select` | Não | A–E ou “Não informar” |
| Resposta marcada | `select` | Não | A–E ou “Não informar” |
| Fonte | `text` | Não | Até 150 caracteres |

**Regras**

- Edição via `?editar=ID` exige que a questão pertença ao usuário.
- Se as duas respostas forem informadas, o resultado precisa ser coerente; se apenas uma for informada, o cadastro é recusado.
- O JS sincroniza o resultado com as respostas quando ambas são escolhidas.

**Botões**

| Botão | Ação |
|---|---|
| Registrar questão / Salvar alterações | Valida e grava |
| Cancelar | Volta ao dashboard sem salvar |

**Mensagens**

- Validação: "Escolha a área." / "Informe o assunto." / "Marque se acertou ou errou."
- Respostas inconsistentes: mensagem indicando a incoerência entre resultado e respostas.
- ID inexistente ou de outro aluno: "Questão não encontrada."
- Sucesso: "Questão registrada." / "Questão atualizada."
- Erro: "Não foi possível salvar o registro. Tente novamente."

**Estados**

- Edição: formulário preenchido e título “Editar questão”.
- Erro: dados preenchidos são mantidos e a mensagem aparece junto ao campo.
- Sucesso: redireciona ao dashboard ou à lista com aviso.

### 4.6 Planos — `planos.php`

**Campos (novo plano)**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Edição | `select` | Sim | Uma edição do ENEM |
| Nome | `text` | Sim | 2 a 100 caracteres |
| Objetivo | `textarea` | Não | Até 255 caracteres |
| Início | `date` | Sim | Data válida |
| Fim | `date` | Não | Não pode ser anterior ao início |

**Conteúdo**

- Formulário “Novo plano”.
- Lista “Meus planos” com nome, edição, objetivo, período, status e ações.
- Cada plano abre o cronograma e permite avançar o status conforme as transições válidas.

**Botões**

| Botão | Ação |
|---|---|
| Criar plano | Cria como `rascunho` |
| Abrir cronograma | Vai para `cronograma.php?plano=ID` |
| Ativar / Concluir / Arquivar | Avança o status permitido |
| Excluir | Remove o plano e o cronograma, após confirmação |

**Mensagens**

- Sucesso: "Plano criado como rascunho." / "Status do plano atualizado." / "Plano excluído."
- Erro: "Plano não encontrado." / "Esta mudança de status não é permitida."
- CSRF: "Sessão expirada. Recarregue a página e tente novamente."

**Estados**

- Sem planos: mensagem e foco no formulário de criação.
- Plano concluído/arquivado: cronograma somente leitura.
- Erro: mensagem acima do formulário ou da lista; dados digitados são mantidos.

### 4.7 Cronograma — `cronograma.php?plano=ID`

**Campos (novo item)**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Área | `select` | Sim | Área fixa do ENEM |
| Assunto | `text` | Sim | 2 a 120 caracteres |
| Data prevista | `date` | Sim | Data válida |
| Duração | `number` | Não | 1 a 1440 minutos |
| Descrição | `textarea` | Não | Até 255 caracteres |

**Conteúdo**

- Cabeçalho com o nome e o status do plano.
- Formulário “Adicionar item” apenas em planos `rascunho` ou `ativo`.
- Lista “Itens do cronograma” com área, assunto, data, duração, status e ações.
- Ações por item: concluir, cancelar, reabrir e excluir.

**Botões**

| Botão | Ação |
|---|---|
| Adicionar item | Cria item `pendente` |
| Concluir | Muda para `concluido` e grava `concluido_em` |
| Cancelar | Muda para `cancelado` |
| Reabrir | Volta para `pendente` |
| Excluir | Remove o item, após confirmação |
| Voltar aos planos | Link para `planos.php` |

**Mensagens**

- Sucesso: "Item adicionado ao cronograma." / "Status do item atualizado." / "Item excluído."
- Bloqueio: "Planos concluídos ou arquivados são somente leitura."
- Erro: "Plano não encontrado." / "Item não encontrado." / "Esta mudança de status não é permitida."

**Estados**

- Plano de outro usuário ou inexistente: mensagem e retorno aos planos.
- Plano somente leitura: formulário oculto e ações de status desabilitadas.
- Cronograma vazio: mensagem com o próximo passo.

### 4.8 Redações — `redacoes.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Tema | `text` | Sim | 2 a 200 caracteres |
| Edição | `select` | Não | ENEM 2024, 2025, 2026 ou “Sem edição” |
| Data | `date` | Sim | Padrão: hoje |
| Competências 1–5 | `number` | Sim | 0 a 200 cada |
| Feedback | `textarea` | Não | Até 4000 caracteres |

**Conteúdo**

- Formulário “Nova redação” ou “Editar redação”.
- Prévia da nota total somando as cinco competências.
- Lista “Minhas redações” com tema, edição, data, nota total e ações Editar/Excluir.

**Botões**

| Botão | Ação |
|---|---|
| Registrar redação / Salvar alterações | Valida e grava; a nota total é recalculada no servidor |
| Editar | Abre `redacoes.php?editar=ID` |
| Excluir | Remove a redação, após confirmação |
| Cancelar edição | Volta ao formulário de nova redação |

**Mensagens**

- Sucesso: "Redação registrada." / "Redação atualizada." / "Redação excluída."
- Erro: "Redação não encontrada." / mensagens de validação por competência.

**Estados**

- Sem redações: mensagem e foco no formulário.
- Edição: formulário preenchido, prévia da nota e botão de cancelar.
- Erro: dados digitados são mantidos.

### 4.9 Conta — `conta.php`

**Campos — dados da conta**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Nome | `text` | Sim | 2 a 100 caracteres |
| Email | `email` | Sim | Formato válido e único |

**Campos — trocar senha**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Senha atual | `password` | Sim | Deve conferir |
| Nova senha | `password` | Sim | Mínimo de 6 caracteres |
| Confirmar nova senha | `password` | Sim | Igual à nova |

**Campos — excluir conta**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Senha atual | `password` | Sim | Deve conferir |
| Confirmação | `checkbox` | Sim | Marcar “Entendo que meus dados serão removidos” |

**Botões**

| Botão | Ação |
|---|---|
| Salvar dados | Atualiza nome e email |
| Atualizar senha | Troca a senha e regenera a sessão |
| Excluir minha conta | Remove a conta e os dados, após confirmação e senha correta |

**Mensagens**

- Sucesso: "Dados da conta atualizados." / "Senha atualizada."
- Erro: email em uso, senha atual incorreta, nova senha curta ou confirmação divergente.
- Após excluir: redireciona ao login com "Conta excluída com sucesso."

### 4.10 Usuários — `usuarios.php` (admin)

**Conteúdo**

- Cartões com totais: Usuários, Administradores, Questões, Redações.
- Tabela no desktop e cartões no celular com nome, email, perfil, data de cadastro, planos, questões e redações.
- Somente leitura: o administrador não edita nem exclui outros usuários.

**Acesso**

- Aluno autenticado é redirecionado ao dashboard com "Acesso restrito a administradores."
- Sem sessão, volta ao login.

### 4.11 Sair — `logout.php`

- Ação sem tela própria: destrói a sessão e redireciona ao login.
- Mensagem no login: "Você saiu da sua conta."
- Única ação de navegação feita por link (GET); exclusões continuam exigindo POST.

### 4.12 Confirmação de exclusão

- Implementação: `confirm()` nativo do navegador.
- Questão: "Excluir esta questão? Essa ação não pode ser desfeita."
- Plano: inclui o aviso de que o cronograma será removido em cascata.
- Item, redação e conta: confirmação própria, com senha nos casos de conta.
- Se o aluno cancelar, nada muda.

## 5. Padrões transversais

- **Cabeçalho comum**: marca, navegação (Dashboard, Áreas, + Nova questão, Planos, Redações, Conta), link Usuários apenas para administrador e Sair.
- **Mensagens de sessão (flash)**: exibidas uma única vez na página seguinte.
- **Toasts**: usados em ações `fetch` (excluir questão), com anúncio para leitores de tela.
- **Validação**: no envio e no `blur`; a mensagem do servidor prevalece sobre a do cliente.
- **Fetch**: desabilita controles durante a requisição, preserva os filtros escolhidos e nunca apaga os dados atuais antes de receber a resposta.
- **Erros de rede**: mensagem clara e ação "Tentar novamente"; sem página em branco.
- **Foco**: após erro, permanece no formulário; após excluir, vai para a próxima linha ou para o estado vazio.
- **Status**: plano e item usam selos textuais com as classes de status do `estilo.css`.

## 6. Rotas e redirecionamentos

| URL | Acesso | Comportamento |
|---|---|---|
| `/controls/` | Pública | Sessão ativa: dashboard; senão: login |
| `/controls/login.php` | Pública | Com sessão ativa, redireciona ao dashboard |
| `/controls/cadastro.php` | Pública | Com sessão ativa, redireciona ao dashboard |
| `/controls/dashboard.php` | Logado | Sem sessão: login com aviso |
| `/controls/materias.php` | Logado | Sem sessão: login com aviso |
| `/controls/questao.php` | Logado | Cria; `?editar=ID` edita a própria questão |
| `/controls/planos.php` | Logado | Cria, muda status e exclui planos |
| `/controls/cronograma.php?plano=ID` | Logado | Exige a posse do plano |
| `/controls/redacoes.php` | Logado | Cria; `?editar=ID` edita a própria redação |
| `/controls/conta.php` | Logado | Perfil, senha e exclusão da conta |
| `/controls/usuarios.php` | Admin | Aluno é redirecionado ao dashboard |
| `/controls/logout.php` | Logado | Encerra a sessão e volta ao login |
| `/controls/api/dashboard.php` | Logado | Sem sessão: JSON com erro de autenticação |
| `/controls/api/excluir-questao.php` | Logado | Sem sessão: JSON com erro de autenticação |

IDs inexistentes ou de outro aluno nunca revelam existência: respondem com a mesma mensagem de "não encontrado".

## 7. Checklist de navegação

- [ ] `index.php` decide corretamente entre login e dashboard.
- [ ] Login e cadastro se ligam nos dois sentidos.
- [ ] Cadastro válido volta ao login com aviso; login válido abre o dashboard.
- [ ] O cabeçalho leva a Dashboard, Áreas, Nova questão, Planos, Redações e Conta em um clique.
- [ ] As áreas aparecem como lista fixa, sem criação nem exclusão.
- [ ] Questão cria e edita pelo mesmo formulário, com posse verificada.
- [ ] Planos percorrem todos os status; concluído/arquivado bloqueia novos itens.
- [ ] Cronograma conclui, cancela, reabre e exclui itens.
- [ ] Redações calculam a nota total no servidor e atualizam a prévia.
- [ ] Conta altera perfil, troca senha e exclui a conta com confirmação.
- [ ] Filtros atualizam lista e estatísticas sem recarregar.
- [ ] Exclusão pede confirmação e atualiza a tela sem recarregar.
- [ ] Todo estado vazio tem uma ação de saída.
- [ ] Todo erro tem mensagem e opção de tentar novamente.
- [ ] Páginas internas sem sessão redirecionam ao login.
- [ ] Administrador vê Usuários; aluno é bloqueado.
- [ ] Layout utilizável em 360 px e 1280 px.
