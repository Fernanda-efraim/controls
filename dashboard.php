<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario = usuario_atual();
$usuario_id = usuario_id();
$filtros = filtros_questoes($_GET);

$materias = buscar_materias($usuario_id);
$estatisticas = estatisticas_gerais($usuario_id, $filtros);
$por_materia = estatisticas_por_materia($usuario_id, $filtros['periodo']);
$por_assunto = estatisticas_por_assunto($usuario_id, $filtros);
$registros = buscar_questoes($usuario_id, $filtros);

$total_geral = total_questoes_usuario($usuario_id);
$total_filtrado = count($registros);
$filtro_ativo = $filtros['materia'] > 0 || $filtros['periodo'] !== 'tudo';
$tem_materias = $materias !== [];

$titulo = 'Dashboard';
$pagina = 'dashboard';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div
        id="conteudo-dashboard"
        data-api="api/dashboard.php"
        data-csrf="<?= e(csrf_token()) ?>"
        data-total-geral="<?= $total_geral ?>"
        data-tem-materias="<?= $tem_materias ? '1' : '0' ?>"
        data-filtro-ativo="<?= $filtro_ativo ? '1' : '0' ?>"
    >
        <div class="cabecalho-pagina">
            <div>
                <h1>Seu desempenho</h1>
                <p class="texto-apoio">Olá, <?= e($usuario['nome']) ?>. Acompanhe seus acertos e erros de perto.</p>
            </div>
            <p class="data-hoje">Atualizado em <?= e(date('d/m/Y')) ?></p>
        </div>

        <?php renderizar_flash(); ?>

        <div id="alerta-dashboard" class="alert alerta-erro" role="alert" hidden>
            <span id="texto-alerta-dashboard">Não foi possível carregar os dados. Tente novamente.</span>
            <button type="button" class="btn-link" id="tentar-dashboard">Tentar novamente</button>
        </div>

        <section aria-labelledby="titulo-filtros">
            <h2 id="titulo-filtros" class="titulo-secao">Filtros</h2>
            <form class="filtros" id="filtros-dashboard" method="get" action="dashboard.php">
                <div class="filtro">
                    <label class="label-text" for="filtro-materia">Matéria</label>
                    <select class="select" id="filtro-materia" name="materia">
                        <option value="0">Todas</option>
                        <?php foreach ($materias as $materia): ?>
                            <option value="<?= (int) $materia['id'] ?>"<?= $filtros['materia'] === (int) $materia['id'] ? ' selected' : '' ?>>
                                <?= e($materia['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filtro">
                    <label class="label-text" for="filtro-periodo">Período</label>
                    <select class="select" id="filtro-periodo" name="periodo">
                        <option value="7dias"<?= $filtros['periodo'] === '7dias' ? ' selected' : '' ?>>Últimos 7 dias</option>
                        <option value="mes"<?= $filtros['periodo'] === 'mes' ? ' selected' : '' ?>>Mês atual</option>
                        <option value="tudo"<?= $filtros['periodo'] === 'tudo' ? ' selected' : '' ?>>Todo o período</option>
                    </select>
                </div>

                <div class="filtro">
                    <label class="label-text" for="filtro-ordem">Ordem</label>
                    <select class="select" id="filtro-ordem" name="ordem">
                        <option value="recentes"<?= $filtros['ordem'] === 'recentes' ? ' selected' : '' ?>>Mais recentes</option>
                        <option value="antigas"<?= $filtros['ordem'] === 'antigas' ? ' selected' : '' ?>>Mais antigas</option>
                    </select>
                </div>

                <div class="filtro-acoes">
                    <button class="btn btn-secundario btn-filtro" type="submit">Aplicar</button>
                    <a class="link" id="limpar-filtros" href="dashboard.php">Limpar filtros</a>
                </div>
            </form>
        </section>

        <section class="estatisticas" aria-label="Estatísticas do período">
            <article class="card estatistica">
                <p class="estatistica-rotulo">Total de questões</p>
                <p class="estatistica-valor" data-stat="total"><?= (int) $estatisticas['total'] ?></p>
            </article>
            <article class="card estatistica estatistica-acertos">
                <p class="estatistica-rotulo">Acertos</p>
                <p class="estatistica-valor" data-stat="acertos"><?= (int) $estatisticas['acertos'] ?></p>
            </article>
            <article class="card estatistica estatistica-erros">
                <p class="estatistica-rotulo">Erros</p>
                <p class="estatistica-valor" data-stat="erros"><?= (int) $estatisticas['erros'] ?></p>
            </article>
            <article class="card estatistica estatistica-percentual">
                <p class="estatistica-rotulo">Percentual de acerto</p>
                <p class="estatistica-valor" data-stat="percentual"><?= (int) $estatisticas['percentual'] ?>%</p>
            </article>
        </section>

        <section class="bloco" aria-labelledby="titulo-por-materia">
            <div class="bloco-cabecalho">
                <h2 id="titulo-por-materia">Por matéria</h2>
                <span class="texto-apoio">Clique em uma matéria para filtrar</span>
            </div>

            <div id="lista-por-materia" class="lista-progresso">
                <?php foreach ($por_materia as $materia): ?>
                    <button
                        type="button"
                        class="progresso-materia"
                        data-materia-id="<?= (int) $materia['id'] ?>"
                        aria-label="Filtrar por <?= e($materia['nome']) ?>: <?= (int) $materia['acertos'] ?> de <?= (int) $materia['total'] ?> acertos, <?= (int) $materia['percentual'] ?>%"
                        title="Filtrar por <?= e($materia['nome']) ?>"
                    >
                        <span class="progresso-topo">
                            <span class="progresso-nome"><?= e($materia['nome']) ?></span>
                            <span class="progresso-contagem">
                                <?= (int) $materia['acertos'] ?>/<?= (int) $materia['total'] ?> · <?= (int) $materia['percentual'] ?>%
                            </span>
                        </span>
                        <progress
                            class="barra-progresso"
                            value="<?= (int) $materia['acertos'] ?>"
                            max="<?= max(1, (int) $materia['total']) ?>"
                            aria-label="<?= e($materia['nome']) ?>: <?= (int) $materia['percentual'] ?>% de acerto"
                        ><?= (int) $materia['percentual'] ?>%</progress>
                        <?php if ((int) $materia['total'] === 0): ?>
                            <span class="progresso-vazio">sem registros no período</span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <p class="texto-apoio" id="vazio-por-materia"<?= $por_materia !== [] ? ' hidden' : '' ?>>
                <?= $tem_materias ? 'Nenhum registro no período.' : 'Nenhuma matéria registrada ainda.' ?>
                <a href="materias.php"><?= $tem_materias ? 'Ver matérias' : 'Criar matéria' ?></a>.
            </p>
        </section>

        <section class="bloco" aria-labelledby="titulo-por-assunto">
            <div class="bloco-cabecalho">
                <h2 id="titulo-por-assunto">Por assunto</h2>
                <span class="texto-apoio">Abra uma matéria para ver os assuntos</span>
            </div>

            <div id="lista-por-assunto" class="lista-assuntos">
                <?php foreach ($por_assunto as $grupo): ?>
                    <details class="card detalhe-materia" data-materia-id="<?= (int) $grupo['materia_id'] ?>">
                        <summary>
                            <span class="detalhe-nome"><?= e($grupo['materia']) ?></span>
                            <span class="detalhe-resumo">
                                <?= count($grupo['assuntos']) ?> <?= count($grupo['assuntos']) === 1 ? 'assunto' : 'assuntos' ?>
                                · <?= (int) $grupo['acertos'] ?>/<?= (int) $grupo['total'] ?>
                            </span>
                        </summary>
                        <div class="detalhe-linhas">
                            <?php foreach ($grupo['assuntos'] as $assunto): ?>
                                <div class="detalhe-linha">
                                    <span><?= e($assunto['assunto']) ?></span>
                                    <span class="detalhe-numeros">
                                        <?= (int) $assunto['acertos'] ?>/<?= (int) $assunto['total'] ?> · <?= (int) $assunto['percentual'] ?>%
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

            <p class="texto-apoio" id="vazio-por-assunto"<?= $por_assunto !== [] ? ' hidden' : '' ?>>
                Nenhum assunto registrado no período selecionado.
            </p>
        </section>

        <section class="bloco" aria-labelledby="titulo-registros">
            <div class="bloco-cabecalho">
                <h2 id="titulo-registros">Registros</h2>
                <span class="texto-apoio" id="contagem-registros">
                    <?= $total_filtrado ?> <?= texto_plural($total_filtrado, 'questão', 'questões') ?>
                </span>
            </div>

            <div class="lista-cabecalho" id="cabecalho-registros" aria-hidden="true"<?= $registros === [] ? ' hidden' : '' ?>>
                <span>Matéria</span>
                <span>Assunto</span>
                <span>Resultado</span>
                <span>Data</span>
                <span>Ação</span>
            </div>

            <div id="lista-registros" class="lista-registros"<?= $registros === [] ? ' hidden' : '' ?>>
                <?php foreach ($registros as $registro): ?>
                    <article class="registro" data-id="<?= (int) $registro['id'] ?>">
                        <div class="registro-celula registro-materia">
                            <span class="rotulo-celula">Matéria</span>
                            <span><?= e($registro['materia']) ?></span>
                        </div>
                        <div class="registro-celula registro-assunto">
                            <span class="rotulo-celula">Assunto</span>
                            <span class="assunto-nome"><?= e($registro['assunto']) ?></span>
                        </div>
                        <div class="registro-celula registro-resultado">
                            <span class="rotulo-celula">Resultado</span>
                            <span class="selo <?= $registro['acertou'] ? 'selo-acerto' : 'selo-erro' ?>">
                                <?= $registro['acertou'] ? 'Acertou' : 'Errou' ?>
                            </span>
                        </div>
                        <div class="registro-celula registro-data">
                            <span class="rotulo-celula">Data</span>
                            <time datetime="<?= e($registro['data_iso']) ?>"><?= e($registro['data']) ?></time>
                        </div>
                        <div class="registro-celula registro-acao">
                            <button
                                type="button"
                                class="btn-link btn-perigo btn-excluir"
                                data-id="<?= (int) $registro['id'] ?>"
                                aria-label="Excluir a questão <?= e($registro['assunto']) ?> de <?= e($registro['materia']) ?>"
                            >Excluir</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div id="vazio-registros" class="estado-vazio"<?= $registros !== [] ? ' hidden' : '' ?>>
                <?php if ($total_geral === 0): ?>
                    <h3>Você ainda não registrou nenhuma questão.</h3>
                    <p>Comece registrando a primeira questão para acompanhar seus acertos e erros.</p>
                    <a class="btn btn-primary" href="<?= $tem_materias ? 'questao.php' : 'materias.php' ?>">
                        <?= $tem_materias ? 'Registrar questão' : 'Criar matéria' ?>
                    </a>
                <?php else: ?>
                    <h3>Nenhuma questão neste período.</h3>
                    <p>Ajuste os filtros para ver seus outros registros.</p>
                    <button type="button" class="btn btn-secundario" id="limpar-filtros-vazio">Limpar filtros</button>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
