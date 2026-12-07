<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario = usuario_atual();
$usuario_id = usuario_id();
$filtros = filtros_questoes($_GET);

$areas = listar_areas();
$estatisticas = estatisticas_gerais($usuario_id, $filtros);
$por_area = estatisticas_por_area($usuario_id, $filtros['periodo']);
$por_assunto = estatisticas_por_assunto($usuario_id, $filtros);
$registros = buscar_questoes($usuario_id, $filtros);

$total_geral = total_questoes_usuario($usuario_id);
$total_filtrado = count($registros);
$filtro_ativo = $filtros['area'] > 0 || $filtros['periodo'] !== 'tudo';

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
        data-filtro-ativo="<?= $filtro_ativo ? '1' : '0' ?>"
    >
        <div class="cabecalho-pagina">
            <div>
                <h1>Seu desempenho</h1>
                <p class="texto-apoio">Olá, <?= e($usuario['nome']) ?>. Acompanhe seus acertos e erros de perto.</p>
            </div>
            <a class="btn btn-primary" href="questao.php">Nova questão</a>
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
                    <label class="label-text" for="filtro-area">Área</label>
                    <select class="select" id="filtro-area" name="area">
                        <option value="0">Todas</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?= (int) $area['id'] ?>"<?= $filtros['area'] === (int) $area['id'] ? ' selected' : '' ?>>
                                <?= e($area['nome']) ?>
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

        <section class="bloco" aria-labelledby="titulo-por-area">
            <div class="bloco-cabecalho">
                <h2 id="titulo-por-area">Por área</h2>
                <span class="texto-apoio">Clique em uma área para filtrar</span>
            </div>

            <div id="lista-por-area" class="lista-progresso">
                <?php foreach ($por_area as $area): ?>
                    <button
                        type="button"
                        class="progresso-area"
                        data-area-id="<?= (int) $area['id'] ?>"
                        aria-label="Filtrar por <?= e($area['nome']) ?>: <?= (int) $area['acertos'] ?> de <?= (int) $area['total'] ?> acertos, <?= (int) $area['percentual'] ?>%"
                        title="Filtrar por <?= e($area['nome']) ?>"
                    >
                        <span class="progresso-topo">
                            <span class="progresso-nome"><?= e($area['nome']) ?></span>
                            <span class="progresso-contagem">
                                <?= (int) $area['acertos'] ?>/<?= (int) $area['total'] ?> · <?= (int) $area['percentual'] ?>%
                            </span>
                        </span>
                        <progress
                            class="barra-progresso"
                            value="<?= (int) $area['acertos'] ?>"
                            max="<?= max(1, (int) $area['total']) ?>"
                            aria-label="<?= e($area['nome']) ?>: <?= (int) $area['percentual'] ?>% de acerto"
                        ><?= (int) $area['percentual'] ?>%</progress>
                        <?php if ((int) $area['total'] === 0): ?>
                            <span class="progresso-vazio">sem registros no período</span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="bloco" aria-labelledby="titulo-por-assunto">
            <div class="bloco-cabecalho">
                <h2 id="titulo-por-assunto">Por assunto</h2>
                <span class="texto-apoio">Abra uma área para ver os assuntos</span>
            </div>

            <div id="lista-por-assunto" class="lista-assuntos">
                <?php foreach ($por_assunto as $grupo): ?>
                    <details class="card detalhe-area" data-area-id="<?= (int) $grupo['area_id'] ?>">
                        <summary>
                            <span class="detalhe-nome"><?= e($grupo['area']) ?></span>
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
                <span>Área</span>
                <span>Assunto</span>
                <span>Resultado</span>
                <span>Data</span>
                <span>Ações</span>
            </div>

            <div id="lista-registros" class="lista-registros"<?= $registros === [] ? ' hidden' : '' ?>>
                <?php foreach ($registros as $registro): ?>
                    <article class="registro" data-id="<?= (int) $registro['id'] ?>">
                        <div class="registro-celula registro-area">
                            <span class="rotulo-celula">Área</span>
                            <span><?= e($registro['area']) ?></span>
                            <?php if ($registro['edicao'] !== null): ?>
                                <span class="registro-edicao"><?= e($registro['edicao']) ?></span>
                            <?php endif; ?>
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
                            <a
                                class="btn-link"
                                href="questao.php?editar=<?= (int) $registro['id'] ?>"
                                aria-label="Editar a questão <?= e($registro['assunto']) ?> de <?= e($registro['area']) ?>"
                            >Editar</a>
                            <button
                                type="button"
                                class="btn-link btn-perigo btn-excluir"
                                data-id="<?= (int) $registro['id'] ?>"
                                aria-label="Excluir a questão <?= e($registro['assunto']) ?> de <?= e($registro['area']) ?>"
                            >Excluir</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div id="vazio-registros" class="estado-vazio"<?= $registros !== [] ? ' hidden' : '' ?>>
                <?php if ($total_geral === 0): ?>
                    <h3>Você ainda não registrou nenhuma questão.</h3>
                    <p>Comece registrando a primeira questão para acompanhar seus acertos e erros.</p>
                    <a class="btn btn-primary" href="questao.php">Registrar questão</a>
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
