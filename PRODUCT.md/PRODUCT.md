# PRODUCT.md — EnemFlow (versão 3 dias)

Sistema de registro de desempenho por matéria para o ENEM.

---

## 1. Problema

Estudantes do ensino médio que vão prestar o ENEM precisam acompanhar seu desempenho nas matérias, mas não têm um lugar simples para registrar quais questões acertaram ou erraram e visualizar seu percentual de acerto.

O sistema resolve isso permitindo que o aluno **cadastre suas próprias matérias**, registre questões (matéria + assunto + acertou/errou) e veja, de forma clara, **acertos, erros e percentual** — no geral, por matéria e por assunto — com filtros por período.

> **Nota:** versão adaptada ao prazo de 3 dias. Correção automática, Gmail, sincronização, notificações, cronograma, metas, tarefas e offline **não cabem** neste prazo.

---

## 2. Público

- **Quem usa:** estudantes do ensino médio que vão prestar o ENEM.
- **Uso:** individual — cada aluno vê apenas seus próprios registros.
- **Multiusuário:** sim, com login simples (email + senha).
- **Dispositivos:** celular e computador (layout responsivo).
- **Perfil:** usuário leigo; interface simples e direta.

---

## 3. Escopo

### 3.1 Stack

| Item | Definição |
|---|---|
| Linguagens | **PHP + MySQL + HTML + CSS + JavaScript** |
| PHP | Backend: login, sessão, CRUD de matérias e questões |
| MySQL | Única fonte de armazenamento |
| JavaScript | Validação, confirmação de exclusão, atualização de estatísticas sem recarregar, filtro por período |
| Offline | ❌ Fora |
| Armazenamento | Somente MySQL |
| Prazo | **3 dias** |
| Dev | Iniciante |

### 3.2 Funcionalidades do MVP

| # | Funcionalidade | Descrição |
|---|---|---|
| **F1** | Login e cadastro | Nome, email e senha (hash). Sessão PHP. |
| **F2** | Cadastro de matérias pelo aluno | O aluno cria, lista e exclui suas próprias matérias. |
| **F3** | Registro de questão | Matéria + assunto + resultado (acertou/errou) + data. |
| **F4** | Listagem com filtro por matéria e ordenação | Ver registros, filtrar por matéria, ordenar por data (mais recente/mais antiga). |
| **F5** | Filtro por período | Ver registros dos últimos 7 dias, do mês ou de todo o período. |
| **F6** | Estatísticas | Acertos, erros e percentual — geral, por matéria e por assunto. |
| **F7** | Excluir registro | Remover questão com confirmação. |
| **F8** | Destaques visuais e barra de progresso | Acerto em verde, erro em vermelho; barra de % de acerto por matéria; total de questões registradas; mensagem de lista vazia. |
| **F9** | Interatividade com JavaScript | Validação no cliente, confirmação de exclusão, atualização sem recarregar, filtro por período dinâmico. |

### 3.3 Fora do escopo

- Correção automática de redação
- Login com Gmail
- Sincronização
- Notificações
- Banco de questões com conteúdo real
- Cronograma, metas, tarefas, redação
- Exportar JSON/PDF
- Offline / Service Worker / localStorage
- Gráfico (fica como opcional, se sobrar tempo)

### 3.4 Estrutura de dados (MySQL — 3 tabelas)

- `usuarios`: `perfil` (`aluno` ou `admin`) define o acesso à área administrativa de cadastros.
