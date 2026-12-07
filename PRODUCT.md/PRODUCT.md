# PRODUCT.md — EnemFlow

Sistema de acompanhamento do ENEM com áreas fixas, questões, planos de estudo, cronograma e redações.

---

## 1. Problema

Estudantes do ensino médio que vão prestar o ENEM precisam acompanhar o desempenho por área, organizar a rotina de estudos e registrar redações, mas não têm um lugar simples para fazer isso.

O sistema resolve o problema permitindo que o aluno registre questões (área, assunto, resultado e, opcionalmente, o conteúdo da questão), acompanhe acertos, erros e percentual por área e assunto, monte planos de estudo com cronograma, registre redações com as cinco competências e mantenha sua conta atualizada.

> **Nota:** correção automática de redação, login social, envio de email, sincronização, notificações e uso offline continuam fora do escopo.

---

## 2. Público

- **Quem usa:** estudantes do ensino médio que vão prestar o ENEM.
- **Uso:** individual — cada aluno vê apenas os próprios registros.
- **Multiusuário:** sim, com login simples (email + senha).
- **Administrador:** consulta a lista de cadastros; não acessa dados de estudo dos alunos.
- **Dispositivos:** celular e computador (layout responsivo em 360 px e 1280 px).
- **Perfil:** usuário leigo; interface simples e direta.

---

## 3. Escopo

### 3.1 Stack

| Item | Definição |
|---|---|
| Linguagens | **PHP + MySQL + HTML + CSS + JavaScript** |
| PHP | Backend: login, sessão, validação e CRUD |
| MySQL | Única fonte de armazenamento |
| JavaScript | Validação, confirmação de exclusão, atualização de estatísticas sem recarregar, filtros e prévia da nota da redação |
| Offline | ❌ Fora |
| Armazenamento | Somente MySQL |
| Interface | HTML/CSS próprios + FlyonUI v1.3.1 compilado localmente |

### 3.2 Funcionalidades

| # | Funcionalidade | Descrição |
|---|---|---|
| **F1** | Login e cadastro | Nome, email e senha (hash). Sessão PHP. |
| **F2** | Áreas fixas do ENEM | Quatro áreas oficiais definidas no banco; o aluno apenas consulta e referencia, sem criar ou excluir. |
| **F3** | Registro de questão | Área + assunto + resultado + data; edição opcional com enunciado, alternativas A–E, resposta correta, resposta marcada e fonte. |
| **F4** | Edição de questão | O aluno edita as próprias questões, inclusive o conteúdo e a data. |
| **F5** | Listagem com filtro por área e ordenação | Ver registros, filtrar por área e ordenar por data (mais recente/mais antiga). |
| **F6** | Filtro por período | Ver registros dos últimos 7 dias, do mês ou de todo o período. |
| **F7** | Estatísticas | Acertos, erros e percentual — geral, por área e por assunto. |
| **F8** | Excluir questão | Remover questão com confirmação, sem recarregar e com CSRF. |
| **F9** | Destaques visuais e barra de progresso | Acerto em verde, erro em vermelho; barra de % por área; total de questões; mensagem de lista vazia. |
| **F10** | Edições do ENEM | Edições de referência (2024, 2025, 2026) usadas como vínculo opcional em questões, planos e redações. |
| **F11** | Planos de estudo | Criar plano com edição, objetivo e período; status `rascunho`, `ativo`, `concluido` e `arquivado`. |
| **F12** | Cronograma | Itens por plano com área, assunto, descrição, data prevista e duração; concluir, cancelar, reabrir e excluir. Plano concluído/arquivado é somente leitura. |
| **F13** | Redações | Registrar tema, edição opcional e cinco competências (0–200); nota total calculada no servidor; editar e excluir. |
| **F14** | Conta do aluno | Alterar nome/email, trocar senha com confirmação da senha atual e excluir a própria conta. |
| **F15** | Área do administrador | Lista de usuários com perfil, data de cadastro, totais de planos, questões e redações. Somente leitura. |

### 3.3 Fora do escopo

- Correção automática de redação
- Login com Gmail ou outra rede social
- Recuperação de senha por email (sem SMTP)
- Sincronização e notificações
- Banco de questões com conteúdo real
- Metas e tarefas avulsas
- Exportar JSON/PDF
- Offline / Service Worker / localStorage
- Edição de dados de outros usuários pelo administrador
- Perfil de professor ou responsável
- Simulados com agrupamento de questões

---

## 4. Regras de negócio

- Cada usuário tem um perfil: `aluno` ou `admin`.
- O administrador edita apenas a própria conta e não acessa planos, questões ou redações de terceiros.
- As áreas são fixas: Linguagens, Ciências Humanas, Ciências da Natureza e Matemática.
- O assunto é texto livre e pode se repetir; a área não se repete por questão.
- Uma questão pertence a um único aluno, a uma área e, opcionalmente, a uma edição.
- Quando a questão tem resposta correta e resposta marcada, o resultado (`acertou`) precisa ser coerente; com apenas uma das duas, o cadastro é recusado.
- Um plano pertence a um aluno e a uma edição; datas de fim não podem ser anteriores ao início.
- Transições de plano: `rascunho` → `ativo`; `ativo` → `concluido` ou `arquivado`; `concluido` → `arquivado`.
- Itens do cronograma só podem ser criados ou editados em planos `rascunho` ou `ativo`.
- Transições de item: `pendente` → `concluido` ou `cancelado`; `concluido`/`cancelado` → `pendente`; concluir registra `concluido_em`.
- Uma redação pertence a um aluno, tem cinco competências de 0 a 200 e nota total igual à soma.
- Excluir plano remove o cronograma; excluir a conta remove planos, questões e redações.

---

## 5. Estrutura de dados (MySQL — 7 tabelas)

| Tabela | Papel |
|---|---|
| `usuarios` | Conta, perfil e senha com hash. |
| `areas_enem` | Quatro áreas fixas do ENEM. |
| `edicoes_enem` | Edições de referência por ano. |
| `planos_estudos` | Plano por aluno, edição, período e status. |
| `itens_cronograma` | Tarefas do plano com área, data e duração. |
| `questoes` | Registro de questão com resultado e conteúdo opcional. |
| `redacoes` | Tema, competências e nota total. |

---

## 6. Telas

| Tela | Arquivo | Acesso |
|---|---|---|
| Login | `login.php` | Público |
| Cadastro | `cadastro.php` | Público |
| Dashboard | `dashboard.php` | Aluno autenticado |
| Áreas do ENEM | `materias.php` | Aluno autenticado |
| Registrar/editar questão | `questao.php` | Aluno autenticado |
| Planos de estudo | `planos.php` | Aluno autenticado |
| Cronograma | `cronograma.php?plano=ID` | Aluno autenticado (dono do plano) |
| Redações | `redacoes.php` | Aluno autenticado |
| Conta | `conta.php` | Aluno autenticado |
| Usuários | `usuarios.php` | Somente administrador |

---

## 7. Critérios de sucesso

- O aluno registra, edita e exclui questões sem recarregar a página.
- O dashboard reflete área, período e ordem escolhidos.
- Planos e cronograma respeitam os estados e o bloqueio de leitura.
- A redação mostra a nota total correta antes e depois de salvar.
- A conta pode ser alterada e excluída com segurança.
- Dois alunos não enxergam nem alteram dados um do outro.
- O layout funciona em 360 px e 1280 px.
