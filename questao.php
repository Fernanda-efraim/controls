<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$materias = buscar_materias($usuario_id);
$tem_materias = $materias !== [];

$erros = [];
$materia_id = 0;
$assunto = '';
$acertou = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia_id = filter_var($_POST['materia_id'] ?? 0, FILTER_VALIDATE_INT);
    $materia_id = $materia_id === false ? 0 : (int) $materia_id;
    $assunto = valor_post('assunto');
    $acertou = valor_post('acertou');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        if ($materia_id <= 0) {
            $erros['materia_id'] = 'Escolha a matéria.';
        } elseif (materia_do_usuario($usuario_id, $materia_id) === null) {
            $erros['materia_id'] = 'Matéria não encontrada.';
        }

        $tamanho_assunto = mb_strlen($assunto, 'UTF-8');

        if ($assunto === '') {
            $erros['assunto'] = 'Informe o assunto.';
        } elseif ($tamanho_assunto < 2 || $tamanho_assunto > 100) {
            $erros['assunto'] = 'O assunto deve ter entre 2 e 100 caracteres.';
        }

        if (!in_array($acertou, ['1', '0'], true)) {
            $erros['acertou'] = 'Marque se acertou ou errou.';
        }

        if ($erros === []) {
            try {
                $consulta = conexao()->prepare(
                    'INSERT INTO questoes (materia_id, assunto, acertou) VALUES (:materia_id, :assunto, :acertou)'
                );
                $consulta->execute([
                    ':materia_id' => $materia_id,
                    ':assunto' => $assunto,
                    ':acertou' => (int) $acertou,
                ]);

                definir_flash('sucesso', 'Questão registrada.');
                redirecionar('dashboard.php');
            } catch (PDOException $excecao) {
                error_log('EnemFlow: falha ao registrar questão: ' . $excecao->getMessage());
                $erros['geral'] = 'Não foi possível salvar o registro. Tente novamente.';
            }
        }
    }
}

$titulo = 'Registrar questão';
$pagina = 'questao';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao secao-formulario">
    <div class="cabecalho-pagina">
        <div>
            <h1>Registrar questão</h1>
            <p class="texto-apoio">Escolha a matéria, escreva o assunto e marque o resultado.</p>
        </div>
        <a class="link" href="dashboard.php">Voltar ao dashboard</a>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <?php if (!$tem_materias): ?>
        <div class="alert alerta-info" role="status">
            Cadastre uma matéria antes de registrar questões.
            <a class="link" href="materias.php">Criar matéria</a>
        </div>
    <?php endif; ?>

    <section class="card painel-formulario" aria-labelledby="titulo-formulario-questao">
        <h2 id="titulo-formulario-questao" class="visualmente-oculto">Dados da questão</h2>

        <form method="post" action="questao.php" data-validar="questao" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="campo">
                <label class="label-text" for="materia_id">Matéria</label>
                <select
                    class="select<?= isset($erros['materia_id']) ? ' campo-invalido' : '' ?>"
                    id="materia_id"
                    name="materia_id"
                    required
                    autofocus
                    aria-describedby="erro-materia"
                    <?= $tem_materias ? '' : 'disabled' ?>
                    <?= isset($erros['materia_id']) ? 'aria-invalid="true"' : '' ?>
                >
                    <option value="0">Escolha uma matéria</option>
                    <?php foreach ($materias as $materia): ?>
                        <option value="<?= (int) $materia['id'] ?>"<?= $materia_id === (int) $materia['id'] ? ' selected' : '' ?>>
                            <?= e($materia['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="erro-campo" id="erro-materia" role="alert"<?= isset($erros['materia_id']) ? '' : ' hidden' ?>><?= e($erros['materia_id'] ?? '') ?></p>
            </div>

            <div class="campo">
                <label class="label-text" for="assunto">Assunto</label>
                <input
                    class="input<?= isset($erros['assunto']) ? ' campo-invalido' : '' ?>"
                    type="text"
                    id="assunto"
                    name="assunto"
                    value="<?= e($assunto) ?>"
                    maxlength="100"
                    placeholder="Ex.: Funções quadráticas"
                    required
                    aria-describedby="erro-assunto"
                    <?= $tem_materias ? '' : 'disabled' ?>
                    <?= isset($erros['assunto']) ? 'aria-invalid="true"' : '' ?>
                >
                <p class="contador-caracteres" id="contador-assunto" aria-hidden="true">0/100</p>
                <p class="erro-campo" id="erro-assunto" role="alert"<?= isset($erros['assunto']) ? '' : ' hidden' ?>><?= e($erros['assunto'] ?? '') ?></p>
            </div>

            <fieldset class="campo grupo-resultado" aria-describedby="erro-acertou">
                <legend class="label-text">Resultado</legend>
                <div class="opcoes-resultado">
                    <label class="opcao-resultado">
                        <input
                            class="radio-resultado"
                            type="radio"
                            name="acertou"
                            value="1"
                            <?= $acertou === '1' ? 'checked' : '' ?>
                            <?= $tem_materias ? '' : 'disabled' ?>
                        >
                        <span class="opcao-conteudo">
                            <span class="opcao-titulo">Acertou</span>
                            <span class="opcao-descricao">A resposta estava correta</span>
                        </span>
                    </label>

                    <label class="opcao-resultado">
                        <input
                            class="radio-resultado"
                            type="radio"
                            name="acertou"
                            value="0"
                            <?= $acertou === '0' ? 'checked' : '' ?>
                            <?= $tem_materias ? '' : 'disabled' ?>
                        >
                        <span class="opcao-conteudo">
                            <span class="opcao-titulo">Errou</span>
                            <span class="opcao-descricao">A resposta estava incorreta</span>
                        </span>
                    </label>
                </div>
                <p id="status-resultado" class="visualmente-oculto" aria-live="polite"></p>
                <p class="erro-campo" id="erro-acertou" role="alert"<?= isset($erros['acertou']) ? '' : ' hidden' ?>><?= e($erros['acertou'] ?? '') ?></p>
            </fieldset>

            <p class="dica-campo">
                Data do registro: <strong><?= e(date('d/m/Y')) ?></strong> (preenchida automaticamente)
            </p>

            <div class="acoes-formulario">
                <button
                    class="btn btn-primary"
                    type="submit"
                    data-texto-carregando="Registrando..."
                    <?= $tem_materias ? '' : 'disabled' ?>
                >Registrar questão</button>
                <a class="btn btn-secundario" href="dashboard.php">Cancelar</a>
            </div>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
