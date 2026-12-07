# MODELO-LOGICO.md — Modelo lógico relacional do EnemFlow

Derivado do modelo conceitual aprovado e do schema implementado em `sql/schema.sql`. Usa MySQL/MariaDB, `utf8mb4`, InnoDB e chaves substitutas (`id`) em todas as tabelas.

**Legenda:** `PK` = chave primária; `FK` = chave estrangeira; `UK` = restrição de unicidade; `NULL` = campo opcional; `NOT NULL` = obrigatório.

## 1. Visão geral dos relacionamentos

```
usuarios (1) ──< (0..N) planos_estudos (1) ──< (0..N) itens_cronograma
    │                     │                              │
    │                     └── edicao_id ──> edicoes_enem  │
    │                                            ^        └── area_id ──> areas_enem
    ├──< (0..N) questoes ── area_id ────────────┘
    │                 └── edicao_id (opcional) ──┘
    └──< (0..N) redacoes
                      └── edicao_id (opcional) ──> edicoes_enem
```

| Relacionamento | Cardinalidade | Obrigatoriedade |
|---|---|---|
| `usuarios` → `planos_estudos` | 1 : 0..N | Todo plano tem exatamente um dono |
| `usuarios` → `questoes` | 1 : 0..N | Toda questão tem exatamente um dono |
| `usuarios` → `redacoes` | 1 : 0..N | Toda redação tem exatamente um dono |
| `edicoes_enem` → `planos_estudos` | 1 : 0..N | Todo plano referencia uma edição |
| `edicoes_enem` → `questoes` | 1 : 0..N | Edição opcional na questão |
| `edicoes_enem` → `redacoes` | 1 : 0..N | Edição opcional na redação |
| `planos_estudos` → `itens_cronograma` | 1 : 0..N | Todo item pertence a um plano |
| `areas_enem` → `itens_cronograma` | 1 : 0..N | Todo item referencia uma área |
| `areas_enem` → `questoes` | 1 : 0..N | Toda questão referencia uma área |

Não há relacionamentos N:N: cada vínculo é resolvido por uma FK direta.

## 2. Tabelas

### 2.1 `usuarios`

Conta de acesso. O perfil define a área administrativa.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador da conta |
| `nome` | `VARCHAR(100)` | Sim | — | Nome de exibição |
| `email` | `VARCHAR(190)` | Sim | UK | Login; não pode repetir |
| `perfil` | `VARCHAR(20)` | Sim | DEFAULT `'aluno'` | `aluno` ou `admin` |
| `senha_hash` | `VARCHAR(255)` | Sim | — | Resultado de `password_hash` |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |
| `atualizado_em` | `DATETIME` | Sim | DEFAULT/ON UPDATE | Automático |

- **PK:** `id`.
- **FK:** nenhuma.
- **Unicidade:** `email`.
- **Campos opcionais:** nenhum.
- **Restrições declaradas:** `NOT NULL` e `UNIQUE(email)`.
- **Não declaradas no banco:** `perfil IN ('aluno','admin')`; senha mínima; formato de email.

### 2.2 `areas_enem`

As quatro áreas fixas do ENEM. O aluno consulta, mas não cria nem exclui.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador da área |
| `nome` | `VARCHAR(100)` | Sim | UK | Nome oficial da área |
| `descricao` | `VARCHAR(255)` | Não | — | Texto de apoio |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |

- **PK:** `id`.
- **FK:** nenhuma.
- **Unicidade:** `nome`.
- **Campos opcionais:** `descricao`.
- **Restrições declaradas:** `NOT NULL` e `UNIQUE(nome)`.
- **Não declaradas no banco:** conjunto fechado de quatro áreas; ausência de CRUD é garantida pela aplicação e pelo seed.

### 2.3 `edicoes_enem`

Edições de referência do ENEM.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador da edição |
| `ano` | `SMALLINT UNSIGNED` | Sim | UK composta | Ano da prova |
| `nome` | `VARCHAR(50)` | Sim | UK composta | Ex.: `ENEM 2025` |
| `data_prova` | `DATE` | Não | — | Data oficial da prova |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |

- **PK:** `id`.
- **FK:** nenhuma.
- **Unicidade:** `UNIQUE(ano, nome)`.
- **Campos opcionais:** `data_prova`.
- **Restrições declaradas:** `NOT NULL` e `UNIQUE(ano, nome)`.
- **Não declaradas no banco:** faixa válida de ano; edição existente é validada na aplicação ao vincular.

### 2.4 `planos_estudos`

Plano de estudo de um aluno para uma edição.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador do plano |
| `usuario_id` | `INT UNSIGNED` | Sim | FK → `usuarios.id` | Dono do plano |
| `edicao_id` | `INT UNSIGNED` | Sim | FK → `edicoes_enem.id` | Edição alvo |
| `nome` | `VARCHAR(100)` | Sim | — | Nome livre; pode repetir |
| `objetivo` | `VARCHAR(255)` | Não | — | Texto livre |
| `data_inicio` | `DATE` | Sim | — | Início do plano |
| `data_fim` | `DATE` | Não | — | Fim previsto |
| `status` | `VARCHAR(20)` | Sim | DEFAULT `'rascunho'` | `rascunho`, `ativo`, `concluido` ou `arquivado` |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |
| `atualizado_em` | `DATETIME` | Sim | DEFAULT/ON UPDATE | Automático |

- **PK:** `id`.
- **FK:** `usuario_id` (CASCADE ao excluir o usuário); `edicao_id` (RESTRICT ao excluir a edição).
- **Unicidade:** nenhuma. Um aluno pode ter planos com o mesmo nome.
- **Campos opcionais:** `objetivo`, `data_fim`.
- **Restrições declaradas:** `NOT NULL` nas FKs, datas e nome.
- **Não declaradas no banco:** `data_fim >= data_inicio`; status dentro do conjunto; transições de status; posse do plano.

### 2.5 `itens_cronograma`

Tarefas de um plano.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador do item |
| `plano_id` | `INT UNSIGNED` | Sim | FK → `planos_estudos.id` | Plano dono do item |
| `area_id` | `INT UNSIGNED` | Sim | FK → `areas_enem.id` | Área estudada |
| `assunto` | `VARCHAR(120)` | Sim | — | Texto livre; pode repetir |
| `descricao` | `VARCHAR(255)` | Não | — | Detalhe da tarefa |
| `data_prevista` | `DATE` | Sim | — | Data planejada |
| `duracao_prevista` | `SMALLINT UNSIGNED` | Não | — | Minutos |
| `status` | `VARCHAR(20)` | Sim | DEFAULT `'pendente'` | `pendente`, `concluido` ou `cancelado` |
| `concluido_em` | `DATETIME` | Não | — | Preenchido ao concluir |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |
| `atualizado_em` | `DATETIME` | Sim | DEFAULT/ON UPDATE | Automático |

- **PK:** `id`.
- **FK:** `plano_id` (CASCADE ao excluir o plano); `area_id` (RESTRICT ao excluir a área).
- **Unicidade:** nenhuma.
- **Campos opcionais:** `descricao`, `duracao_prevista`, `concluido_em`.
- **Restrições declaradas:** `NOT NULL` em plano, área, assunto, data e status.
- **Não declaradas no banco:** duração entre 1 e 1440; transições de status; `concluido_em` coerente com o status; plano editável (`rascunho`/`ativo`); posse via plano.

### 2.6 `questoes`

Registro de desempenho em uma questão, com conteúdo opcional.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador da questão |
| `usuario_id` | `INT UNSIGNED` | Sim | FK → `usuarios.id` | Dono do registro |
| `area_id` | `INT UNSIGNED` | Sim | FK → `areas_enem.id` | Área do ENEM |
| `edicao_id` | `INT UNSIGNED` | Não | FK → `edicoes_enem.id` | Edição de origem |
| `assunto` | `VARCHAR(100)` | Sim | — | Texto livre; pode repetir |
| `enunciado` | `TEXT` | Não | — | Conteúdo da questão |
| `alternativa_a` | `VARCHAR(500)` | Não | — | Alternativa A |
| `alternativa_b` | `VARCHAR(500)` | Não | — | Alternativa B |
| `alternativa_c` | `VARCHAR(500)` | Não | — | Alternativa C |
| `alternativa_d` | `VARCHAR(500)` | Não | — | Alternativa D |
| `alternativa_e` | `VARCHAR(500)` | Não | — | Alternativa E |
| `resposta_correta` | `CHAR(1)` | Não | — | `A`–`E` |
| `resposta_marcada` | `CHAR(1)` | Não | — | `A`–`E` |
| `acertou` | `TINYINT(1)` | Sim | — | `1` acertou, `0` errou |
| `fonte` | `VARCHAR(150)` | Não | — | Ex.: `ENEM 2025, questão 12` |
| `data_registro` | `DATE` | Sim | — | Data do estudo |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |
| `atualizado_em` | `DATETIME` | Sim | DEFAULT/ON UPDATE | Automático |

- **PK:** `id`.
- **FK:** `usuario_id` (CASCADE ao excluir o usuário); `area_id` (RESTRICT); `edicao_id` (RESTRICT, opcional).
- **Unicidade:** nenhuma. Assunto e área podem repetir entre questões.
- **Campos opcionais:** `edicao_id`, `enunciado`, as cinco alternativas, as duas respostas e `fonte`.
- **Restrições declaradas:** `NOT NULL` em dono, área, assunto, resultado e data.
- **Não declaradas no banco:** `acertou IN (0,1)`; respostas `A`–`E`; coerência entre respostas e resultado; limites de texto; posse.

### 2.7 `redacoes`

Redação com as cinco competências e nota total.

| Campo | Tipo | Obrigatório | Chave/restrição | Observação |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | Sim | PK, AUTO_INCREMENT | Identificador da redação |
| `usuario_id` | `INT UNSIGNED` | Sim | FK → `usuarios.id` | Dono da redação |
| `edicao_id` | `INT UNSIGNED` | Não | FK → `edicoes_enem.id` | Edição de referência |
| `tema` | `VARCHAR(200)` | Sim | — | Tema proposto |
| `data_registro` | `DATE` | Sim | — | Data da redação |
| `competencia_1` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | 0 a 200 |
| `competencia_2` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | 0 a 200 |
| `competencia_3` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | 0 a 200 |
| `competencia_4` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | 0 a 200 |
| `competencia_5` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | 0 a 200 |
| `nota_total` | `SMALLINT UNSIGNED` | Sim | DEFAULT `0` | Soma das competências |
| `feedback` | `TEXT` | Não | — | Observações |
| `criado_em` | `DATETIME` | Sim | DEFAULT `CURRENT_TIMESTAMP` | Automático |
| `atualizado_em` | `DATETIME` | Sim | DEFAULT/ON UPDATE | Automático |

- **PK:** `id`.
- **FK:** `usuario_id` (CASCADE ao excluir o usuário); `edicao_id` (RESTRICT, opcional).
- **Unicidade:** nenhuma.
- **Campos opcionais:** `edicao_id`, `feedback`.
- **Restrições declaradas:** `NOT NULL` e DEFAULT `0` nas competências e na nota total.
- **Não declaradas no banco:** competências entre 0 e 200; `nota_total = soma`; limites de texto; posse.

## 3. Ações referenciais

| FK | Ao excluir o pai | Efeito |
|---|---|---|
| `planos_estudos.usuario_id` | `usuarios` | CASCADE: planos do usuário são removidos |
| `itens_cronograma.plano_id` | `planos_estudos` | CASCADE: cronograma do plano é removido |
| `questoes.usuario_id` | `usuarios` | CASCADE: questões do usuário são removidas |
| `redacoes.usuario_id` | `usuarios` | CASCADE: redações do usuário são removidas |
| `questoes.area_id` / `itens_cronograma.area_id` | `areas_enem` | RESTRICT: área com uso não pode ser excluída |
| `planos_estudos.edicao_id` | `edicoes_enem` | RESTRICT: edição com plano não pode ser excluída |
| `questoes.edicao_id` / `redacoes.edicao_id` | `edicoes_enem` | RESTRICT: edição referenciada não pode ser excluída |

Assim, excluir a conta remove planos, itens, questões e redações em cascata, enquanto áreas e edições ficam protegidas.

## 4. Como cada regra de negócio é garantida

| # | Regra de negócio | Garantia | Mecanismo | Precisa validar na aplicação? |
|---|---|---|---|---|
| 1 | Email único por conta | **BD** | `UNIQUE(email)` | Sim, para mensagem amigável e corrida de cadastro |
| 2 | Senha armazenada com hash | **APP** | `password_hash` / `password_verify` | Sim |
| 3 | Perfil apenas `aluno` ou `admin` | **APP** | Cadastro não aceita perfil; seed cria o admin | Sim, se um dia houver formulário de perfil |
| 4 | Administrador edita apenas a própria conta | **APP** | `require_login`; `conta.php` usa o `usuario_id` da sessão | Sim |
| 5 | Administrador não acessa dados de estudo de terceiros | **APP** | `usuarios.php` é somente leitura; consultas de estudo filtram pela sessão | Sim |
| 6 | Áreas fixas, sem criar nem excluir | **APP + seed** | Não há endpoint de CRUD de áreas; seed insere as quatro | Sim (ausência de rota) |
| 7 | Cada questão pertence a uma única área | **BD** | `questoes.area_id NOT NULL` + FK | Não para a cardinalidade; sim para validar a área recebida |
| 8 | Edição é opcional na questão e na redação | **BD** | `edicao_id NULL` + FK | Sim, quando um ID é enviado |
| 9 | Assunto é livre e pode repetir | **BD** | Sem `UNIQUE` em `assunto` | Sim, apenas limites de tamanho |
| 10 | Questão pertence ao aluno da sessão | **APP** | `WHERE usuario_id = :usuario_id` em consultas, edição e exclusão | Sim |
| 11 | Resultado coerente com as respostas | **APP** | Regra em `questao.php`: respostas completas e `acertou` igual à comparação | Sim |
| 12 | Plano pertence a um aluno e a uma edição | **BD** | `usuario_id NOT NULL` e `edicao_id NOT NULL` + FKs | Sim para a posse; a edição existe via FK |
| 13 | Data final não anterior à inicial | **APP** | Comparação em `planos.php` | Sim |
| 14 | Transições de plano válidas | **APP** | `transicoes_plano()`: rascunho→ativo; ativo→concluído/arquivado; concluído→arquivado | Sim |
| 15 | Plano concluído/arquivado é somente leitura | **APP** | `cronograma.php` bloqueia POST quando o status não é rascunho/ativo | Sim |
| 16 | Itens só em plano editável | **APP** | Mesma verificação de `pode_editar` | Sim |
| 17 | Transições de item válidas | **APP** | pendente→concluído/cancelado; concluído/cancelado→pendente | Sim |
| 18 | `concluido_em` acompanha o status | **APP** | `atualizar_status_item` grava a data ao concluir e limpa ao reabrir | Sim |
| 19 | Duração entre 1 e 1440 minutos | **APP** | `FILTER_VALIDATE_INT` com faixa + `min`/`max` no HTML | Sim |
| 20 | Competências entre 0 e 200 | **APP** | `FILTER_VALIDATE_INT` com faixa | Sim |
| 21 | Nota total é a soma das competências | **APP** | `redacoes.php` recalcula antes de salvar | Sim |
| 22 | Excluir conta remove dados em cascata | **BD** | FKs `ON DELETE CASCADE` | Não |
| 23 | Excluir plano remove o cronograma | **BD** | `itens_cronograma.plano_id ON DELETE CASCADE` | Não |
| 24 | Isolamento entre alunos | **APP** | Toda consulta de estudo filtra por `usuario_id`; posse verificada em edição/exclusão | Sim |
| 25 | Criar, alterar e excluir apenas via POST | **APP** | Formulários e endpoints usam `POST` | Sim |
| 26 | CSRF em todo POST | **APP** | `csrf_token()` / `csrf_valido()` | Sim |
| 27 | Saída HTML escapada | **APP** | `e()` em toda impressão | Sim |
| 28 | Dados do usuário no JS via `textContent` | **APP** | `assets/js/dashboard.js` | Sim |

## 5. Regras que dependem da aplicação

O banco garante existência, unicidade e cascata, mas não garante:

- **Posse dos registros.** As FKs provam que o usuário existe, não que o registro pertence a ele. Toda consulta, edição e exclusão precisa filtrar pelo `usuario_id` da sessão.
- **Máquina de estados.** Status de plano e item são `VARCHAR`; o banco aceita qualquer valor. As transições válidas estão em `transicoes_plano()` e no `match` de `cronograma.php`.
- **Datas coerentes.** `data_fim >= data_inicio` e `concluido_em` conforme o status não têm `CHECK` nem trigger.
- **Faixas numéricas.** Competências 0–200, duração 1–1440 e `acertou` 0/1 não têm `CHECK` no schema atual.
- **Coerência das respostas.** A relação entre `resposta_correta`, `resposta_marcada` e `acertou` é calculada em `questao.php`.
- **Nota total.** `nota_total` é recalculada no servidor; o banco não tem coluna gerada nem trigger.
- **Perfil e áreas fixas.** O conjunto de perfis e o conjunto fechado de áreas são convenções da aplicação e do seed.
- **Regras de acesso.** `require_login()` e `require_admin()` definem quem vê o quê.

## 6. Possíveis reforços futuros no banco

Sem alterar o modelo lógico, o banco poderia reforçar estas regras com `CHECK` ou trigger:

```sql
ALTER TABLE usuarios
    ADD CONSTRAINT ck_usuarios_perfil CHECK (perfil IN ('aluno', 'admin'));

ALTER TABLE planos_estudos
    ADD CONSTRAINT ck_planos_status CHECK (status IN ('rascunho', 'ativo', 'concluido', 'arquivado')),
    ADD CONSTRAINT ck_planos_datas CHECK (data_fim IS NULL OR data_fim >= data_inicio);

ALTER TABLE itens_cronograma
    ADD CONSTRAINT ck_itens_status CHECK (status IN ('pendente', 'concluido', 'cancelado')),
    ADD CONSTRAINT ck_itens_duracao CHECK (duracao_prevista IS NULL OR duracao_prevista BETWEEN 1 AND 1440);

ALTER TABLE questoes
    ADD CONSTRAINT ck_questoes_acertou CHECK (acertou IN (0, 1)),
    ADD CONSTRAINT ck_questoes_respostas CHECK (
        (resposta_correta IS NULL OR resposta_correta IN ('A','B','C','D','E'))
        AND (resposta_marcada IS NULL OR resposta_marcada IN ('A','B','C','D','E'))
    );

ALTER TABLE redacoes
    ADD CONSTRAINT ck_redacoes_competencias CHECK (
        competencia_1 BETWEEN 0 AND 200 AND competencia_2 BETWEEN 0 AND 200
        AND competencia_3 BETWEEN 0 AND 200 AND competencia_4 BETWEEN 0 AND 200
        AND competencia_5 BETWEEN 0 AND 200
    );
```

A coerência entre as duas respostas e `acertou`, a soma de `nota_total` e as transições de status continuam mais simples na aplicação, porque dependem do estado anterior e de mensagens de erro claras para o aluno.
