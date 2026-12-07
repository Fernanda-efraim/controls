# DESIGN.md — Direção visual do EnemFlow

Complementa o `NAVEGACAO.md` (telas e fluxos) e o `AGENTS.md` (regras de código). Define cores, tipografia, componentes, estados e comportamento responsivo. Sem imagens pesadas e sem fontes externas.

**Componentes:** a interface usa o CSS compilado do FlyonUI v1.3.1 (`assets/css/flyonui.css`) como base de cartões, botões e campos. Os tokens, componentes próprios e acabamentos deste documento ficam em `assets/css/estilo.css`. Não há Node, Tailwind, CDN, JS de terceiros nem fontes externas.

**Paleta em tons de azul.** Verde e vermelho aparecem nos selos de resultado (Acertou/Errou), nos status e nas ações de perigo.

## 1. Princípios

- **Simples para usuário leigo**: uma ação principal por tela, textos curtos em português.
- **Mobile-first**: projetar em 360 px e ampliar; nunca gerar rolagem horizontal.
- **Clareza acima de decoração**: fundo claro, cartões brancos, bordas suaves.
- **Semântica de cor**: verde para acerto/concluído, vermelho para erro/perigo, azul para ação.
- **Consistência**: mesmas classes e os mesmos componentes em todas as telas.
- **Acessível por padrão**: contraste, foco visível, alvos de toque e rótulos.

## 2. Tokens

Definir em `:root` no início de `assets/css/estilo.css`:

```css
:root {
    --cor-fundo: #eaf2ff;
    --cor-superficie: #ffffff;
    --cor-texto: #0b1f3a;
    --cor-texto-suave: #5b7194;
    --cor-borda: #cfe0ff;
    --cor-primaria: #1d4ed8;
    --cor-primaria-escura: #1e40af;
    --cor-acerto: #15803d;
    --cor-acerto-fundo: #dcfce7;
    --cor-erro: #b91c1c;
    --cor-erro-fundo: #fee2e2;
    --cor-aviso-fundo: #dbeafe;
    --cor-aviso-texto: #1e40af;
    --raio: 12px;
    --raio-pequeno: 8px;
    --sombra: 0 1px 2px rgba(11, 31, 58, 0.06), 0 4px 12px rgba(30, 64, 175, 0.10);
    --espaco-1: 4px;
    --espaco-2: 8px;
    --espaco-3: 12px;
    --espaco-4: 16px;
    --espaco-5: 24px;
    --espaco-6: 32px;
    --fonte: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
}
```

**Tipografia**

| Elemento | Tamanho | Peso |
|---|---|---|
| Título da página (h1) | 24 px | 700 |
| Seção (h2) | 20 px | 600 |
| Subtítulo (h3) | 16 px | 600 |
| Corpo | 16 px | 400 |
| Apoio (datas, legendas) | 14 px | 400 |
| Número de estatística | 28 px | 700 |

Entrelinha 1.5; textos de apoio com `--cor-texto-suave`.

## 3. Layout e breakpoints

- Container centralizado, largura máxima de 960 px, com 16 px de margem no celular e 24 px no computador.
- Cabeçalho no topo (não fixo na tela): marca à esquerda; navegação e Sair à direita; quebra em duas linhas no celular.
- Navegação: Dashboard, Áreas, + Nova questão, Planos, Redações, Conta; “Usuários” só para administrador; Sair.
- Breakpoints: até 479 px (celular), 480–639 px, 640–959 px (tablet), 960 px ou mais (computador).

**Wireframe — celular (dashboard)**

```
+--------------------------------+
| EnemFlow                 Sair  |
| Dashboard Áreas + Nova         |
| Planos Redações Conta          |
+--------------------------------+
| Área     [ Todas          v ]  |
| Período  [ Todo o período v ]  |
| Ordem    [ Mais recentes  v ]  |
+--------------------------------+
| +------------+  +------------+ |
| | Total  12  |  | Acertos 9  | |
| +------------+  +------------+ |
| +------------+  +------------+ |
| | Erros   3  |  | Acerto 75% | |
| +------------+  +------------+ |
+--------------------------------+
| Por área                       |
| Matemática          8/10  80%  |
| [##########--------]           |
| Natureza            1/2   50%  |
| [######------------]           |
+--------------------------------+
| Por assunto (abre/fecha)       |
| > Matemática                   |
| > Ciências da Natureza         |
+--------------------------------+
| Registros (12)                 |
| +----------------------------+ |
| | Resolver inequações        | |
| | Matemática · 12/06  Acertou| |
| |            Editar  Excluir | |
| +----------------------------+ |
+--------------------------------+
```

**Wireframe — computador (dashboard)**

```
+--------------------------------------------------------------+
| EnemFlow   Dashboard Áreas + Nova Planos Redações Conta  Sair |
+--------------------------------------------------------------+
| Área [Todas v]   Período [Todo o período v]   Ordem [Recentes v] |
+--------------------------------------------------------------+
| +-----------+ +-----------+ +-----------+ +-----------+      |
| | Total  12 | | Acertos 9 | | Erros   3 | | Acerto 75%|      |
| +-----------+ +-----------+ +-----------+ +-----------+      |
+--------------------------------------------------------------+
| Por área                                                     |
| Matemática   8/10   80%  [##########--------]                |
| Natureza     1/2    50%  [######------------]                |
+--------------------------------------------------------------+
| Por assunto (abre e fecha sem JS)                            |
| v Matemática — 6 assuntos · 8/10                             |
|     Resolver inequações                    3/3 · 100%        |
|     Funções quadráticas                    3/4 · 75%         |
+--------------------------------------------------------------+
| Registros (12)                                               |
| Área       | Edição    | Assunto      | Resultado | Data  | Ação  |
| Matemática | ENEM 2025 | Inequações   | Acertou   | 12/06 | Editar · Excluir |
+--------------------------------------------------------------+
```

**Wireframe — áreas (computador)**

```
+--------------------------------------------------------------+
| Áreas do ENEM                           4 áreas · 12 questões |
+--------------------------------------------------------------+
| +---------------------------+  +---------------------------+ |
| | Linguagens           67%  |  | Ciências Humanas     50%  | |
| | 3 questões · 2 acertos    |  | 2 questões · 1 acerto     | |
| | [########------------]    |  | [######------------]      | |
| | Ver conteúdos             |  | Ver conteúdos             | |
| | Filtrar · Registrar       |  | Filtrar · Registrar       | |
| +---------------------------+  +---------------------------+ |
| v Conteúdos de Linguagens — 3                                 |
|   Interpretação de texto | Acertou | 12/06 | Editar           |
+--------------------------------------------------------------+
```

Sem formulário de criação: as quatro áreas são fixas e sempre aparecem.

**Wireframe — registrar/editar questão**

```
+--------------------------------------------------------------+
| Questão                                                      |
| Área [ Matemática v ]   Edição [ ENEM 2025 v ] (opcional)    |
| Assunto [ Funções quadráticas                  ]             |
| Data [ 12/06/2026 ]   Resultado (•) Acertou  ( ) Errou       |
+--------------------------------------------------------------+
| v Detalhes da questão (opcional)                             |
| Enunciado [..............................................]   |
| A [.......] B [.......] C [.......] D [.......] E [.......]  |
| Resposta correta [ A v ]   Resposta marcada [ A v ]          |
| Fonte [ ENEM 2025, questão 12 ]                              |
+--------------------------------------------------------------+
| [ Salvar questão ]   [ Cancelar ]                            |
+--------------------------------------------------------------+
```

**Wireframe — planos**

```
+--------------------------------------------------------------+
| Planos de estudo                                             |
| +--------------------- Novo plano -------------------------+ |
| | Edição [ENEM 2026 v]  Nome [Revisão ENEM 2026          ] | |
| | Objetivo [............................................] | |
| | Início [01/11/2026]   Fim [08/11/2026]                    | |
| | [ Criar plano ]                                           | |
| +----------------------------------------------------------+ |
| Revisão ENEM 2026          ENEM 2026          [Ativo]       |
| 01/11 – 08/11 · 5 itens                                      |
| Abrir cronograma   Concluir   Arquivar   Excluir             |
+--------------------------------------------------------------+
```

**Wireframe — cronograma**

```
+--------------------------------------------------------------+
| Revisão ENEM 2026 · [Ativo]              Voltar aos planos   |
| +----------------- Adicionar item ------------------------+ |
| | Área [Matemática v]  Assunto [Probabilidade          ] | |
| | Data [14/11/2026]    Duração [45] min                   | |
| | Descrição [.........................................]   | |
| | [ Adicionar item ]                                      | |
| +---------------------------------------------------------+ |
| Probabilidade · Matemática · 14/11 · 45 min · [Pendente]    |
| Concluir   Cancelar   Excluir                                |
+--------------------------------------------------------------+
```

Plano `concluido` ou `arquivado`: o formulário some e as ações de status somem; fica só a leitura.

**Wireframe — redações**

```
+--------------------------------------------------------------+
| Redações                                                     |
| Tema [Desafios da mobilidade urbana no Brasil             ]  |
| Edição [ENEM 2025 v]   Data [05/10/2026]                    |
| C1 [160] C2 [180] C3 [160] C4 [180] C5 [180]                |
| Nota total: 860                                              |
| Feedback [...............................................]  |
| [ Registrar redação ]                                        |
+--------------------------------------------------------------+
| Minhas redações                                              |
| Desafios da mobilidade urbana · ENEM 2025 · 860             |
| Editar   Excluir                                             |
+--------------------------------------------------------------+
```

No celular, as cinco competências ficam em duas colunas (480 px ou mais) e em cinco colunas a partir de 960 px.

**Wireframe — conta**

```
+--------------------------------------------------------------+
| Minha conta                                                  |
| +------------------- Dados da conta ----------------------+ |
| | Nome [Ana Souza]      Email [ana@teste.com]              | |
| | [ Salvar dados ]                                         | |
| +----------------------------------------------------------+ |
| +------------------- Trocar senha ------------------------+ |
| | Senha atual [........]  Nova [........]  Confirmar [..]  | |
| | [ Atualizar senha ]                                      | |
| +----------------------------------------------------------+ |
| +------------------- Zona de perigo ----------------------+ |
| | Excluir conta remove planos, questões e redações.        | |
| | Senha [........]  [ ] Entendo que meus dados serão removidos | |
| | [ Excluir minha conta ]                                   | |
| +----------------------------------------------------------+ |
+--------------------------------------------------------------+
```

**Wireframe — login e cadastro**

```
+----------------------------+
|          EnemFlow          |
| +------------------------+ |
| | Email                  | |
| | [                    ] | |
| | Senha                  | |
| | [                    ] | |
| | [      Entrar        ] | |
| |   Conta de demonstração| |
| |     Criar conta        | |
| +------------------------+ |
+----------------------------+
```

Cartão único, largura máxima de 400 px, centralizado; botão em largura total no celular.

**Estados do login**

- Aviso de sessão (exibido uma vez): "Conta criada. Faça login.", "Faça login para continuar.", "Você saiu da sua conta." ou "Conta excluída com sucesso.".
- Erro de credencial: alerta "Email ou senha inválidos." acima dos campos; o email digitado permanece.
- Carregando: botão "Entrando..." desabilitado (opacidade 0.6).
- Sucesso: redireciona ao dashboard, sem tela intermediária.

**Padrão das telas de acesso (login e cadastro)**

- Fundo da página, marca centralizada com símbolo azul, nome e frase; sem cabeçalho de navegação.
- Cartão branco de até 400 px, centralizado; no celular ocupa a largura disponível com 16 px de margem.
- Rótulo acima do campo, altura mínima de 44 px, foco azul visível e erro em vermelho logo abaixo do campo (`aria-invalid` + `role="alert"`).
- Senha com botão "Mostrar/Ocultar"; cadastro com contador `0/100` no nome e dica de mínimo de 6 caracteres.
- Botão principal em largura total; link secundário centralizado ("Criar conta" ou "Já tenho conta").
- Alertas de sucesso, aviso e erro no topo do cartão; login com atalho clicável para a conta de demonstração.

**Entrada — `index.php`**

```
/controls/
    |
    v
index.php --(sessão ativa)--> dashboard.php
    |
    +------(sem sessão)------> login.php
```

Com sessão ativa, `login.php` e `cadastro.php` também redirecionam ao dashboard.

## 4. Componentes

### Botões
- Primário: fundo `--cor-primaria`, texto branco, altura mínima de 44 px, raio 8 px, padding 12 × 16 px.
- Secundário: fundo branco, borda `--cor-borda`, texto `--cor-primaria`.
- Perigo (`.btn-perigo`): fundo `--cor-erro` ou texto vermelho na linha da lista, usado apenas para excluir.
- Estados: hover escurece 10%, foco com anel de 2 px azul e afastamento, desabilitado com opacidade 0.6 e cursor padrão.

### Campos de formulário
- Rótulo acima do campo, sempre associado (`for`/`id`).
- Altura mínima de 44 px, borda `--cor-borda`, raio 8 px, fundo branco.
- Foco: borda azul e anel suave.
- Erro: borda `--cor-erro` e mensagem de 14 px logo abaixo, ligada por `aria-describedby`.
- `textarea.input` com a mesma borda, raio e foco; redimensionamento vertical.
- Selects com a mesma aparência dos campos de texto.

### Resultado (rádio)
- Duas opções lado a lado: Acertou e Errou.
- Cada opção é um cartão selecionável com borda; a seleção usa a cor primária na borda.
- Depois de salvo, o resultado aparece como selo colorido.

### Selos (badges)
- Acertou: fundo `--cor-acerto-fundo`, texto `--cor-acerto`, raio 999 px, 12 px, peso 600.
- Errou: fundo `--cor-erro-fundo`, texto `--cor-erro`.
- Status de plano e item reaproveitam o padrão: pendente/rascunho em azul, ativo em azul forte, concluído em verde, cancelado/arquivado em cinza.
- O texto sempre acompanha a cor (nunca depender só da cor).

### Barra de progresso
- Trilho cinza `--cor-borda`, altura 8 px, raio 999 px.
- Preenchimento azul (`--cor-primaria`), largura igual ao percentual.
- Percentual e contagem ao lado direito ("8/10 · 80%").
- Sem registros no período: trilho vazio e legenda "sem registros no período".

### Detalhe por assunto
- Agrupado por área em `<details>`; abre e fecha sem JS.
- Cabeçalho com nome da área, quantidade de assuntos e acertos/total ("Matemática — 6 assuntos · 8/10").
- Ao abrir, fundo azul claro e uma linha por assunto com "acertos/total · percentual".

### Cartões de estatística
- Fundo branco, borda, raio 12 px, sombra suave, padding 16 px.
- Rótulo de 14 px em `--cor-texto-suave`, número de 28 px em destaque.
- Acertos em verde, erros em vermelho, total em texto padrão, percentual em azul.

### Lista de registros
- Celular: cartões empilhados com assunto em destaque, área/edição e data em 14 px, selo à direita, link Editar e botão Excluir em texto.
- Computador: linhas em grade com colunas Área, Edição, Assunto, Resultado, Data e Ação (130 px), separadas por borda inferior.
- A ação Editar/Excluir fica em `.registro-acao`, com os dois controles lado a lado.
- Foco e hover leves na linha; sem sombra pesada.

### Cartões de área
- `.grade-areas` com uma coluna no celular e duas a partir de 960 px.
- Cada `.area-card` mostra nome, descrição, `.area-numeros` (questões, acertos, erros, percentual), barra de progresso e links.
- `.area-conteudos` é a lista expansível com assunto, resultado, data e Editar.
- Área sem questões: números zerados e "Nenhum conteúdo registrado nesta área.".

### Planos e cronograma
- `.grade-planos` com uma coluna no celular e duas a partir de 960 px.
- Cada plano mostra nome, edição, objetivo, período, selo de status, contagem de itens e ações.
- Itens do cronograma em cartões com área, data, duração, status e ações; no computador, alinhados em linha.
- Plano somente leitura: aviso visível e ausência dos controles de criação/status.

### Redações
- `.grade-redacoes` com uma coluna no celular e duas a partir de 960 px.
- `.grupo-competencias` com `.grade-competencias`: duas colunas a partir de 480 px e cinco a partir de 960 px.
- A prévia “Nota total” fica destacada e é atualizada pelo JS ao digitar.
- Cada redação na lista mostra tema, edição, data, nota total e ações.

### Conta
- `.conta-grade`: uma coluna no celular, duas a partir de 960 px para dados e senha.
- `.zona-perigo` com borda vermelha suave, texto de aviso e `.opcao-confirmacao` para o checkbox.
- A exclusão exige senha e confirmação explícita.

### Tabela de usuários (admin)
- `.tabela-usuarios` no desktop com nome, email, perfil, cadastro, planos, questões e redações.
- No celular, cartões empilhados com os mesmos dados.
- Somente leitura, sem ações de edição.

### Alertas e toasts
- Alerta em linha: fundo claro (azul para informação e sucesso, vermelho para erro), borda correspondente, raio 8 px, texto curto e, quando necessário, um botão de ação.
- Toast: fundo escuro, texto branco, canto inferior no celular e inferior direito no computador, 4 segundos, `aria-live="polite"`.

### Esqueleto de carregamento
- Blocos cinza-claros com animação de opacidade suave, sem bibliotecas.
- Usado nos cartões, na lista e no detalhe por área durante o `fetch`.

### Estado vazio
- Centralizado, sem ilustrações: título curto, uma linha de explicação e um botão primário.
- Exemplos: "Nenhuma questão registrada ainda." + "Registrar questão"; "Nenhum plano criado." + foco no formulário.
- Vazio por filtro: "Nenhuma questão neste período." + "Limpar filtros", com os selects preservados e estatísticas zeradas.

### Confirmação
- `confirm()` nativo, com texto específico para questão, plano, item, redação e conta.
- Questão: "Excluir esta questão? Essa ação não pode ser desfeita.".
- Plano: inclui o aviso de remoção do cronograma em cascata.
- Conta: exige senha e checkbox antes de confirmar.

## 5. Interação e estados

| Estado | Comportamento visual |
|---|---|
| Carregando | Esqueleto no conteúdo; filtros desabilitados; `aria-busy="true"` |
| Sucesso | Toast ou alerta verde; atualização imediata da lista e dos números |
| Erro | Alerta vermelho acima da seção afetada, dados atuais preservados e botão Tentar novamente |
| Erro de campo | Borda vermelha, mensagem de 14 px e foco no primeiro campo inválido |
| Vazio | Mensagem clara e ação primária; nunca tela em branco |
| Vazio por filtro | "Nenhuma questão neste período.", botão Limpar filtros e números zerados; os filtros escolhidos permanecem |
| Desabilitado | Opacidade 0.6, sem clique, rótulo pode mudar ("Entrando...", "Salvando...") |
| Somente leitura | Formulários ocultos, selo de status e aviso explicando o bloqueio |

Transições de 150 ms; respeitar `prefers-reduced-motion`.

## 6. Responsividade por tela

- **Login e cadastro**: cartão de 400 px; no celular, ocupa a largura toda com margens de 16 px.
- **Dashboard**: estatísticas em 2 × 2 no celular e 4 colunas a partir de 640 px; filtros empilhados no celular e em linha no computador; lista em cartões no celular e linhas em grade no computador.
- **Áreas**: cartões em uma coluna no celular e duas a partir de 960 px; links e conteúdos empilhados; largura máxima de 960 px; nunca rolar na horizontal.
- **Questão**: coluna única de 560 px; resultado em dois cartões lado a lado; alternativas e detalhes em uma coluna no celular e duas a partir de 640 px.
- **Planos e cronograma**: formulários em uma coluna; cartões de plano em duas colunas a partir de 960 px; ações empilhadas no celular.
- **Redações**: competências em uma coluna no celular, duas a partir de 480 px e cinco a partir de 960 px; cartões de redação em duas colunas a partir de 960 px.
- **Conta**: uma coluna no celular e duas a partir de 960 px; zona de perigo sempre por último.
- **Usuários**: tabela no desktop e cartões no celular.
- **Cabeçalho**: no celular, navegação em linha própria com quebra; no computador, tudo em uma linha.
- Nunca exigir rolagem horizontal; textos longos quebram linha.

## 7. Acessibilidade

- `lang="pt-BR"` no documento e títulos hierárquicos (`h1` → `h2`).
- Todo campo com rótulo visível; obrigatórios indicados em texto.
- Contraste mínimo de 4,5:1 para texto e 3:1 para bordas de foco.
- Alvos de toque com pelo menos 44 × 44 px.
- Foco sempre visível; ordem de tabulação natural.
- Selos com texto, não apenas cor.
- Tabelas com `<th scope="col">` e legenda; botões de expandir usam `aria-expanded` e `aria-controls`.
- Toasts e alertas anunciados com `aria-live`.
- `prefers-reduced-motion` desliga animações não essenciais.

## 8. Organização do CSS

Seções de `assets/css/estilo.css`, nesta ordem:

1. Reset e base
2. Tokens em `:root`
3. Layout e container
4. Cabeçalho e navegação
5. Formulários
6. Botões
7. Cartões e estatísticas
8. Barra de progresso
9. Lista de registros e selos
10. Áreas e conteúdos
11. Alertas e toasts
12. Estado vazio e esqueleto
13. Planos, cronograma, redações, conta e usuários (bloco 13.5)
14. Media queries (mobile-first: 480, 640 e 960 px)

Classes em `kebab-case`, sem `!important` e sem estilos inline. O projeto mantém o CSS próprio em `estilo.css` e o CSS compilado do FlyonUI; um arquivo JS (`dashboard.js`), conforme o `AGENTS.md`.

## 9. Regras de ouro

- Acerto é verde e erro é vermelho, sempre com texto ao lado.
- Fora dos selos de resultado e da zona de perigo, a interface usa apenas a escala de azul.
- Uma ação primária por tela; excluir é sempre secundário ou perigo.
- Plano concluído/arquivado é somente leitura: esconder, não desabilitar visualmente sem explicação.
- Nada de fontes, ícones ou imagens externas.
- Layout máximo de 960 px, legível em 360 px.
- Mensagens curtas, em português, dizendo o que aconteceu e o que fazer.
- Reutilizar classes; não criar variações sem necessidade.

## 10. Checklist visual

- [ ] Dashboard legível em 360 px e 1280 px, sem rolagem horizontal.
- [ ] Estatísticas em 2 × 2 no celular e 4 colunas no computador.
- [ ] Barra de progresso proporcional, com percentual e contagem.
- [ ] Selos de acerto, erro e status com texto e contraste adequado.
- [ ] Cartões de área mostram números e conteúdos expansíveis; viram uma coluna no celular.
- [ ] Questão mostra resultado em cartões e detalhes opcionais sem quebrar o layout.
- [ ] Planos e cronograma exibem status e bloqueiam edição quando concluídos/arquivados.
- [ ] Redações mostram a prévia da nota total e as cinco competências responsivas.
- [ ] Conta separa dados, senha e zona de perigo.
- [ ] Tabela de usuários vira cartões no celular.
- [ ] Estados de carregamento, vazio, sucesso, erro e somente leitura visíveis e distintos.
- [ ] Foco visível em botões, campos e links.
- [ ] Botões com altura mínima de 44 px.
- [ ] Toasts anunciados por leitores de tela.
- [ ] Confirmação antes de excluir questão, plano, item, redação ou conta.
- [ ] Nenhuma dependência de framework, fonte externa ou imagem.
