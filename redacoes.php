<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$edicoes = listar_edicoes();

$editando_id = (int) filter_var($_GET['editar'] ?? 0, FILTER_VALIDATE_INT);
$redacao = $editando_id > 0 ? redacao_do_usuario($usuario_id, $editando_id) : null;

if ($editando_id > 0 && $redacao === null) {
    definir_flash('erro', 'Redação não encontrada.');
    redirecionar('redacoes.php');
}

$competencias = [
    1 => 'Domínio da norma padrão',
    2 => 'Compreensão do tema',
    3 => 'Seleção e organização de informações',
    4 => 'Coesão e coerência',
    5 => 'Proposta de intervenção',
];

$valores = [
    'edicao_id' => $redacao['edicao_id'] ?? 0,
    'tema' => $redacao['tema'] ?? '',
    'data_registro' => $redacao['data_registro'] ?? date('Y-m-d'),
    'competencia_1' => $redacao['competencia_1'] ?? '',
    'competencia_2' => $redacao['competencia_2'] ?? '',
    'competencia_3' => $redacao['competencia_3'] ?? '',
    'competencia_4' => $redacao['competencia_4'] ?? '',
    'competencia_5' => $redacao['competencia_5'] ?? '',
    'feedback' => $redacao['feedback'] ?? '',
];

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        definir_flash('erro', 'Sessão expirada. Recarregue a página e tente novamente.');
        redirecionar($editando_id > 0 ? 'redacoes.php?editar=' . $editando_id : 'redacoes.php');
    }

    $acao = valor_post('acao');

    if ($acao === 'excluir') {
        $redacao_id = (int) filter_var($_POST['redacao_id'] ?? 0, FILTER_VALIDATE_INT);

        if (excluir_redacao($usuario_id, $redacao_id)) {
            definir_flash('sucesso', 'Redação excluída.');
        } else {
            definir_flash('erro', 'Redação não encontrada.');
        }

        redirecionar('redacoes.php');
    }

    $valores = [
        'edicao_id' => (int) filter_var($_POST['edicao_id'] ?? 0, FILTER_VALIDATE_INT),
        'tema' => valor_post('tema'),
        'data_registro' => valor_post('data_registro'),
        'competencia_1' => valor_post('competencia_1'),
        'competencia_2' => valor_post('competencia_2'),
        'competencia_3' => valor_post('competencia_3'),
        'competencia_4' => valor_post('competencia_4'),
        'competencia_5' => valor_post('competencia_5'),
        'feedback' => valor_post('feedback'),
    ];

    if ($valores['edicao_id'] > 0 && edicao_por_id($valores['edicao_id']) === null) {
        $erros['edicao_id'] = 'Edição não encontrada.';
    }

    $tamanho_tema = mb_strlen($valores['tema'], 'UTF-8');
    if ($valores['tema'] === '') {
        $erros['tema'] = 'Informe o tema da redação.';
    } elseif ($tamanho_tema < 2 || $tamanho_tema > 200) {
        $erros['tema'] = 'O tema deve ter entre 2 e 200 caracteres.';
    }

    if (!data_valida($valores['data_registro'])) {
        $erros['data_registro'] = 'Informe uma data válida.';
    }

    $nota_total = 0;
    foreach ($competencias as $numero => $rotulo) {
        $campo = 'competencia_' . $numero;
        $nota = filter_var(
            $valores[$campo],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 200]]
        );

        if ($nota === false) {
            $erros['competencias'] = 'Informe as cinco competências com notas de 0 a 200.';
            continue;
        }

        $nota_total += $nota;
    }

    if (mb_strlen($valores['feedback'], 'UTF-8') > 4000) {
        $erros['feedback'] = 'O feedback deve ter no máximo 4000 caracteres.';
    }

    if ($erros === []) {
        $dados = $valores;
        $dados['usuario_id'] = $usuario_id;
        $dados['nota_total'] = $nota_total;

        try {
            if ($editando_id > 0) {
                atualizar_redacao($usuario_id, $editando_id, $dados);
                definir_flash('sucesso', 'Redação atualizada.');
            } else {
                criar_redacao($dados);
                definir_flash('sucesso', 'Redação registrada.');
            }

            redirecionar('redacoes.php');
        } catch (PDOException $excecao) {
            error_log('EnemFlow: falha ao salvar redação: ' . $excecao->getMessage());
            $erros['geral'] = 'Não foi possível salvar a redação. Tente novamente.';
        }
    }
}

$redacoes = listar_redacoes($usuario_id);
$media_redacoes = 0;

if ($redacoes !== []) {
    $media_redacoes = (int) round(array_sum(array_column($redacoes, 'nota_total')) / count($redacoes));
}

$nota_previa = 0;
foreach ($competencias as $numero => $rotulo) {
    $nota_previa += (int) $valores['competencia_' . $numero];
}

$titulo = $editando_id > 0 ? 'Editar redação' : 'Redações';
$pagina = 'redacoes';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <h1><?= e($titulo) ?></h1>
            <p class="texto-apoio">Registre o tema, as cinco competências e o feedback de cada redação.</p>
        </div>
        <?php if ($editando_id > 0): ?>
            <a class="link" href="redacoes.php">Cancelar edição</a>
        <?php endif; ?>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <section class="card painel-formulario" aria-labelledby="titulo-formulario-redacao">
        <h2 id="titulo-formulario-redacao"><?= $editando_id > 0 ? 'Editar redação' : 'Nova redação' ?></h2>

        <form method="post" action="redacoes.php<?= $editando_id > 0 ? '?editar=' . $editando_id : '' ?>" data-validar="redacao" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="salvar">

            <div class="grade-formulario">
                <div class="campo">
                    <label class="label-text" for="tema">Tema</label>
                    <input class="input<?= isset($erros['tema']) ? ' campo-invalido' : '' ?>" type="text" id="tema" name="tema" value="<?= e($valores['tema']) ?>" maxlength="200" placeholder="Ex.: Desafios da mobilidade urbana no Brasil" required>
                    <p class="erro-campo" id="erro-tema" role="alert"<?= isset($erros['tema']) ? '' : ' hidden' ?>><?= e($erros['tema'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="edicao_id">Edição do ENEM <span class="texto-apoio">(opcional)</span></label>
                    <select class="select" id="edicao_id" name="edicao_id">
                        <option value="0">Sem edição</option>
                        <?php foreach ($edicoes as $edicao): ?>
                            <option value="<?= (int) $edicao['id'] ?>"<?= (int) $valores['edicao_id'] === (int) $edicao['id'] ? ' selected' : '' ?>>
                                <?= e($edicao['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="erro-campo" id="erro-edicao" role="alert"<?= isset($erros['edicao_id']) ? '' : ' hidden' ?>><?= e($erros['edicao_id'] ?? '') ?></p>
                </div>
            </div>

            <div class="campo">
                <label class="label-text" for="data_registro">Data do registro</label>
                <input class="input<?= isset($erros['data_registro']) ? ' campo-invalido' : '' ?>" type="date" id="data_registro" name="data_registro" value="<?= e($valores['data_registro']) ?>" required>
                <p class="erro-campo" id="erro-data-registro" role="alert"<?= isset($erros['data_registro']) ? '' : ' hidden' ?>><?= e($erros['data_registro'] ?? '') ?></p>
            </div>

            <fieldset class="campo grupo-competencias">
                <legend class="label-text">Competências (0 a 200 cada)</legend>

                <div class="grade-competencias">
                    <?php foreach ($competencias as $numero => $rotulo): ?>
                        <?php $campo = 'competencia_' . $numero; ?>
                        <div class="campo">
                            <label class="label-text" for="<?= $campo ?>">C<?= $numero ?> · <?= e($rotulo) ?></label>
                            <input
                                class="input"
                                type="number"
                                id="<?= $campo ?>"
                                name="<?= $campo ?>"
                                value="<?= e($valores[$campo]) ?>"
                                min="0"
                                max="200"
                                step="20"
                                required
                            >
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="nota-previa">Nota total: <strong id="nota-total-preview"><?= $nota_previa ?> / 1000</strong></p>
                <p class="erro-campo" id="erro-competencias" role="alert"<?= isset($erros['competencias']) ? '' : ' hidden' ?>><?= e($erros['competencias'] ?? '') ?></p>
            </fieldset>

            <div class="campo">
                <label class="label-text" for="feedback">Feedback <span class="texto-apoio">(opcional)</span></label>
                <textarea class="input" id="feedback" name="feedback" rows="3" maxlength="4000" placeholder="O que precisa melhorar na próxima redação?"><?= e($valores['feedback']) ?></textarea>
                <p class="erro-campo" id="erro-feedback" role="alert"<?= isset($erros['feedback']) ? '' : ' hidden' ?>><?= e($erros['feedback'] ?? '') ?></p>
            </div>

            <div class="acoes-formulario">
                <button class="btn btn-primary" type="submit" data-texto-carregando="Salvando...">
                    <?= $editando_id > 0 ? 'Salvar alterações' : 'Registrar redação' ?>
                </button>
                <?php if ($editando_id > 0): ?>
                    <a class="btn btn-secundario" href="redacoes.php">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="bloco" aria-labelledby="titulo-minhas-redacoes">
        <div class="bloco-cabecalho">
            <h2 id="titulo-minhas-redacoes">Minhas redações</h2>
            <span class="texto-apoio">
                <?= count($redacoes) ?> <?= texto_plural(count($redacoes), 'redação', 'redações') ?>
                <?php if ($redacoes !== []): ?>
                    · média <?= $media_redacoes ?> / 1000
                <?php endif; ?>
            </span>
        </div>

        <?php if ($redacoes === []): ?>
            <div class="estado-vazio">
                <h3>Nenhuma redação registrada.</h3>
                <p>Registre a primeira redação para acompanhar a evolução por competência.</p>
            </div>
        <?php else: ?>
            <div class="grade-redacoes">
                <?php foreach ($redacoes as $item): ?>
                    <article class="card redacao-card">
                        <div class="redacao-topo">
                            <div>
                                <h3><?= e($item['tema']) ?></h3>
                                <p class="texto-apoio">
                                    <?= e(formatar_data_completa($item['data_registro'])) ?>
                                    <?php if ($item['edicao'] !== null): ?>
                                        · <?= e($item['edicao']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="redacao-nota"><?= (int) $item['nota_total'] ?><small>/1000</small></span>
                        </div>

                        <div class="redacao-competencias">
                            <?php foreach ($competencias as $numero => $rotulo): ?>
                                <div class="redacao-competencia">
                                    <span>C<?= $numero ?></span>
                                    <strong><?= (int) $item['competencia_' . $numero] ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($item['feedback'] !== null && $item['feedback'] !== ''): ?>
                            <p class="redacao-feedback"><?= e($item['feedback']) ?></p>
                        <?php endif; ?>

                        <div class="redacao-acoes">
                            <a class="btn-link" href="redacoes.php?editar=<?= (int) $item['id'] ?>">Editar</a>
                            <form method="post" action="redacoes.php" data-confirm="Excluir esta redação? Essa ação não pode ser desfeita.">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="redacao_id" value="<?= (int) $item['id'] ?>">
                                <button class="btn-link btn-perigo" type="submit">Excluir</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
