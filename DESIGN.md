# DESIGN.md — Direção visual do EnemFlow

Complementa o `NAVEGACAO.md` (telas e fluxos) e o `AGENTS.md` (regras de código). Define o desenho simples do MVP: cores, tipografia, componentes, estados e comportamento responsivo. Sem imagens pesadas e sem fontes externas.

**Componentes:** a interface usa o CSS compilado do FlyonUI v1.3.1 (`assets/css/flyonui.css`) como base de cartões, botões e campos. Os tokens, componentes próprios e acabamentos deste documento ficam em `assets/css/estilo.css`. Não há Node, Tailwind, CDN, JS de terceiros nem fontes externas.

**Paleta em tons de azul.** Verde e vermelho aparecem apenas nos selos de resultado (Acertou/Errou), conforme a regra F8.

## 1. Princípios

- **Simples para usuário leigo**: uma ação principal por tela, textos curtos em português.
- **Mobile-first**: projetar em 360 px e ampliar; nunca gerar rolagem horizontal.
- **Clareza acima de decoração**: fundo claro, cartões brancos, bordas suaves.
- **Semântica de cor**: verde para acerto, vermelho para erro, azul para ação.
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
- Cabeçalho fixo no topo da página (não fixo na tela): nome do app à esquerda; navegação e Sair à direita; quebra em duas linhas no celular.
- Administradores veem também o link “Usuários” no cabeçalho.
- Breakpoints: até 639 px (celular), 640–959 px (tablet), 960 px ou mais (computador).

**Wireframe — celular (dashboard)**

```
+--------------------------------+
| EnemFlow                 Sair  |
| Dashboard  Matérias  + Nova    |
+--------------------------------+
| Matéria  [ Todas          v ]  |
| Período  [ Todo o período v ]  |
| Ordem    [ Mais recentes  v ]  |
+--------------------------------+
| +------------+  +------------+ |
| | Total      |  | Acertos    | |
| |    12      |  |     9      | |
| +------------+  +------------+ |
| +------------+  +------------+ |
| | Erros      |  | % de acerto| |
| |     3      |  |    75%     | |
| +------------+  +------------+ |
+--------------------------------+
| Por matéria                    |
| Matemática          8/10  80%  |
| [##########--------]           |
| Biologia            1/2   50%  |
| [######------------]           |
+--------------------------------+
| Por assunto (abre/fecha)       |
| > Matemática                   |
| > Biologia                     |
+--------------------------------+
| Registros (12)                 |
| +----------------------------+ |
| | Resolver inequações        | |
| | Matemática · 12/06  Acertou| |
| |                    Excluir | |
| +----------------------------+ |
| | Fotossíntese               | |
| | Biologia · 12/06     Errou | |
| |                    Excluir | |
| +----------------------------+ |
+--------------------------------+
```

**Wireframe — computador (dashboard)**

```
+--------------------------------------------------------------+
| EnemFlow      Dashboard  Matérias  Nova questão       Sair   |
+--------------------------------------------------------------+
| Matéria [Todas v]   Período [Todo o período v]   Ordem [Mais recentes v] |
+--------------------------------------------------------------+
| +-----------+ +-----------+ +-----------+ +-----------+      |
| | Total  12 | | Acertos 9 | | Erros   3 | | Acerto 75%|      |
| +-----------+ +-----------+ +-----------+ +-----------+      |
+--------------------------------------------------------------+
| Por matéria                                                  |
| Matemática   8/10   80%  [##########--------]                |
| Biologia     1/2    50%  [######------------]                |
+--------------------------------------------------------------+
| Por assunto (abre e fecha sem JS)                            |
| v Matemática — 6 assuntos · 8/10                             |
|     Resolver inequações                    3/3 · 100%        |
|     Funções quadráticas                    3/4 · 75%         |
|     Trigonometria                          2/3 · 67%         |
| > Biologia — 2 assuntos · 1/2                                |
+--------------------------------------------------------------+
| Registros (12)                                               |
| Matéria     | Assunto            | Resultado | Data   | Ação    |
| Matemática  | Resolver inequações| Acertou   | 12/06  | Excluir |
| Biologia    | Fotossíntese       | Errou     | 12/06  | Excluir |
+--------------------------------------------------------------+
```

**Wireframe — matérias (computador)**

```
+--------------------------------------------------------------+
| EnemFlow      Dashboard  Matérias  Nova questão       Sair   |
+--------------------------------------------------------------+
| Nova matéria                                                 |
| [ Nome da matéria                      ] [ Criar matéria ]   |
| Matéria criada.                                              |
+--------------------------------------------------------------+
| Matérias registradas                  2 matérias · 12 conteúdos |
| Matéria    | Conteúdos registrados         | Acertos | Erros | %  | Ações |
| Matemática | Inequações, funções, trigono…  |    8    |   2   |80% | Ver conteúdos · Excluir |
|   Conteúdos de Matemática — 10 registrados                           |
|   Assunto              | Resultado | Data                           |
|   Resolver inequações  | Acertou   | 12/06                          |
|   Funções quadráticas  | Acertou   | 11/06                          |
|   Trigonometria        | Errou     | 10/06                          |
|   Ver todos os 10 conteúdos                                          |
| Biologia   | Fotossíntese, genética       |    1    |   1   |50% | Ver conteúdos · Excluir |
+--------------------------------------------------------------+
```

**Wireframe — matérias (celular)**

```
+--------------------------------+
| EnemFlow                 Sair  |
| Dashboard  Matérias  + Nova    |
+--------------------------------+
| Nova matéria                   |
| [ Nome da matéria           ]  |
| [      Criar matéria        ]  |
+--------------------------------+
| Matérias registradas        2  |
| +----------------------------+ |
| | Matemática            80%  | |
| | 10 conteúdos · 8 acertos   | |
| | 2 erros                    | |
| | Ocultar conteúdos  Excluir | |
| | Conteúdos registrados    10| |
| | Resolver inequações        | |
| | Acertou · 12/06            | |
| | Trigonometria              | |
| | Errou · 10/06              | |
| +----------------------------+ |
| | Biologia              50%  | |
| | 2 conteúdos · 1 acerto     | |
| | 1 erro                     | |
| | Ver conteúdos      Excluir | |
| +----------------------------+ |
+--------------------------------+
```

**Estados da tela de matérias**

- Carregando: esqueleto de linhas com o cabeçalho "Matérias registradas" mantido e o formulário visível.
- Erro de carga: alerta "Não foi possível carregar as matérias. Tente novamente." acima da tabela; a tabela anterior permanece.
- Sem matérias: "Nenhuma matéria registrada. Crie a primeira para começar a registrar conteúdos." com o foco no campo; nenhuma tabela é exibida.
- Nome repetido: mensagem junto ao campo "Você já tem uma matéria com esse nome.".
- Conteúdos vazios: a sub-tabela mostra "Nenhum conteúdo registrado nesta matéria.".
- Sucesso: "Matéria criada.", campo limpo e linha nova com totais atualizados; excluir remove a linha após a confirmação.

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
| |     Criar conta        | |
| +------------------------+ |
+----------------------------+
```

Cartão único, largura máxima de 400 px, centralizado; botão em largura total no celular.

**Estados do login**

```
+----------------------------+
|          EnemFlow          |
| +------------------------+ |
| | Conta criada. Faça     | |
| | login.                 | |
| | Email                  | |
| | [ ana@teste.com      ] | |
| | Senha                  | |
| | [ ••••••             ] | |
| | [      Entrar        ] | |
| |     Criar conta        | |
| +------------------------+ |
+----------------------------+
```

- Aviso de sessão (exibido uma vez): "Conta criada. Faça login.", "Faça login para continuar." ou "Você saiu da sua conta.".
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
- Próximas páginas de acesso devem reutilizar `acesso`, `cartao-acesso`, `campo`, `label-text`, `input`, `btn-primary`, `erro-campo` e `alerta-*`.

**Entrada — `index.php`**

```
/controls/
    |
    v
index.php --(sessão ativa)--> dashboard.php
    |
    +------(sem sessão)------> login.php
```

Sem tela própria: com sessão ativa, `login.php` e `cadastro.php` também redirecionam ao dashboard.

## 4. Componentes

### Botões
- Primário: fundo `--cor-primaria`, texto branco, altura mínima de 44 px, raio 8 px, padding 12 × 16 px.
- Secundário: fundo branco, borda `--cor-borda`, texto `--cor-primaria`.
- Perigo: fundo `--cor-erro` ou texto vermelho (na linha da lista), usado apenas para excluir.
- Estados: hover escurece 10%, foco com anel de 2 px azul e afastamento, desabilitado com opacidade 0.6 e cursor padrão.

### Campos de formulário
- Rótulo acima do campo, sempre associado (`for`/`id`).
- Altura mínima de 44 px, borda `--cor-borda`, raio 8 px, fundo branco.
- Foco: borda azul e anel suave.
- Erro: borda `--cor-erro` e mensagem de 14 px logo abaixo, ligada por `aria-describedby`.
- Selects com a mesma aparência dos campos de texto.

### Resultado (rádio)
- Duas opções lado a lado: Acertou e Errou.
- Cada opção é um cartão selecionável com borda; a seleção usa a cor primária na borda.
- Depois de salvo, o resultado aparece como selo colorido.

### Selos (badges)
- Acertou: fundo `--cor-acerto-fundo`, texto `--cor-acerto`, raio 999 px, 12 px, peso 600.
- Errou: fundo `--cor-erro-fundo`, texto `--cor-erro`.
- O texto sempre acompanha a cor (nunca depender só da cor).

### Barra de progresso
- Trilho cinza `--cor-borda`, altura 8 px, raio 999 px.
- Preenchimento azul (`--cor-primaria`), largura igual ao percentual.
- Percentual e contagem ao lado direito ("8/10 · 80%").
- Sem registros no período: trilho vazio e legenda "sem registros no período".

### Detalhe por assunto
- Agrupado por matéria em `<details>`; abre e fecha sem JS.
- Cabeçalho com nome da matéria, quantidade de assuntos e acertos/total ("Matemática — 6 assuntos · 8/10").
- Ao abrir, fundo azul claro e uma linha por assunto com "acertos/total · percentual".
- Fechado, mostra apenas o cabeçalho de cada matéria.

### Cartões de estatística
- Fundo branco, borda, raio 12 px, sombra suave, padding 16 px.
- Rótulo de 14 px em `--cor-texto-suave`, número de 28 px em destaque.
- Acertos em verde, erros em vermelho, total em texto padrão, percentual em azul.

### Lista de registros
- Celular: cartões empilhados com assunto em destaque, matéria e data em 14 px, selo à direita e botão Excluir em texto.
- Computador: linhas em grade com colunas Matéria, Assunto, Resultado, Data e Ação, separadas por borda inferior.
- Foco e hover leves na linha; sem sombra pesada.

### Tabela de matérias e conteúdos
- Computador: tabela com cabeçalho Matéria, Conteúdos registrados, Acertos, Erros, % de acerto e Ações; linhas separadas por borda inferior; colunas numéricas alinhadas à direita.
- "Conteúdos registrados": prévia de até 3 assuntos em texto e a contagem total ("10 conteúdos").
- "Ver conteúdos" expande, logo abaixo da linha, uma sub-tabela em fundo azul claro com Assunto, Resultado e Data; o botão alterna para "Ocultar conteúdos" e usa `aria-expanded`.
- Percentual em selo azul; Acertou/Errou em verde/vermelho (F8).
- Celular: cada matéria vira um cartão com nome, percentual, resumo (conteúdos · acertos · erros) e as mesmas ações; a sub-tabela vira uma lista de linhas com assunto, selo e data.
- Matéria sem conteúdos: a sub-tabela mostra "Nenhum conteúdo registrado nesta matéria."
- Nunca rolar na horizontal: no celular, os cartões substituem as colunas.

### Alertas e toasts
- Alerta em linha: fundo claro (azul para informação e sucesso, vermelho para erro), borda correspondente, raio 8 px, texto curto e, quando necessário, um botão de ação.
- Toast: fundo escuro, texto branco, canto inferior no celular e inferior direito no computador, 4 segundos, `aria-live="polite"`.

### Esqueleto de carregamento
- Blocos cinza-claros com animação de opacidade suave, sem bibliotecas.
- Usado nos cartões, na lista e no detalhe por matéria durante o `fetch`.

### Estado vazio
- Centralizado, sem ilustrações: título curto, uma linha de explicação e um botão primário.
- Exemplos: "Nenhuma questão registrada ainda." + "Registrar questão"; "Nenhuma matéria registrada." + "Criar matéria".
- Vazio por filtro: "Nenhuma questão neste período." + "Limpar filtros", com os selects preservados e estatísticas zeradas.

### Confirmação
- MVP: `confirm()` nativo, com texto específico para questão e matéria.
- Questão: "Excluir esta questão? Essa ação não pode ser desfeita.".
- Matéria: "Excluir 'Matemática'? As 12 questões vinculadas também serão excluídas.".
- Opcional depois do MVP: diálogo próprio com fundo escurecido, título, texto, Cancelar e Excluir; foco preso no diálogo.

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

Transições de 150 ms; respeitar `prefers-reduced-motion`.

## 6. Responsividade por tela

- **Login e cadastro**: cartão de 400 px; no celular, ocupa a largura toda com margens de 16 px.
- **Dashboard**: estatísticas em 2 × 2 no celular e 4 colunas a partir de 640 px; filtros empilhados no celular e em linha no computador; lista em cartões no celular e linhas em grade no computador.
- **Matérias**: formulário no topo e tabela de matérias registradas (conteúdos, acertos, erros e percentual) a partir de 640 px; no celular, cartões empilhados com expansão dos conteúdos; largura máxima de 720 px; nunca rolar na horizontal.
- **Registrar questão**: coluna única de 560 px; resultado em dois cartões lado a lado; botões Registrar questão e Cancelar empilhados no celular.
- **Estados da questão**: carregando mostra "Carregando matérias..." no select; sem matérias, aviso com "Criar matéria" e campos desabilitados; validação no campo com borda vermelha e mensagem; erro mantém os dados digitados.
- **Sair**: sem tela; volta ao login com o aviso "Você saiu da sua conta.".
- **Cabeçalho**: no celular, navegação em linha própria com quebra; no computador, tudo em uma linha.
- Nunca exigir rolagem horizontal; textos longos quebram linha.

## 7. Acessibilidade

- `lang="pt-BR"` no documento e títulos hierárquicos (`h1` → `h2`).
- Todo campo com rótulo visível; obrigatórios indicados em texto.
- Contraste mínimo de 4,5:1 para texto e 3:1 para bordas de foco.
- Alvos de toque com pelo menos 44 × 44 px.
- Foco sempre visível; ordem de tabulação natural.
- Selos com texto, não apenas cor.
- Tabelas com `<th scope="col">` e legenda; o botão de expandir conteúdos usa `aria-expanded` e `aria-controls`.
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
10. Tabela de matérias e sub-tabela de conteúdos
11. Alertas e toasts
12. Estado vazio e esqueleto
13. Media queries (mobile-first)

Classes em `kebab-case`, sem `!important` e sem estilos inline. O projeto mantém o CSS próprio em `estilo.css` e o CSS compilado do FlyonUI; um arquivo JS (`dashboard.js`), conforme o `AGENTS.md`.

## 9. Regras de ouro

- Acerto é verde e erro é vermelho, sempre com texto ao lado.
- Fora dos selos de resultado, a interface usa apenas a escala de azul.
- Uma ação primária por tela; excluir é sempre secundário ou perigo.
- Nada de fontes, ícones ou imagens externas.
- Layout máximo de 960 px, legível em 360 px.
- Mensagens curtas, em português, dizendo o que aconteceu e o que fazer.
- Reutilizar classes; não criar variações sem necessidade.

## 10. Checklist visual

- [ ] Dashboard legível em 360 px e 1280 px, sem rolagem horizontal.
- [ ] Estatísticas em 2 × 2 no celular e 4 colunas no computador.
- [ ] Barra de progresso proporcional, com percentual e contagem.
- [ ] Selos de acerto e erro com texto e contraste adequado.
- [ ] Tabela de matérias mostra conteúdos, acertos, erros e percentual; expandir revela assunto, resultado e data.
- [ ] Tabela vira cartões no celular, sem rolagem horizontal.
- [ ] Estados de carregamento, vazio, sucesso e erro visíveis e distintos.
- [ ] Foco visível em botões, campos e links.
- [ ] Botões com altura mínima de 44 px.
- [ ] Toasts anunciados por leitores de tela.
- [ ] Entrada e estados do login (aviso, erro, carregando) representados.
- [ ] Matérias com carregando, erro, vazio e conteúdos vazios representados.
- [ ] Questão com carregando, sem matérias, Cancelar e validação.
- [ ] Confirmação antes de excluir questão ou matéria.
- [ ] Nenhuma dependência de framework, fonte externa ou imagem.

## 11. Representação visual das telas

Imagens de referência geradas a partir dos wireframes e da galeria do `NAVEGACAO.md`, na paleta azul. São arquivos de documentação: a interface do app continua sem imagens.

**Acesso — login, cadastro, avisos, erro e entrada**

![Login, cadastro com erros, login com aviso, login com erro, Entrando e decisão do index.php](design/telas/01-acesso.png)

**Dashboard — computador e celular**

![Dashboard com filtros, estatísticas, por matéria, por assunto e registros](design/telas/02-dashboard.png)

**Estados do dashboard**

![Carregando, vazio, vazio por filtro, sucesso e erro](design/telas/03-estados.png)

**Matérias e conteúdos registrados**

![Tabela de matérias com conteúdos, cartões no celular, carregando, erro e conteúdos vazios](design/telas/04-materias.png)

**Registrar questão**

![Formulário de questão, sem matérias e carregando matérias](design/telas/05-questao.png)

**Confirmação e saída**

![Excluir matéria, excluir questão, logout e login após sair](design/telas/06-confirmacao-saida.png)
