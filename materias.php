<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_login();

$usuario_id = usuario_id();
$erros = [];
$nome_valor = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $acao = valor_post('acao');

        if ($acao === 'criar') {
            $nome_valor = valor_post('nome');
            $tamanho = mb_strlen($nome_valor, 'UTF-8');

            if ($nome_valor === '') {
                $erros['nome'] = 'Informe o nome da matéria.';
            } elseif ($tamanho < 2 || $tamanho > 50) {
                $erros['nome'] = 'O nome deve ter entre 2 e 50 caracteres.';
            } else {
                $consulta = conexao()->prepare(
                    'SELECT 1 FROM materias WHERE usuario_id = :usuario_id AND nome = :nome LIMIT 1'
                );
                $consulta->execute([
                    ':usuario_id' => $usuario_id,
                    ':nome' => $nome_valor,
                ]);

                if ($consulta->fetchColumn() !== false) {
                    $erros['nome'] = 'Você já tem uma matéria com esse nome.';
                }
            }

            if ($erros === []) {
                try {
                    $consulta = conexao()->prepare(
                        'INSERT INTO materias (usuario_id, nome) VALUES (:usuario_id, :nome)'
                    );
                    $consulta->execute([
                        ':usuario_id' => $usuario_id,
                        ':nome' => $nome_valor,
                    ]);

                    definir_flash('sucesso', 'Matéria criada.');
                    redirecionar('materias.php');
                } catch (PDOException $excecao) {
                    error_log('EnemFlow: falha ao criar matéria: ' . $excecao->getMessage());

                    if ($excecao->getCode() === '23000') {
                        $erros['nome'] = 'Você já tem uma matéria com esse nome.';
                    } else {
                        $erros['geral'] = 'Não foi possível salvar a matéria. Tente novamente.';
                    }
                }
            }
        } elseif ($acao === 'excluir') {
            $materia_id = filter_var($_POST['materia_id'] ?? 0, FILTER_VALIDATE_INT);

            if ($materia_id === false || $materia_id <= 0) {
                $erros['geral'] = 'Matéria não encontrada.';
            } else {
                $quantidade = contar_questoes_materia($usuario_id, $materia_id);

                if (excluir_materia($usuario_id, $materia_id)) {
                    if ($quantidade === 0) {
                        $mensagem = 'Matéria excluída. Nenhuma questão estava vinculada.';
                    } elseif ($quantidade === 1) {
                        $mensagem = 'Matéria e 1 questão excluídas.';
                    } else {
                        $mensagem = 'Matéria e ' . $quantidade . ' questões excluídas.';
                    }

                    definir_flash('sucesso', $mensagem);
                } else {
                    definir_flash('erro', 'Não foi possível excluir a matéria. Tente novamente.');
                }

                redirecionar('materias.php');
            }
        }
    }
}

$materias = materias_com_resumo($usuario_id);
$quantidade_materias = count($materias);
$quantidade_conteudos = array_sum(array_column($materias, 'total'));

$titulo = 'Matérias';
$pagina = 'materias';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao secao-estreita">
    <div class="cabecalho-pagina">
        <div>
            <h1>Matérias</h1>
            <p class="texto-apoio">Crie as matérias do ENEM e veja os conteúdos registrados em cada uma.</p>
        </div>
        <a class="link" href="dashboard.php">Voltar ao dashboard</a>
    </div>

    <?php renderizar_flash(); ?>

    <?php if (isset($erros['geral'])): ?>
        <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
    <?php endif; ?>

    <section class="card painel-formulario" aria-labelledby="titulo-nova-materia">
        <h2 id="titulo-nova-materia">Nova matéria</h2>
        <form method="post" action="materias.php" data-validar="materia" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="criar">

            <div class="campo">
                <label class="label-text" for="nome">Nome da matéria</label>
                <div class="linha-formulario">
                    <div class="campo-com-contador">
                        <input
                            class="input<?= isset($erros['nome']) ? ' campo-invalido' : '' ?>"
                            type="text"
                            id="nome"
                            name="nome"
                            value="<?= e($nome_valor) ?>"
                            maxlength="50"
                            placeholder="Ex.: Matemática"
                            required
                            autofocus
                            aria-describedby="erro-nome"
                            <?= isset($erros['nome']) ? 'aria-invalid="true"' : '' ?>
                        >
                        <p class="contador-caracteres" id="contador-nome" aria-hidden="true">0/50</p>
                    </div>
                    <button class="btn btn-primary" type="submit" data-texto-carregando="Criando...">
                        Criar matéria
                    </button>
                </div>
                <p class="erro-campo" id="erro-nome" role="alert"<?= isset($erros['nome']) ? '' : ' hidden' ?>><?= e($erros['nome'] ?? '') ?></p>
            </div>
        </form>
    </section>

    <section class="bloco" aria-labelledby="titulo-materias-registradas">
        <div class="bloco-cabecalho">
            <h2 id="titulo-materias-registradas">Matérias registradas</h2>
            <span class="texto-apoio">
                <?= $quantidade_materias ?> <?= texto_plural($quantidade_materias, 'matéria', 'matérias') ?>
                · <?= $quantidade_conteudos ?> <?= texto_plural($quantidade_conteudos, 'conteúdo', 'conteúdos') ?>
            </span>
        </div>

        <?php if ($materias === []): ?>
            <div class="estado-vazio">
                <h3>Nenhuma matéria registrada.</h3>
                <p>Crie a primeira matéria para começar a registrar conteúdos.</p>
            </div>
        <?php else: ?>
            <div class="tabela-envoltorio">
                <table class="tabela-materias">
                    <caption class="visualmente-oculto">Matérias registradas e conteúdos</caption>
                    <thead>
                        <tr>
                            <th scope="col">Matéria</th>
                            <th scope="col">Conteúdos registrados</th>
                            <th scope="col" class="numero">Acertos</th>
                            <th scope="col" class="numero">Erros</th>
                            <th scope="col" class="numero">% acerto</th>
                            <th scope="col">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materias as $materia): ?>
                            <?php
                            $materia_id = (int) $materia['id'];
                            $conteudos_id = 'conteudos-' . $materia_id;
                            $conteudos_mobile_id = 'conteudos-m-' . $materia_id;
                            $mensagem_confirmacao = mensagem_confirmacao_materia($materia['nome'], (int) $materia['total']);
                            ?>
                            <tr>
                                <th scope="row"><?= e($materia['nome']) ?></th>
                                <td>
                                    <?php if ($materia['previa'] !== []): ?>
                                        <span class="previa-assuntos">
                                            <?= e(implode(', ', $materia['previa'])) ?><?= $materia['total'] > 3 ? '…' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="contagem-conteudos">
                                        <?= (int) $materia['total'] ?> <?= texto_plural((int) $materia['total'], 'conteúdo', 'conteúdos') ?>
                                    </span>
                                </td>
                                <td class="numero"><?= (int) $materia['acertos'] ?></td>
                                <td class="numero"><?= (int) $materia['erros'] ?></td>
                                <td class="numero">
                                    <span class="selo selo-azul"><?= (int) $materia['percentual'] ?>%</span>
                                </td>
                                <td>
                                    <div class="acoes-tabela">
                                        <button
                                            type="button"
                                            class="btn-link btn-conteudos"
                                            data-materia="<?= $materia_id ?>"
                                            aria-expanded="false"
                                            aria-controls="<?= e($conteudos_id) ?> <?= e($conteudos_mobile_id) ?>"
                                        >Ver conteúdos</button>

                                        <form method="post" action="materias.php" class="form-excluir" data-confirm="<?= e($mensagem_confirmacao) ?>">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="acao" value="excluir">
                                            <input type="hidden" name="materia_id" value="<?= $materia_id ?>">
                                            <button type="submit" class="btn-link btn-perigo">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="linha-conteudos" id="<?= e($conteudos_id) ?>" data-materia="<?= $materia_id ?>" hidden>
                                <td colspan="6">
                                    <?php if ($materia['conteudos'] === []): ?>
                                        <p class="texto-apoio">Nenhum conteúdo registrado nesta matéria.</p>
                                    <?php else: ?>
                                        <table class="tabela-conteudos">
                                            <caption class="visualmente-oculto">Conteúdos de <?= e($materia['nome']) ?></caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Assunto</th>
                                                    <th scope="col">Resultado</th>
                                                    <th scope="col">Data</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($materia['conteudos'] as $conteudo): ?>
                                                    <tr>
                                                        <td><?= e($conteudo['assunto']) ?></td>
                                                        <td>
                                                            <span class="selo <?= $conteudo['acertou'] ? 'selo-acerto' : 'selo-erro' ?>">
                                                                <?= $conteudo['acertou'] ? 'Acertou' : 'Errou' ?>
                                                            </span>
                                                        </td>
                                                        <td><?= e($conteudo['data']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="lista-materias-mobile">
                <?php foreach ($materias as $materia): ?>
                    <?php
                    $materia_id = (int) $materia['id'];
                    $conteudos_id = 'conteudos-' . $materia_id;
                    $conteudos_mobile_id = 'conteudos-m-' . $materia_id;
                    $mensagem_confirmacao = mensagem_confirmacao_materia($materia['nome'], (int) $materia['total']);
                    ?>
                    <article class="cartao-materia">
                        <div class="cartao-materia-topo">
                            <h3><?= e($materia['nome']) ?></h3>
                            <span class="selo selo-azul"><?= (int) $materia['percentual'] ?>%</span>
                        </div>

                        <?php if ($materia['previa'] !== []): ?>
                            <p class="previa-assuntos">
                                <?= e(implode(', ', $materia['previa'])) ?><?= $materia['total'] > 3 ? '…' : '' ?>
                            </p>
                        <?php endif; ?>

                        <p class="cartao-resumo">
                            <?= (int) $materia['total'] ?> <?= texto_plural((int) $materia['total'], 'conteúdo', 'conteúdos') ?>
                            · <?= (int) $materia['acertos'] ?> <?= texto_plural((int) $materia['acertos'], 'acerto', 'acertos') ?>
                            · <?= (int) $materia['erros'] ?> <?= texto_plural((int) $materia['erros'], 'erro', 'erros') ?>
                        </p>

                        <div class="cartao-acoes">
                            <button
                                type="button"
                                class="btn-link btn-conteudos"
                                data-materia="<?= $materia_id ?>"
                                aria-expanded="false"
                                aria-controls="<?= e($conteudos_id) ?> <?= e($conteudos_mobile_id) ?>"
                            >Ver conteúdos</button>

                            <form method="post" action="materias.php" class="form-excluir" data-confirm="<?= e($mensagem_confirmacao) ?>">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="materia_id" value="<?= $materia_id ?>">
                                <button type="submit" class="btn-link btn-perigo">Excluir</button>
                            </form>
                        </div>

                        <div class="conteudos-mobile" id="<?= e($conteudos_mobile_id) ?>" data-materia="<?= $materia_id ?>" hidden>
                            <?php if ($materia['conteudos'] === []): ?>
                                <p class="texto-apoio">Nenhum conteúdo registrado nesta matéria.</p>
                            <?php else: ?>
                                <ul class="lista-conteudos-mobile">
                                    <?php foreach ($materia['conteudos'] as $conteudo): ?>
                                        <li>
                                            <span class="conteudo-assunto"><?= e($conteudo['assunto']) ?></span>
                                            <span class="selo <?= $conteudo['acertou'] ? 'selo-acerto' : 'selo-erro' ?>">
                                                <?= $conteudo['acertou'] ? 'Acertou' : 'Errou' ?>
                                            </span>
                                            <span class="conteudo-data"><?= e($conteudo['data']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
