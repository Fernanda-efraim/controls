# CRUD — Planos de estudo e itens do cronograma

Especificação do CRUD adaptada ao EnemFlow: uma entidade independente e uma entidade dependente, com lista, detalhes, formulário, edição, exclusão e navegação.

## 1. Entidades escolhidas

| Papel | Entidade | Tabela | Justificativa |
|---|---|---|---|
| Independente | Plano de estudo | `planos_estudos` | Raiz do CRUD; pertence ao aluno da sessão e a uma edição do ENEM |
| Dependente | Item do cronograma | `itens_cronograma` | Só existe dentro de um plano; é removido em cascata com ele |

O vínculo é **1:N**: um plano tem zero ou muitos itens; cada item pertence a exatamente um plano.

## 2. Entidade independente — Plano de estudo

### 2.1 Atributos

| Categoria | Atributo | Tipo | Obrigatório | Regra |
|---|---|---|---|---|
| Chave | `id` | inteiro | Sim | PK, AUTO_INCREMENT |
| Texto curto | `nome` | texto | Sim | 2 a 100 caracteres |
| Texto longo | `objetivo` | texto | Não | Até 255 caracteres |
| Data | `data_inicio` | data | Sim | Data válida |
| Data opcional | `data_fim` | data | Não | Não pode ser anterior a `data_inicio` |
| Seleção/FK | `edicao_id` | inteiro | Sim | Referencia `edicoes_enem.id` |
| Estado | `status` | seleção | Sim | `rascunho`, `ativo`, `concluido` ou `arquivado` |
| Dono | `usuario_id` | inteiro | Sim | Vem da sessão, nunca do formulário |

### 2.2 Regras de negócio

- Todo plano nasce com status `rascunho`.
- Transições permitidas:
  - `rascunho` → `ativo`
  - `ativo` → `concluido` ou `arquivado`
  - `concluido` → `arquivado`
- Plano `concluido` ou `arquivado` é somente leitura no cronograma.
- O aluno só vê, edita e exclui os próprios planos.
- Excluir o plano remove os itens do cronograma em cascata.
- A edição referenciada precisa existir.

### 2.3 Telas

| Tela | Arquivo proposto | Conteúdo |
|---|---|---|
| Lista | `planos.php` | Linhas clicáveis para os detalhes; ícones de editar e excluir à direita; botão “Novo plano” no alto à direita |
| Detalhes | `plano-detalhe.php?id=ID` | Todos os atributos, status, contagem de itens e atalho para o cronograma |
| Cadastro | `plano-form.php` | Formulário de criação, aberto pelo botão “Novo plano” |
| Edição | `plano-form.php?editar=ID` | Mesmo formulário, preenchido com o plano do usuário |
| Exclusão | POST no próprio plano | Confirmação antes de remover; CSRF obrigatório |

### 2.4 Navegação

- Link **Planos** na navbar.
- Na lista, clicar na linha abre os detalhes.
- No detalhe, botões **Editar**, **Excluir** e **Abrir cronograma**.
- Depois de salvar ou excluir, voltar à lista com mensagem flash.

## 3. Entidade dependente — Item do cronograma

### 3.1 Atributos

| Categoria | Atributo | Tipo | Obrigatório | Regra |
|---|---|---|---|---|
| Chave | `id` | inteiro | Sim | PK, AUTO_INCREMENT |
| FK pai | `plano_id` | inteiro | Sim | Referencia `planos_estudos.id`; cascata |
| FK categórica | `area_id` | inteiro | Sim | Referencia `areas_enem.id` |
| Texto curto | `assunto` | texto | Sim | 2 a 120 caracteres |
| Texto longo | `descricao` | texto | Não | Até 255 caracteres |
| Data | `data_prevista` | data | Sim | Data válida |
| Número | `duracao_prevista` | inteiro | Não | 1 a 1440 minutos |
| Estado | `status` | seleção | Sim | `pendente`, `concluido` ou `cancelado` |
| Data/hora automática | `concluido_em` | data/hora | Não | Preenchida ao concluir; limpa ao reabrir |

### 3.2 Regras de negócio

- Todo item nasce com status `pendente`.
- Transições permitidas:
  - `pendente` → `concluido` ou `cancelado`
  - `concluido` ou `cancelado` → `pendente`
- Concluir grava `concluido_em`; reabrir limpa o campo.
- Só é possível criar, editar ou excluir itens em plano `rascunho` ou `ativo`.
- O item só é acessível se o plano pertencer ao aluno da sessão.
- A área referenciada precisa existir.
- Excluir o plano remove os itens em cascata.

### 3.3 Telas

| Tela | Arquivo proposto | Conteúdo |
|---|---|---|
| Lista | `cronograma.php?plano=ID` | Itens do plano; linhas clicáveis para os detalhes; ícones de editar e excluir à direita; botão “Novo item” no alto à direita |
| Detalhes | `item-detalhe.php?id=ID` | Todos os atributos, status, data de conclusão e vínculo com o plano |
| Cadastro | `item-form.php?plano=ID` | Formulário de criação |
| Edição | `item-form.php?editar=ID` | Mesmo formulário, preenchido com o item do usuário |
| Exclusão | POST no próprio item | Confirmação antes de remover; CSRF obrigatório |

### 3.4 Navegação

- Link **Cronograma** na navbar; sem `?plano=ID`, mostra a escolha do plano.
- O detalhe do plano leva ao cronograma daquele plano.
- No detalhe do item, botões **Editar**, **Excluir** e **Voltar ao cronograma**.

## 4. Padrão visual das listas

- Cabeçalho da seção com o título à esquerda e o botão “Novo(a) …” à direita.
- Cada linha é clicável e leva aos detalhes.
- No fim da linha, alinhados à direita, apenas dois ícones:
  - editar: lápis;
  - excluir: lixeira.
- Ícones em SVG inline, com `aria-label` e `title`, porque o projeto não permite biblioteca externa de ícones.
- Ações destrutivas usam POST com CSRF e confirmação.
- No celular, a linha vira cartão, mantendo os ícones à direita.

## 5. Situação atual e lacunas

| Requisito | Situação |
|---|---|
| Lista de planos | Já existe em `planos.php` |
| Lista de itens por plano | Já existe em `cronograma.php` |
| Clique na linha abre detalhes | Falta criar `plano-detalhe.php` e `item-detalhe.php` |
| Ícones de editar e excluir apenas | Hoje há links e botões com texto |
| Botão “Novo(a)” no alto à direita | Hoje o formulário fica embutido na lista |
| Formulário separado de cadastro/edição | Falta separar em `plano-form.php` e `item-form.php` |
| Link do CRUD na navbar | “Planos” existe; “Cronograma” não |

## 6. Garantias do banco e da aplicação

| Regra | Garantia |
|---|---|
| Plano pertence a um aluno e a uma edição | FKs `usuario_id` e `edicao_id` `NOT NULL` |
| Item pertence a um plano e a uma área | FKs `plano_id` e `area_id` `NOT NULL` |
| Exclusão em cascata | `ON DELETE CASCADE` do usuário para planos e do plano para itens |
| Posse dos registros | Aplicação: consultas filtram por `usuario_id` da sessão |
| Transições de status | Aplicação: `transicoes_plano()` e `match` em `cronograma.php` |
| Datas coerentes | Aplicação: `data_fim >= data_inicio` |
| Duração 1–1440 | Aplicação: validação no PHP e `min`/`max` no HTML |
| `concluido_em` coerente | Aplicação: grava ao concluir e limpa ao reabrir |
| CSRF e POST | Aplicação: token em todo formulário e ações somente por POST |

## 7. Checklist de aceitação

- [ ] A lista de planos abre com o botão “Novo plano” no alto à direita.
- [ ] Clicar em um plano abre os detalhes.
- [ ] Cada linha tem somente os ícones de editar e excluir à direita.
- [ ] O cadastro e a edição usam formulário próprio.
- [ ] Excluir pede confirmação e usa POST com CSRF.
- [ ] O link Planos aparece na navbar.
- [ ] O cronograma lista os itens do plano escolhido.
- [ ] Clicar em um item abre os detalhes.
- [ ] Cada item tem somente os ícones de editar e excluir.
- [ ] O link Cronograma aparece na navbar.
- [ ] Plano concluído ou arquivado bloqueia a edição dos itens.
- [ ] Um aluno não acessa plano ou item de outro.
- [ ] Layout funciona em 360 px e 1280 px sem rolagem horizontal.
