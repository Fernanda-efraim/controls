<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$edicoes = listar_edicoes();
$erros = [];
$valores = [
    'edicao_id' => 0,
    'nome' => '',
    'objetivo' => '',
    'data_inicio' => date('Y-m-d'),
    'data_fim' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = valor_post('acao');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        definir_flash('erro', 'Sessão expirada. Recarregue a página e tente novamente.');
        redirecionar('planos.php');
    }

    if ($acao === 'criar') {
        $valores = [
            'edicao_id' => (int) filter_var($_POST['edicao_id'] ?? 0, FILTER_VALIDATE_INT),
            'nome' => valor_post('nome'),
            'objetivo' => valor_post('objetivo'),
            'data_inicio' => valor_post('data_inicio'),
            'data_fim' => valor_post('data_fim'),
        ];

        if ($valores['edicao_id'] <= 0 || edicao_por_id($valores['edicao_id']) === null) {
            $erros['edicao_id'] = 'Escolha a edição do ENEM.';
        }

        $tamanho_nome = mb_strlen($valores['nome'], 'UTF-8');
        if ($valores['nome'] === '') {
            $erros['nome'] = 'Informe o nome do plano.';
        } elseif ($tamanho_nome < 2 || $tamanho_nome > 100) {
            $erros['nome'] = 'O nome deve ter entre 2 e 100 caracteres.';
        }

        if (mb_strlen($valores['objetivo'], 'UTF-8') > 255) {
            $erros['objetivo'] = 'O objetivo deve ter no máximo 255 caracteres.';
        }

        if (!data_valida($valores['data_inicio'])) {
            $erros['data_inicio'] = 'Informe a data de início.';
        }

        if ($valores['data_fim'] !== '' && !data_valida($valores['data_fim'])) {
            $erros['data_fim'] = 'Informe uma data final válida.';
        } elseif ($valores['data_fim'] !== '' && $valores['data_fim'] < $valores['data_inicio']) {
            $erros['data_fim'] = 'A data final não pode ser anterior à data de início.';
        }

        if ($erros === []) {
            try {
                criar_plano([
                    'usuario_id' => $usuario_id,
                    'edicao_id' => $valores['edicao_id'],
                    'nome' => $valores['nome'],
                    'objetivo' => $valores['objetivo'],
                    'data_inicio' => $valores['data_inicio'],
                    'data_fim' => $valores['data_fim'],
                    'status' => 'rascunho',
                ]);

                definir_flash('sucesso', 'Plano criado como rascunho.');
                redirecionar('planos.php');
            } catch (PDOException $excecao) {
                error_log('EnemFlow: falha ao criar plano: ' . $excecao->getMessage());
                $erros['geral'] = 'Não foi possível criar o plano. Tente novamente.';
            }
        }
    } elseif ($acao === 'status' || $acao === 'excluir') {
        $plano_id = (int) filter_var($_POST['plano_id'] ?? 0, FILTER_VALIDATE_INT);

        if ($acao === 'excluir') {
            if (excluir_plano($usuario_id, $plano_id)) {
                definir_flash('sucesso', 'Plano excluído.');
            } else {
                definir_flash('erro', 'Plano não encontrado.');
            }

            redirecionar('planos.php');
        }

        $plano = plano_do_usuario($usuario_id, $plano_id);
        $novo_status = valor_post('status');

        if ($plano === null) {
            definir_flash('erro', 'Plano não encontrado.');
        } elseif (!in_array($novo_status, transicoes_plano($plano['status']), true)) {
            definir_flash('erro', 'Esta mudança de status não é permitida.');
        } else {
            atualizar_status_plano($usuario_id, $plano_id, $novo_status);
            definir_flash('sucesso', 'Status do plano atualizado.');
        }

        redirecionar('planos.php');
    }
}

$planos = listar_planos($usuario_id);

$titulo = 'Planos de estudo';
$pagina = 'planos';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <h1>Planos de estudo</h1>
            <p class="texto-apoio">Organize a preparação por edição do ENEM e acompanhe o cronograma.</p>
        </div>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <section class="card painel-formulario" aria-labelledby="titulo-novo-plano">
        <h2 id="titulo-novo-plano">Novo plano</h2>
        <p class="texto-apoio">O plano nasce como rascunho e pode ser ativado quando estiver pronto.</p>

        <form method="post" action="planos.php" data-validar="plano" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="criar">

            <div class="grade-formulario">
                <div class="campo">
                    <label class="label-text" for="edicao_id">Edição do ENEM</label>
                    <select class="select<?= isset($erros['edicao_id']) ? ' campo-invalido' : '' ?>" id="edicao_id" name="edicao_id" required>
                        <option value="0">Escolha a edição</option>
                        <?php foreach ($edicoes as $edicao): ?>
                            <option value="<?= (int) $edicao['id'] ?>"<?= $valores['edicao_id'] === (int) $edicao['id'] ? ' selected' : '' ?>>
                                <?= e($edicao['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="erro-campo" id="erro-edicao" role="alert"<?= isset($erros['edicao_id']) ? '' : ' hidden' ?>><?= e($erros['edicao_id'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="nome">Nome do plano</label>
                    <input class="input<?= isset($erros['nome']) ? ' campo-invalido' : '' ?>" type="text" id="nome" name="nome" value="<?= e($valores['nome']) ?>" maxlength="100" placeholder="Ex.: Revisão ENEM 2026" required>
                    <p class="erro-campo" id="erro-nome" role="alert"<?= isset($erros['nome']) ? '' : ' hidden' ?>><?= e($erros['nome'] ?? '') ?></p>
                </div>
            </div>

            <div class="campo">
                <label class="label-text" for="objetivo">Objetivo <span class="texto-apoio">(opcional)</span></label>
                <textarea class="input" id="objetivo" name="objetivo" rows="2" maxlength="255" placeholder="Ex.: Revisar os temas com mais erros antes da prova."><?= e($valores['objetivo']) ?></textarea>
                <p class="erro-campo" id="erro-objetivo" role="alert"<?= isset($erros['objetivo']) ? '' : ' hidden' ?>><?= e($erros['objetivo'] ?? '') ?></p>
            </div>

            <div class="grade-formulario">
                <div class="campo">
                    <label class="label-text" for="data_inicio">Início</label>
                    <input class="input<?= isset($erros['data_inicio']) ? ' campo-invalido' : '' ?>" type="date" id="data_inicio" name="data_inicio" value="<?= e($valores['data_inicio']) ?>" required>
                    <p class="erro-campo" id="erro-data-inicio" role="alert"<?= isset($erros['data_inicio']) ? '' : ' hidden' ?>><?= e($erros['data_inicio'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="data_fim">Fim <span class="texto-apoio">(opcional)</span></label>
                    <input class="input<?= isset($erros['data_fim']) ? ' campo-invalido' : '' ?>" type="date" id="data_fim" name="data_fim" value="<?= e($valores['data_fim']) ?>">
                    <p class="erro-campo" id="erro-data-fim" role="alert"<?= isset($erros['data_fim']) ? '' : ' hidden' ?>><?= e($erros['data_fim'] ?? '') ?></p>
                </div>
            </div>

            <button class="btn btn-primary" type="submit" data-texto-carregando="Criando...">Criar plano</button>
        </form>
    </section>

    <section class="bloco" aria-labelledby="titulo-meus-planos">
        <div class="bloco-cabecalho">
            <h2 id="titulo-meus-planos">Meus planos</h2>
            <span class="texto-apoio"><?= count($planos) ?> <?= texto_plural(count($planos), 'plano', 'planos') ?></span>
        </div>

        <?php if ($planos === []): ?>
            <div class="estado-vazio">
                <h3>Nenhum plano criado.</h3>
                <p>Crie um plano para montar o cronograma de estudos por área.</p>
            </div>
        <?php else: ?>
            <div class="grade-planos">
                <?php foreach ($planos as $plano): ?>
                    <article class="card plano-card">
                        <div class="plano-topo">
                            <div>
                                <h3><?= e($plano['nome']) ?></h3>
                                <p class="texto-apoio"><?= e($plano['edicao']) ?></p>
                            </div>
                            <span class="selo <?= e(classe_status_plano($plano['status'])) ?>">
                                <?= e(rotulo_status_plano($plano['status'])) ?>
                            </span>
                        </div>

                        <?php if ($plano['objetivo'] !== null && $plano['objetivo'] !== ''): ?>
                            <p class="plano-objetivo"><?= e($plano['objetivo']) ?></p>
                        <?php endif; ?>

                        <p class="plano-periodo">
                            <?= e(formatar_data_completa($plano['data_inicio'])) ?>
                            <?php if ($plano['data_fim'] !== null): ?>
                                até <?= e(formatar_data_completa($plano['data_fim'])) ?>
                            <?php endif; ?>
                        </p>

                        <div class="plano-progresso">
                            <span><?= (int) $plano['itens_concluidos'] ?>/<?= (int) $plano['total_itens'] ?> itens concluídos</span>
                            <span><?= (int) $plano['percentual'] ?>%</span>
                        </div>
                        <progress
                            class="barra-progresso"
                            value="<?= (int) $plano['itens_concluidos'] ?>"
                            max="<?= max(1, (int) $plano['total_itens']) ?>"
                            aria-label="<?= e($plano['nome']) ?>: <?= (int) $plano['percentual'] ?>% do cronograma concluído"
                        ><?= (int) $plano['percentual'] ?>%</progress>

                        <div class="plano-acoes">
                            <a class="btn btn-secundario" href="cronograma.php?plano=<?= (int) $plano['id'] ?>">Abrir cronograma</a>

                            <?php foreach (transicoes_plano($plano['status']) as $proximo): ?>
                                <form method="post" action="planos.php">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="acao" value="status">
                                    <input type="hidden" name="plano_id" value="<?= (int) $plano['id'] ?>">
                                    <input type="hidden" name="status" value="<?= e($proximo) ?>">
                                    <button class="btn btn-secundario" type="submit">
                                        <?= $proximo === 'ativo' ? 'Ativar' : ($proximo === 'concluido' ? 'Concluir' : 'Arquivar') ?>
                                    </button>
                                </form>
                            <?php endforeach; ?>

                            <form method="post" action="planos.php" data-confirm="Excluir este plano e todos os itens do cronograma? Essa ação não pode ser desfeita.">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="plano_id" value="<?= (int) $plano['id'] ?>">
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
