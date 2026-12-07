<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$areas = areas_com_resumo($usuario_id);

$titulo = 'Áreas do ENEM';
$pagina = 'materias';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <h1>Áreas do ENEM</h1>
            <p class="texto-apoio">As quatro áreas são fixas. O assunto é livre dentro de cada uma delas.</p>
        </div>
        <a class="btn btn-primary" href="questao.php">Nova questão</a>
    </div>

    <?php renderizar_flash(); ?>

    <div class="grade-areas">
        <?php foreach ($areas as $area): ?>
            <article class="card area-card">
                <div class="area-card-topo">
                    <div>
                        <h2><?= e($area['nome']) ?></h2>
                        <p class="texto-apoio"><?= e($area['descricao']) ?></p>
                    </div>
                    <span class="selo selo-neutro"><?= (int) $area['total'] ?> <?= texto_plural((int) $area['total'], 'questão', 'questões') ?></span>
                </div>

                <div class="area-numeros">
                    <div>
                        <strong><?= (int) $area['acertos'] ?></strong>
                        <span>acertos</span>
                    </div>
                    <div>
                        <strong><?= (int) $area['erros'] ?></strong>
                        <span>erros</span>
                    </div>
                    <div>
                        <strong><?= (int) $area['percentual'] ?>%</strong>
                        <span>aproveitamento</span>
                    </div>
                </div>

                <progress
                    class="barra-progresso"
                    value="<?= (int) $area['acertos'] ?>"
                    max="<?= max(1, (int) $area['total']) ?>"
                    aria-label="<?= e($area['nome']) ?>: <?= (int) $area['percentual'] ?>% de acerto"
                ><?= (int) $area['percentual'] ?>%</progress>

                <div class="area-acoes">
                    <a class="btn btn-secundario" href="dashboard.php?area=<?= (int) $area['id'] ?>">Ver no dashboard</a>
                    <a class="link" href="questao.php?area=<?= (int) $area['id'] ?>">Registrar questão</a>
                </div>

                <details class="area-conteudos">
                    <summary>Conteúdos registrados (<?= count($area['conteudos']) ?>)</summary>

                    <?php if ($area['conteudos'] === []): ?>
                        <p class="texto-apoio area-conteudos-vazio">Nenhuma questão registrada nesta área ainda.</p>
                    <?php else: ?>
                        <div class="area-conteudos-lista">
                            <?php foreach ($area['conteudos'] as $conteudo): ?>
                                <div class="area-conteudo-linha">
                                    <span class="area-conteudo-assunto"><?= e($conteudo['assunto']) ?></span>
                                    <span class="selo <?= $conteudo['acertou'] ? 'selo-acerto' : 'selo-erro' ?>">
                                        <?= $conteudo['acertou'] ? 'Acertou' : 'Errou' ?>
                                    </span>
                                    <time datetime="<?= e($conteudo['data']) ?>"><?= e($conteudo['data']) ?></time>
                                    <a class="btn-link" href="questao.php?editar=<?= (int) $conteudo['id'] ?>">Editar</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </details>
            </article>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
