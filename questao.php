<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$areas = listar_areas();
$edicoes = listar_edicoes();

$editando_id = filter_var($_GET['editar'] ?? 0, FILTER_VALIDATE_INT);
$editando_id = $editando_id === false ? 0 : (int) $editando_id;
$questao = null;

if ($editando_id > 0) {
    $questao = questao_do_usuario($usuario_id, $editando_id);

    if ($questao === null) {
        definir_flash('erro', 'Questão não encontrada.');
        redirecionar('dashboard.php');
    }
}

$area_inicial = filter_var($_GET['area'] ?? 0, FILTER_VALIDATE_INT);
$area_inicial = $area_inicial === false ? 0 : (int) $area_inicial;

$valores = [
    'area_id' => $questao['area_id'] ?? $area_inicial,
    'edicao_id' => $questao['edicao_id'] ?? 0,
    'assunto' => $questao['assunto'] ?? '',
    'enunciado' => $questao['enunciado'] ?? '',
    'alternativa_a' => $questao['alternativa_a'] ?? '',
    'alternativa_b' => $questao['alternativa_b'] ?? '',
    'alternativa_c' => $questao['alternativa_c'] ?? '',
    'alternativa_d' => $questao['alternativa_d'] ?? '',
    'alternativa_e' => $questao['alternativa_e'] ?? '',
    'resposta_correta' => $questao['resposta_correta'] ?? '',
    'resposta_marcada' => $questao['resposta_marcada'] ?? '',
    'acertou' => isset($questao) ? (string) (int) $questao['acertou'] : '',
    'fonte' => $questao['fonte'] ?? '',
    'data_registro' => $questao['data_registro'] ?? date('Y-m-d'),
];

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores = [
        'area_id' => (int) filter_var($_POST['area_id'] ?? 0, FILTER_VALIDATE_INT),
        'edicao_id' => (int) filter_var($_POST['edicao_id'] ?? 0, FILTER_VALIDATE_INT),
        'assunto' => valor_post('assunto'),
        'enunciado' => valor_post('enunciado'),
        'alternativa_a' => valor_post('alternativa_a'),
        'alternativa_b' => valor_post('alternativa_b'),
        'alternativa_c' => valor_post('alternativa_c'),
        'alternativa_d' => valor_post('alternativa_d'),
        'alternativa_e' => valor_post('alternativa_e'),
        'resposta_correta' => strtoupper(valor_post('resposta_correta')),
        'resposta_marcada' => strtoupper(valor_post('resposta_marcada')),
        'acertou' => valor_post('acertou'),
        'fonte' => valor_post('fonte'),
        'data_registro' => valor_post('data_registro'),
    ];

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        if ($valores['area_id'] <= 0 || area_por_id($valores['area_id']) === null) {
            $erros['area_id'] = 'Escolha a área do ENEM.';
        }

        if ($valores['edicao_id'] > 0 && edicao_por_id($valores['edicao_id']) === null) {
            $erros['edicao_id'] = 'Edição não encontrada.';
        }

        $tamanho_assunto = mb_strlen($valores['assunto'], 'UTF-8');
        if ($valores['assunto'] === '') {
            $erros['assunto'] = 'Informe o assunto.';
        } elseif ($tamanho_assunto < 2 || $tamanho_assunto > 100) {
            $erros['assunto'] = 'O assunto deve ter entre 2 e 100 caracteres.';
        }

        if (!data_valida($valores['data_registro'])) {
            $erros['data_registro'] = 'Informe uma data válida.';
        }

        if (!in_array($valores['acertou'], ['1', '0'], true)) {
            $erros['acertou'] = 'Marque se acertou ou errou.';
        }

        if (mb_strlen($valores['enunciado'], 'UTF-8') > 5000) {
            $erros['enunciado'] = 'O enunciado deve ter no máximo 5000 caracteres.';
        }

        foreach (['a', 'b', 'c', 'd', 'e'] as $letra) {
            if (mb_strlen($valores['alternativa_' . $letra], 'UTF-8') > 500) {
                $erros['alternativa_' . $letra] = 'A alternativa deve ter no máximo 500 caracteres.';
            }
        }

        $respostas_validas = ['', 'A', 'B', 'C', 'D', 'E'];
        if (!in_array($valores['resposta_correta'], $respostas_validas, true)) {
            $erros['resposta_correta'] = 'Escolha uma resposta válida.';
        }
        if (!in_array($valores['resposta_marcada'], $respostas_validas, true)) {
            $erros['resposta_marcada'] = 'Escolha uma resposta válida.';
        }

        $tem_resposta_correta = $valores['resposta_correta'] !== '';
        $tem_resposta_marcada = $valores['resposta_marcada'] !== '';

        if ($tem_resposta_correta !== $tem_resposta_marcada) {
            $erros['resposta_marcada'] = 'Informe a resposta correta e a marcada, ou deixe as duas em branco.';
        }

        if ($tem_resposta_correta && $tem_resposta_marcada && $valores['acertou'] !== '') {
            $resultado_esperado = $valores['resposta_correta'] === $valores['resposta_marcada'] ? '1' : '0';

            if ($valores['acertou'] !== $resultado_esperado) {
                $erros['acertou'] = 'O resultado não confere com as respostas informadas.';
            }
        }

        if (mb_strlen($valores['fonte'], 'UTF-8') > 150) {
            $erros['fonte'] = 'A fonte deve ter no máximo 150 caracteres.';
        }

        if ($erros === []) {
            $dados = $valores;
            $dados['usuario_id'] = $usuario_id;
            $dados['acertou'] = (int) $valores['acertou'];

            try {
                if ($editando_id > 0) {
                    atualizar_questao($usuario_id, $editando_id, $dados);
                    definir_flash('sucesso', 'Questão atualizada.');
                } else {
                    criar_questao($dados);
                    definir_flash('sucesso', 'Questão registrada.');
                }

                redirecionar('dashboard.php');
            } catch (PDOException $excecao) {
                error_log('EnemFlow: falha ao salvar questão: ' . $excecao->getMessage());
                $erros['geral'] = 'Não foi possível salvar a questão. Tente novamente.';
            }
        }
    }
}

$titulo = $editando_id > 0 ? 'Editar questão' : 'Registrar questão';
$pagina = 'questao';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao secao-formulario">
    <div class="cabecalho-pagina">
        <div>
            <h1><?= e($titulo) ?></h1>
            <p class="texto-apoio">Escolha a área, registre o resultado e, se quiser, guarde o conteúdo completo da questão.</p>
        </div>
        <a class="link" href="dashboard.php">Voltar ao dashboard</a>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <section class="card painel-formulario" aria-labelledby="titulo-formulario-questao">
        <h2 id="titulo-formulario-questao" class="visualmente-oculto">Dados da questão</h2>

        <form method="post" action="questao.php<?= $editando_id > 0 ? '?editar=' . $editando_id : '' ?>" data-validar="questao" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="campo">
                <label class="label-text" for="area_id">Área do ENEM</label>
                <select
                    class="select<?= isset($erros['area_id']) ? ' campo-invalido' : '' ?>"
                    id="area_id"
                    name="area_id"
                    required
                    autofocus
                    aria-describedby="erro-area"
                    <?= isset($erros['area_id']) ? 'aria-invalid="true"' : '' ?>
                >
                    <option value="0">Escolha uma área</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= (int) $area['id'] ?>"<?= (int) $valores['area_id'] === (int) $area['id'] ? ' selected' : '' ?>>
                            <?= e($area['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="erro-campo" id="erro-area" role="alert"<?= isset($erros['area_id']) ? '' : ' hidden' ?>><?= e($erros['area_id'] ?? '') ?></p>
            </div>

            <div class="campo">
                <label class="label-text" for="edicao_id">Edição do ENEM <span class="texto-apoio">(opcional)</span></label>
                <select class="select" id="edicao_id" name="edicao_id">
                    <option value="0">Sem edição / questão avulsa</option>
                    <?php foreach ($edicoes as $edicao): ?>
                        <option value="<?= (int) $edicao['id'] ?>"<?= (int) $valores['edicao_id'] === (int) $edicao['id'] ? ' selected' : '' ?>>
                            <?= e($edicao['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="erro-campo" id="erro-edicao" role="alert"<?= isset($erros['edicao_id']) ? '' : ' hidden' ?>><?= e($erros['edicao_id'] ?? '') ?></p>
            </div>

            <div class="campo">
                <label class="label-text" for="assunto">Assunto</label>
                <input
                    class="input<?= isset($erros['assunto']) ? ' campo-invalido' : '' ?>"
                    type="text"
                    id="assunto"
                    name="assunto"
                    value="<?= e($valores['assunto']) ?>"
                    maxlength="100"
                    placeholder="Ex.: Funções quadráticas"
                    required
                    aria-describedby="contador-assunto erro-assunto"
                    <?= isset($erros['assunto']) ? 'aria-invalid="true"' : '' ?>
                >
                <p class="contador-caracteres" id="contador-assunto" aria-hidden="true">0/100</p>
                <p class="erro-campo" id="erro-assunto" role="alert"<?= isset($erros['assunto']) ? '' : ' hidden' ?>><?= e($erros['assunto'] ?? '') ?></p>
            </div>

            <div class="campo">
                <label class="label-text" for="data_registro">Data do registro</label>
                <input
                    class="input<?= isset($erros['data_registro']) ? ' campo-invalido' : '' ?>"
                    type="date"
                    id="data_registro"
                    name="data_registro"
                    value="<?= e($valores['data_registro']) ?>"
                    required
                    aria-describedby="erro-data-registro"
                    <?= isset($erros['data_registro']) ? 'aria-invalid="true"' : '' ?>
                >
                <p class="erro-campo" id="erro-data-registro" role="alert"<?= isset($erros['data_registro']) ? '' : ' hidden' ?>><?= e($erros['data_registro'] ?? '') ?></p>
            </div>

            <fieldset class="campo grupo-resultado" aria-describedby="erro-acertou">
                <legend class="label-text">Resultado</legend>
                <div class="opcoes-resultado">
                    <label class="opcao-resultado">
                        <input class="radio-resultado" type="radio" name="acertou" value="1" <?= $valores['acertou'] === '1' ? 'checked' : '' ?>>
                        <span class="opcao-conteudo">
                            <span class="opcao-titulo">Acertou</span>
                            <span class="opcao-descricao">A resposta estava correta</span>
                        </span>
                    </label>

                    <label class="opcao-resultado">
                        <input class="radio-resultado" type="radio" name="acertou" value="0" <?= $valores['acertou'] === '0' ? 'checked' : '' ?>>
                        <span class="opcao-conteudo">
                            <span class="opcao-titulo">Errou</span>
                            <span class="opcao-descricao">A resposta estava incorreta</span>
                        </span>
                    </label>
                </div>
                <p id="status-resultado" class="visualmente-oculto" aria-live="polite"></p>
                <p class="erro-campo" id="erro-acertou" role="alert"<?= isset($erros['acertou']) ? '' : ' hidden' ?>><?= e($erros['acertou'] ?? '') ?></p>
            </fieldset>

            <details class="detalhes-formulario">
                <summary>Conteúdo da questão <span class="texto-apoio">(opcional)</span></summary>

                <div class="campo">
                    <label class="label-text" for="enunciado">Enunciado</label>
                    <textarea class="input" id="enunciado" name="enunciado" rows="4" maxlength="5000" placeholder="Cole ou escreva o enunciado da questão."><?= e($valores['enunciado']) ?></textarea>
                    <p class="erro-campo" id="erro-enunciado" role="alert"<?= isset($erros['enunciado']) ? '' : ' hidden' ?>><?= e($erros['enunciado'] ?? '') ?></p>
                </div>

                <div class="grade-formulario">
                    <?php foreach (['a', 'b', 'c', 'd', 'e'] as $letra): ?>
                        <div class="campo">
                            <label class="label-text" for="alternativa_<?= $letra ?>">Alternativa <?= strtoupper($letra) ?></label>
                            <input class="input" type="text" id="alternativa_<?= $letra ?>" name="alternativa_<?= $letra ?>" value="<?= e($valores['alternativa_' . $letra]) ?>" maxlength="500">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="grade-formulario">
                    <div class="campo">
                        <label class="label-text" for="resposta_correta">Resposta correta</label>
                        <select class="select" id="resposta_correta" name="resposta_correta">
                            <option value="">Não informar</option>
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $letra): ?>
                                <option value="<?= $letra ?>"<?= $valores['resposta_correta'] === $letra ? ' selected' : '' ?>><?= $letra ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label class="label-text" for="resposta_marcada">Resposta marcada</label>
                        <select class="select" id="resposta_marcada" name="resposta_marcada">
                            <option value="">Não informar</option>
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $letra): ?>
                                <option value="<?= $letra ?>"<?= $valores['resposta_marcada'] === $letra ? ' selected' : '' ?>><?= $letra ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="erro-campo" id="erro-resposta-marcada" role="alert"<?= isset($erros['resposta_marcada']) ? '' : ' hidden' ?>><?= e($erros['resposta_marcada'] ?? '') ?></p>
                    </div>
                </div>

                <div class="campo">
                    <label class="label-text" for="fonte">Fonte</label>
                    <input class="input" type="text" id="fonte" name="fonte" value="<?= e($valores['fonte']) ?>" maxlength="150" placeholder="Ex.: ENEM 2025, questão 12">
                    <p class="erro-campo" id="erro-fonte" role="alert"<?= isset($erros['fonte']) ? '' : ' hidden' ?>><?= e($erros['fonte'] ?? '') ?></p>
                </div>
            </details>

            <div class="acoes-formulario">
                <button class="btn btn-primary" type="submit" data-texto-carregando="Salvando...">
                    <?= $editando_id > 0 ? 'Salvar alterações' : 'Registrar questão' ?>
                </button>
                <a class="btn btn-secundario" href="dashboard.php">Cancelar</a>
            </div>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
