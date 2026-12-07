<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$plano_id = (int) filter_var($_GET['plano'] ?? 0, FILTER_VALIDATE_INT);
$plano = $plano_id > 0 ? plano_do_usuario($usuario_id, $plano_id) : null;

if ($plano === null) {
    definir_flash('erro', 'Plano não encontrado.');
    redirecionar('planos.php');
}

$areas = listar_areas();
$pode_editar = in_array($plano['status'], ['rascunho', 'ativo'], true);
$erros = [];
$valores = [
    'area_id' => 0,
    'assunto' => '',
    'descricao' => '',
    'data_prevista' => date('Y-m-d'),
    'duracao_prevista' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        definir_flash('erro', 'Sessão expirada. Recarregue a página e tente novamente.');
        redirecionar('cronograma.php?plano=' . $plano_id);
    }

    if (!$pode_editar) {
        definir_flash('erro', 'Planos concluídos ou arquivados são somente leitura.');
        redirecionar('cronograma.php?plano=' . $plano_id);
    }

    $acao = valor_post('acao');

    if ($acao === 'criar') {
        $valores = [
            'area_id' => (int) filter_var($_POST['area_id'] ?? 0, FILTER_VALIDATE_INT),
            'assunto' => valor_post('assunto'),
            'descricao' => valor_post('descricao'),
            'data_prevista' => valor_post('data_prevista'),
            'duracao_prevista' => valor_post('duracao_prevista'),
        ];

        if ($valores['area_id'] <= 0 || area_por_id($valores['area_id']) === null) {
            $erros['area_id'] = 'Escolha a área do ENEM.';
        }

        $tamanho_assunto = mb_strlen($valores['assunto'], 'UTF-8');
        if ($valores['assunto'] === '') {
            $erros['assunto'] = 'Informe o assunto.';
        } elseif ($tamanho_assunto < 2 || $tamanho_assunto > 120) {
            $erros['assunto'] = 'O assunto deve ter entre 2 e 120 caracteres.';
        }

        if (mb_strlen($valores['descricao'], 'UTF-8') > 255) {
            $erros['descricao'] = 'A descrição deve ter no máximo 255 caracteres.';
        }

        if (!data_valida($valores['data_prevista'])) {
            $erros['data_prevista'] = 'Informe uma data válida.';
        }

        if ($valores['duracao_prevista'] !== '') {
            $duracao = filter_var(
                $valores['duracao_prevista'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 1440]]
            );

            if ($duracao === false) {
                $erros['duracao_prevista'] = 'Informe a duração em minutos (1 a 1440).';
            }
        }

        if ($erros === []) {
            try {
                criar_item_cronograma([
                    'plano_id' => $plano_id,
                    'area_id' => $valores['area_id'],
                    'assunto' => $valores['assunto'],
                    'descricao' => $valores['descricao'],
                    'data_prevista' => $valores['data_prevista'],
                    'duracao_prevista' => $valores['duracao_prevista'],
                    'status' => 'pendente',
                ]);

                definir_flash('sucesso', 'Item adicionado ao cronograma.');
                redirecionar('cronograma.php?plano=' . $plano_id);
            } catch (PDOException $excecao) {
                error_log('EnemFlow: falha ao criar item do cronograma: ' . $excecao->getMessage());
                $erros['geral'] = 'Não foi possível adicionar o item. Tente novamente.';
            }
        }
    } elseif ($acao === 'status' || $acao === 'excluir') {
        $item_id = (int) filter_var($_POST['item_id'] ?? 0, FILTER_VALIDATE_INT);
        $item = item_do_usuario($usuario_id, $item_id);

        if ($item === null || (int) $item['plano_id'] !== $plano_id) {
            definir_flash('erro', 'Item não encontrado.');
            redirecionar('cronograma.php?plano=' . $plano_id);
        }

        if ($acao === 'excluir') {
            if (excluir_item_cronograma($usuario_id, $item_id)) {
                definir_flash('sucesso', 'Item excluído.');
            } else {
                definir_flash('erro', 'Item não encontrado.');
            }

            redirecionar('cronograma.php?plano=' . $plano_id);
        }

        $novo_status = valor_post('status');
        $transicoes = match ($item['status']) {
            'pendente' => ['concluido', 'cancelado'],
            'concluido', 'cancelado' => ['pendente'],
            default => [],
        };

        if (!in_array($novo_status, $transicoes, true)) {
            definir_flash('erro', 'Esta mudança de status não é permitida.');
        } else {
            atualizar_status_item($usuario_id, $item_id, $novo_status);
            definir_flash('sucesso', 'Status do item atualizado.');
        }

        redirecionar('cronograma.php?plano=' . $plano_id);
    }
}

$itens = listar_itens_cronograma($usuario_id, $plano_id);
$total_itens = count($itens);
$itens_concluidos = count(array_filter($itens, static fn (array $item): bool => $item['status'] === 'concluido'));

$titulo = 'Cronograma';
$pagina = 'planos';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <a class="link" href="planos.php">Voltar aos planos</a>
            <h1><?= e($plano['nome']) ?></h1>
            <p class="texto-apoio">
                <?= e($plano['edicao']) ?>
                · <?= e(rotulo_status_plano($plano['status'])) ?>
                · <?= $itens_concluidos ?>/<?= $total_itens ?> itens concluídos
            </p>
        </div>
        <span class="selo <?= e(classe_status_plano($plano['status'])) ?>">
            <?= e(rotulo_status_plano($plano['status'])) ?>
        </span>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <?php if (!$pode_editar): ?>
        <div class="alert alerta-info" role="status">
            Este plano está <?= e(strtolower(rotulo_status_plano($plano['status']))) ?> e o cronograma ficou somente leitura.
        </div>
    <?php endif; ?>

    <?php if ($pode_editar): ?>
        <section class="card painel-formulario" aria-labelledby="titulo-novo-item">
            <h2 id="titulo-novo-item">Adicionar item</h2>

            <form method="post" action="cronograma.php?plano=<?= (int) $plano_id ?>" data-validar="item" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="acao" value="criar">
                <input type="hidden" name="plano_id" value="<?= (int) $plano_id ?>">

                <div class="grade-formulario">
                    <div class="campo">
                        <label class="label-text" for="area_id">Área</label>
                        <select class="select<?= isset($erros['area_id']) ? ' campo-invalido' : '' ?>" id="area_id" name="area_id" required>
                            <option value="0">Escolha a área</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?= (int) $area['id'] ?>"<?= $valores['area_id'] === (int) $area['id'] ? ' selected' : '' ?>>
                                    <?= e($area['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="erro-campo" id="erro-area" role="alert"<?= isset($erros['area_id']) ? '' : ' hidden' ?>><?= e($erros['area_id'] ?? '') ?></p>
                    </div>

                    <div class="campo">
                        <label class="label-text" for="assunto">Assunto</label>
                        <input class="input<?= isset($erros['assunto']) ? ' campo-invalido' : '' ?>" type="text" id="assunto" name="assunto" value="<?= e($valores['assunto']) ?>" maxlength="120" placeholder="Ex.: Interpretação de gráficos" required>
                        <p class="erro-campo" id="erro-assunto" role="alert"<?= isset($erros['assunto']) ? '' : ' hidden' ?>><?= e($erros['assunto'] ?? '') ?></p>
                    </div>
                </div>

                <div class="grade-formulario">
                    <div class="campo">
                        <label class="label-text" for="data_prevista">Data prevista</label>
                        <input class="input<?= isset($erros['data_prevista']) ? ' campo-invalido' : '' ?>" type="date" id="data_prevista" name="data_prevista" value="<?= e($valores['data_prevista']) ?>" required>
                        <p class="erro-campo" id="erro-data-prevista" role="alert"<?= isset($erros['data_prevista']) ? '' : ' hidden' ?>><?= e($erros['data_prevista'] ?? '') ?></p>
                    </div>

                    <div class="campo">
                        <label class="label-text" for="duracao_prevista">Duração em minutos <span class="texto-apoio">(opcional)</span></label>
                        <input class="input<?= isset($erros['duracao_prevista']) ? ' campo-invalido' : '' ?>" type="number" id="duracao_prevista" name="duracao_prevista" value="<?= e($valores['duracao_prevista']) ?>" min="1" max="1440" placeholder="Ex.: 45">
                        <p class="erro-campo" id="erro-duracao" role="alert"<?= isset($erros['duracao_prevista']) ? '' : ' hidden' ?>><?= e($erros['duracao_prevista'] ?? '') ?></p>
                    </div>
                </div>

                <div class="campo">
                    <label class="label-text" for="descricao">Descrição <span class="texto-apoio">(opcional)</span></label>
                    <textarea class="input" id="descricao" name="descricao" rows="2" maxlength="255" placeholder="Ex.: Resolver 10 questões e revisar os erros."><?= e($valores['descricao']) ?></textarea>
                    <p class="erro-campo" id="erro-descricao" role="alert"<?= isset($erros['descricao']) ? '' : ' hidden' ?>><?= e($erros['descricao'] ?? '') ?></p>
                </div>

                <button class="btn btn-primary" type="submit" data-texto-carregando="Adicionando...">Adicionar ao cronograma</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="bloco" aria-labelledby="titulo-itens">
        <div class="bloco-cabecalho">
            <h2 id="titulo-itens">Itens do cronograma</h2>
            <span class="texto-apoio"><?= $total_itens ?> <?= texto_plural($total_itens, 'item', 'itens') ?></span>
        </div>

        <?php if ($itens === []): ?>
            <div class="estado-vazio">
                <h3>Nenhum item no cronograma.</h3>
                <p>Adicione assuntos para organizar os estudos deste plano.</p>
            </div>
        <?php else: ?>
            <div class="lista-itens">
                <?php foreach ($itens as $item): ?>
                    <article class="card item-cronograma">
                        <div class="item-topo">
                            <div>
                                <span class="item-area"><?= e($item['area']) ?></span>
                                <h3><?= e($item['assunto']) ?></h3>
                            </div>
                            <span class="selo <?= e(classe_status_item($item['status'])) ?>">
                                <?= e(rotulo_status_item($item['status'])) ?>
                            </span>
                        </div>

                        <?php if ($item['descricao'] !== null && $item['descricao'] !== ''): ?>
                            <p class="item-descricao"><?= e($item['descricao']) ?></p>
                        <?php endif; ?>

                        <p class="item-meta">
                            <span>Data prevista: <?= e(formatar_data_completa($item['data_prevista'])) ?></span>
                            <?php if ($item['duracao_prevista'] !== null): ?>
                                <span><?= (int) $item['duracao_prevista'] ?> min</span>
                            <?php endif; ?>
                            <?php if ($item['concluido_em'] !== null): ?>
                                <span>Concluído em <?= e(formatar_data_completa($item['concluido_em'])) ?></span>
                            <?php endif; ?>
                        </p>

                        <?php if ($pode_editar): ?>
                            <div class="item-acoes">
                                <?php if ($item['status'] === 'pendente'): ?>
                                    <form method="post" action="cronograma.php?plano=<?= (int) $plano_id ?>">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="status">
                                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="status" value="concluido">
                                        <button class="btn btn-secundario" type="submit">Concluir</button>
                                    </form>
                                    <form method="post" action="cronograma.php?plano=<?= (int) $plano_id ?>">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="status">
                                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="status" value="cancelado">
                                        <button class="btn btn-secundario" type="submit">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="cronograma.php?plano=<?= (int) $plano_id ?>">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="status">
                                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="status" value="pendente">
                                        <button class="btn btn-secundario" type="submit">Reabrir</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="cronograma.php?plano=<?= (int) $plano_id ?>" data-confirm="Excluir este item do cronograma?">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                    <button class="btn-link btn-perigo" type="submit">Excluir</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
