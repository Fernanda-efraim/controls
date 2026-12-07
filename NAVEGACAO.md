# NAVEGACAO.md — Telas e fluxo do EnemFlow

Documento derivado do MVP (F1–F9 do `PRODUCT.md`). Define as telas, o fluxo principal e, para cada tela, campos, botões, mensagens e estados. Regras de código e segurança ficam no `AGENTS.md`; o visual fica no `DESIGN.md`.

## 1. Princípios de navegação

- Toda tela interna exige login; sem sessão, volta ao login com aviso.
- Uma ação principal por tela (Entrar, Criar conta, Registrar questão, Excluir).
- Nenhum beco sem saída: todo estado vazio ou de erro oferece o próximo passo.
- Ações destrutivas sempre pedem confirmação.
- Navegação curta: do dashboard chega-se a tudo em um clique.

## 2. Mapa de telas

| Tela | Arquivo | Acesso | Objetivo |
|---|---|---|---|
| Entrada | `index.php` | Pública | Redirecionar conforme a sessão |
| Login | `login.php` | Pública | Autenticar o aluno |
| Cadastro | `cadastro.php` | Pública | Criar conta |
| Dashboard | `dashboard.php` | Logado | Ver registros + estatísticas + filtros |
| Matérias | `materias.php` | Logado | Criar, listar em tabela com conteúdos e excluir matérias |
| Registrar questão | `questao.php` | Logado | Registrar acerto/erro |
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
5. No dashboard, o aluno alterna entre dashboard, matérias e registro de questão.
6. Filtros e exclusão atualizam o dashboard via `fetch`, sem recarregar.
7. Sair encerra a sessão e volta ao login.

## 4. Telas em detalhe

### 4.1 Login — `login.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Email | `email` | Sim | Formato válido |
| Senha | `password` | Sim | Não vazio |

**Botões**

| Botão | Ação |
|---|---|
| Entrar | Envia o formulário e valida as credenciais |
| Criar conta | Link para `cadastro.php` |

**Mensagens**

- Validação: "Informe seu email." / "Informe sua senha."
- Erro de credencial: "Email ou senha inválidos." (genérica, sem revelar qual campo errou)
- Sucesso de cadastro: "Conta criada. Faça login."
- Sessão expirada: "Faça login para continuar."
- Logout: "Você saiu da sua conta."

**Estados**

- Carregando: botão muda para "Entrando..." e fica desabilitado.
- Lista vazia: não se aplica.
- Sucesso: redireciona ao dashboard, sem tela intermediária.
- Erro: alerta acima do formulário; o email digitado é mantido.

**Navegação**

- Entradas: `index.php`, logout, link do cadastro.
- Saídas: dashboard (sucesso); cadastro (link).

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

- Validação por campo: "Informe seu nome." / "Informe um email válido." / "A senha deve ter pelo menos 6 caracteres."
- Email repetido: "Este email já está cadastrado."
- Sucesso: volta ao login com "Conta criada. Faça login."
- Erro inesperado: "Não foi possível criar a conta. Tente novamente."

**Estados**

- Carregando: botão "Criando conta..." desabilitado.
- Lista vazia: não se aplica.
- Sucesso: redireciona ao login com aviso.
- Erro: mensagem junto ao campo ou alerta acima do formulário.

**Navegação**

- Entradas: link do login.
- Saídas: login (sucesso ou link).

### 4.3 Dashboard — `dashboard.php`

**Campos (filtros)**

| Campo | Tipo | Padrão | Opções |
|---|---|---|---|
| Matéria | `select` | Todas | Todas + matérias do aluno |
| Período | `select` | Todo o período | Últimos 7 dias, Mês atual, Todo o período |
| Ordem | `select` | Mais recentes | Mais recentes, Mais antigas |

**Conteúdo**

- Quatro cartões: Total de questões, Acertos, Erros, Percentual de acerto.
- Por matéria: nome, acertos/total e barra de progresso com percentual.
- Por assunto: agrupado por matéria em `<details>` (abre e fecha sem JS).
- Lista de registros: matéria, assunto, selo Acertou/Errou, data e botão Excluir.

**Botões**

| Botão | Ação |
|---|---|
| Nova questão | Link para `questao.php` |
| Matérias | Link para `materias.php` |
| Sair | Link para `logout.php` |
| Excluir | Exclui a questão via `fetch`, após confirmação |
| Tentar novamente | Repete a carga após erro |
| Limpar filtros | Volta matéria para "Todas" e período para "Todo o período" |

**Mensagens**

- Confirmação: "Excluir esta questão? Essa ação não pode ser desfeita."
- Sucesso (vindo de outra tela): "Questão registrada." / "Matéria e questões excluídas."
- Sucesso na própria tela: "Questão excluída."
- Erro de carga: "Não foi possível carregar os dados. Tente novamente."
- Erro de exclusão: "Não foi possível excluir a questão. Tente novamente."
- Vazio geral: "Você ainda não registrou nenhuma questão."
- Vazio por filtro: "Nenhuma questão neste período."

**Estados**

- Carregando inicial: esqueleto nos cartões e na lista com o texto "Carregando seus registros...".
- Carregando filtro: selects desabilitados, lista e números em esqueleto, `aria-busy` ativo.
- Lista vazia geral: cartões com 0 e 0%, mensagem e botão "Registrar questão".
- Lista vazia por filtro: mensagem, botão "Limpar filtros" e estatísticas zeradas.
- Matéria sem registros no período: barra em 0% com a legenda "sem registros no período".
- Sucesso: linha removida e números atualizados na hora; se era a última, aparece o estado vazio.
- Erro: alerta acima da seção com "Tentar novamente"; os dados atuais permanecem.

**Regras dos filtros**

- O período afeta lista e estatísticas (RN26).
- A matéria selecionada afeta a lista, os totais gerais e o detalhe por assunto; a comparação por matéria continua mostrando todas as matérias do período.
- A ordem afeta apenas a lista.

**Navegação**

- Entradas: login, cadastro concluído, matérias, registro de questão.
- Saídas: matérias, nova questão, sair; exclusão e filtros sem troca de página.

### 4.4 Matérias — `materias.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Nome da matéria | `text` | Sim | 2 a 50 caracteres; único por aluno |

**Conteúdo**

- Formulário de criação no topo.
- Tabela **Matérias registradas**, com uma linha por matéria do aluno:
  - Matéria
  - Conteúdos registrados (prévia dos assuntos + total de questões)
  - Acertos
  - Erros
  - Percentual de acerto
  - Ações
- Em "Ver conteúdos", a linha expande uma sub-tabela com Assunto, Resultado e Data dos conteúdos registrados naquela matéria. A exclusão de questão continua no dashboard.
- Ordenação por nome; cada aluno vê somente as próprias matérias.
- A tabela é somente leitura quanto aos conteúdos: criar e excluir questão continuam no dashboard (F3/F7).
- No celular, a tabela vira cartões empilhados com os mesmos dados.

**Botões**

| Botão | Ação |
|---|---|
| Criar matéria | Valida e grava a matéria |
| Ver conteúdos | Expande ou recolhe a sub-tabela com assunto, resultado e data |
| Excluir | Remove a matéria e suas questões, após confirmação |
| Voltar ao dashboard | Link para `dashboard.php` |

**Mensagens**

- Validação: "Informe o nome da matéria."
- Nome repetido: "Você já tem uma matéria com esse nome."
- Sucesso: "Matéria criada."
- Confirmação: "Excluir 'Matemática'? As 12 questões vinculadas também serão excluídas."
- Sucesso na exclusão: "Matéria e 12 questões excluídas."
- Conteúdos: "Nenhum conteúdo registrado nesta matéria."
- Erro de carga: "Não foi possível carregar as matérias. Tente novamente."
- Erro: "Não foi possível salvar a matéria. Tente novamente." / "Não foi possível excluir a matéria. Tente novamente."

**Estados**

- Carregando: esqueleto de linhas na tabela, com o cabeçalho mantido.
- Lista vazia: "Nenhuma matéria registrada. Crie a primeira para começar a registrar conteúdos." com o foco no campo de nome; nenhuma tabela é exibida.
- Conteúdos vazios: matéria sem questões mostra a sub-tabela com "Nenhum conteúdo registrado nesta matéria."
- Sucesso: campo limpo, mensagem exibida, nova linha na tabela e totais atualizados; exclusão remove a linha e atualiza o resumo.
- Erro: mensagem junto ao campo ou alerta acima da tabela; o conteúdo digitado é mantido e a tabela anterior permanece.

**Navegação**

- Entradas: dashboard.
- Saídas: dashboard (voltar) e nova questão (atalho opcional no cabeçalho).

### 4.5 Registrar questão — `questao.php`

**Campos**

| Campo | Tipo | Obrigatório | Regras |
|---|---|---|---|
| Matéria | `select` | Sim | Apenas matérias do próprio aluno |
| Assunto | `text` | Sim | 2 a 100 caracteres, texto livre |
| Resultado | `radio` | Sim | Acertou ou Errou |
| Data | texto somente leitura | Automático | Data do registro, preenchida pelo servidor |

**Botões**

| Botão | Ação |
|---|---|
| Registrar questão | Valida e grava o registro |
| Cancelar | Volta ao dashboard sem salvar |

**Mensagens**

- Validação: "Escolha a matéria." / "Informe o assunto." / "Marque se acertou ou errou."
- Matéria inválida: "Matéria não encontrada." (ID inexistente ou de outro aluno)
- Sucesso: volta ao dashboard com "Questão registrada."
- Erro: "Não foi possível salvar o registro. Tente novamente."

**Estados**

- Carregando: select de matérias com "Carregando matérias...".
- Lista vazia de matérias: aviso "Cadastre uma matéria antes de registrar questões." com botão "Criar matéria".
- Sucesso: redireciona ao dashboard com aviso.
- Erro: mensagem junto ao campo ou alerta; dados preenchidos são mantidos.

**Navegação**

- Entradas: dashboard (botão Nova questão), atalho das matérias.
- Saídas: dashboard (sucesso, cancelar ou voltar).

### 4.6 Sair — `logout.php`

- Ação sem tela própria: destrói a sessão e redireciona ao login.
- Mensagem no login: "Você saiu da sua conta."
- Única ação de navegação feita por link (GET); exclusões continuam exigindo POST.

### 4.7 Confirmação de exclusão

- Implementação do MVP: `confirm()` nativo do navegador.
- Questão: "Excluir esta questão? Essa ação não pode ser desfeita."
- Matéria: inclui a quantidade de questões em cascata.
- Botões: Cancelar (padrão) e Excluir.
- Se o aluno cancelar, nada muda e o foco volta ao botão Excluir da linha.

## 5. Padrões transversais

- **Cabeçalho comum**: nome do app, navegação (Dashboard, Matérias, Nova questão), link Usuários apenas para administrador e Sair; em telas internas menores, link Voltar.
- **Mensagens de sessão (flash)**: exibidas uma única vez na página seguinte (cadastro, logout, registro, exclusão de matéria).
- **Toasts**: usados em ações `fetch` (excluir questão), com duração de 4 segundos e anúncio para leitores de tela.
- **Validação**: no envio e no `blur`; a mensagem do servidor prevalece sobre a do cliente.
- **Fetch**: desabilita controles durante a requisição, preserva os filtros escolhidos e nunca apaga os dados atuais antes de receber a resposta.
- **Erros de rede**: mensagem clara e ação "Tentar novamente"; sem página em branco.
- **Foco**: após erro, permanece no formulário; após excluir, vai para a próxima linha ou para o estado vazio.

## 6. Rotas e redirecionamentos

| URL | Acesso | Comportamento |
|---|---|---|
| `/controls/` | Pública | Sessão ativa: dashboard; senão: login |
| `/controls/login.php` | Pública | Com sessão ativa, redireciona ao dashboard |
| `/controls/cadastro.php` | Pública | Com sessão ativa, redireciona ao dashboard |
| `/controls/dashboard.php` | Logado | Sem sessão: login com aviso |
| `/controls/materias.php` | Logado | Sem sessão: login com aviso |
| `/controls/questao.php` | Logado | Sem sessão: login com aviso |
| `/controls/logout.php` | Logado | Encerra a sessão e volta ao login |
| `/controls/api/dashboard.php` | Logado | Sem sessão: JSON com erro de autenticação |
| `/controls/api/excluir-questao.php` | Logado | Sem sessão: JSON com erro de autenticação |

IDs inexistentes ou de outro aluno nunca revelam existência: respondem com a mesma mensagem de "não encontrado".

## 7. Checklist de navegação

- [ ] `index.php` decide corretamente entre login e dashboard.
- [ ] Login e cadastro se ligam nos dois sentidos.
- [ ] Cadastro válido volta ao login com aviso; login válido abre o dashboard.
- [ ] Do dashboard chega-se a matérias, nova questão e sair em um clique.
- [ ] A tabela de matérias mostra os conteúdos registrados, contagens e percentual; expandir revela assunto, resultado e data.
- [ ] Filtros atualizam lista e estatísticas sem recarregar.
- [ ] Exclusão pede confirmação e atualiza a tela sem recarregar.
- [ ] Todo estado vazio tem uma ação de saída.
- [ ] Todo erro tem mensagem e opção de tentar novamente.
- [ ] Páginas internas sem sessão redirecionam ao login.
- [ ] Layout utilizável em 360 px e 1280 px.
