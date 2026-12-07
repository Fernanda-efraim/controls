<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

require_admin();

$usuarios = listar_usuarios();
$total_usuarios = count($usuarios);
$total_admins = 0;
$total_questoes = 0;
$total_redacoes = 0;

foreach ($usuarios as $usuario) {
    if ($usuario['perfil'] === 'admin') {
        $total_admins++;
    }

    $total_questoes += $usuario['total_questoes'];
    $total_redacoes += $usuario['total_redacoes'];
}

$titulo = 'Usuários';
$pagina = 'usuarios';
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="container secao">
    <div class="cabecalho-pagina">
        <div>
            <h1>Usuários cadastrados</h1>
            <p class="texto-apoio">Contas registradas no EnemFlow, com data de cadastro e totais de planos, questões e redações.</p>
        </div>
        <p class="data-hoje">Atualizado em <?= e(date('d/m/Y')) ?></p>
    </div>

    <section class="estatisticas" aria-label="Resumo dos cadastros">
        <article class="card estatistica">
            <p class="estatistica-rotulo">Usuários</p>
            <p class="estatistica-valor"><?= $total_usuarios ?></p>
        </article>
        <article class="card estatistica">
            <p class="estatistica-rotulo">Administradores</p>
            <p class="estatistica-valor"><?= $total_admins ?></p>
        </article>
        <article class="card estatistica">
            <p class="estatistica-rotulo">Questões</p>
            <p class="estatistica-valor"><?= $total_questoes ?></p>
        </article>
        <article class="card estatistica">
            <p class="estatistica-rotulo">Redações</p>
            <p class="estatistica-valor"><?= $total_redacoes ?></p>
        </article>
    </section>

    <section class="bloco" aria-labelledby="titulo-lista-usuarios">
        <div class="bloco-cabecalho">
            <h2 id="titulo-lista-usuarios">Cadastros</h2>
            <span class="texto-apoio">
                <?= $total_usuarios ?> <?= texto_plural($total_usuarios, 'usuário', 'usuários') ?>
            </span>
        </div>

        <?php if ($usuarios === []): ?>
            <div class="estado-vazio">
                <h3>Nenhum usuário cadastrado.</h3>
                <p>As novas contas aparecerão aqui.</p>
            </div>
        <?php else: ?>
            <div class="tabela-envoltorio">
                <table class="tabela-materias tabela-usuarios">
                    <caption class="visualmente-oculto">Usuários cadastrados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nome</th>
                            <th scope="col">Email</th>
                            <th scope="col">Perfil</th>
                            <th scope="col" class="numero">Planos</th>
                            <th scope="col" class="numero">Questões</th>
                            <th scope="col" class="numero">Redações</th>
                            <th scope="col">Cadastro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <th scope="row"><?= e($usuario['nome']) ?></th>
                                <td class="email-usuario"><?= e($usuario['email']) ?></td>
                                <td>
                                    <span class="selo <?= $usuario['perfil'] === 'admin' ? 'selo-azul' : 'selo-neutro' ?>">
                                        <?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Aluno' ?>
                                    </span>
                                </td>
                                <td class="numero"><?= $usuario['total_planos'] ?></td>
                                <td class="numero"><?= $usuario['total_questoes'] ?></td>
                                <td class="numero"><?= $usuario['total_redacoes'] ?></td>
                                <td><?= e($usuario['cadastro']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="lista-materias-mobile">
                <?php foreach ($usuarios as $usuario): ?>
                    <article class="cartao-materia cartao-usuario">
                        <div class="cartao-materia-topo">
                            <h3><?= e($usuario['nome']) ?></h3>
                            <span class="selo <?= $usuario['perfil'] === 'admin' ? 'selo-azul' : 'selo-neutro' ?>">
                                <?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Aluno' ?>
                            </span>
                        </div>
                        <p class="email-usuario"><?= e($usuario['email']) ?></p>
                        <p class="cartao-resumo">
                            <?= $usuario['total_planos'] ?> <?= texto_plural($usuario['total_planos'], 'plano', 'planos') ?>
                            · <?= $usuario['total_questoes'] ?> <?= texto_plural($usuario['total_questoes'], 'questão', 'questões') ?>
                            · <?= $usuario['total_redacoes'] ?> <?= texto_plural($usuario['total_redacoes'], 'redação', 'redações') ?>
                        </p>
                        <p class="texto-apoio">Cadastro em <?= e($usuario['cadastro']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
