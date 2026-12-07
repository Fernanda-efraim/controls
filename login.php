<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

if (usuario_logado()) {
    redirecionar('dashboard.php');
}

$erros = [];
$email = 'ana@teste.com';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(valor_post('email'));
    $senha = valor_post('senha');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        if ($email === '') {
            $erros['email'] = 'Informe seu email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros['email'] = 'Informe um email válido.';
        }

        if ($senha === '') {
            $erros['senha'] = 'Informe sua senha.';
        }

        if ($erros === []) {
            $usuario = buscar_usuario_por_email(conexao(), $email);

            if ($usuario === null || !password_verify($senha, $usuario['senha_hash'])) {
                $erros['geral'] = 'Email ou senha inválidos.';
            } else {
                entrar_usuario($usuario);
                redirecionar('dashboard.php');
            }
        }
    }
}

$titulo = 'Entrar';
$auth = true;
require __DIR__ . '/includes/head.php';
?>
<main id="conteudo" class="acesso">
    <div class="acesso-marca">
        <span class="marca-simbolo marca-simbolo-grande" aria-hidden="true">E</span>
        <p class="acesso-nome">EnemFlow</p>
        <p class="acesso-frase">Seu desempenho no ENEM, matéria por matéria.</p>
    </div>

    <section class="card cartao-acesso" aria-labelledby="titulo-login">
        <div class="card-body">
            <h1 id="titulo-login" class="titulo-acesso">Entrar</h1>
            <p class="texto-apoio">Acesse sua conta para registrar acertos e erros.</p>

            <?php renderizar_flash(); ?>

            <?php if (($_GET['conta'] ?? '') === 'excluida'): ?>
                <div class="alert alerta-sucesso" role="status">Conta excluída com sucesso.</div>
            <?php endif; ?>

            <?php if (isset($erros['geral'])): ?>
                <div class="alert alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
            <?php endif; ?>

            <button type="button" class="alerta-conta-demo" id="preencher-demo">
                <strong>Conta de demonstração</strong>
                <span>ana@teste.com · senha 123456</span>
                <span class="demo-acao">Clique para preencher</span>
            </button>

            <form method="post" action="login.php" data-validar="login" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="campo">
                    <label class="label-text" for="email">Email</label>
                    <input
                        class="input<?= isset($erros['email']) ? ' campo-invalido' : '' ?>"
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        autocomplete="username"
                        inputmode="email"
                        required
                        autofocus
                        aria-describedby="erro-email"
                        <?= isset($erros['email']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="erro-campo" id="erro-email" role="alert"<?= isset($erros['email']) ? '' : ' hidden' ?>><?= e($erros['email'] ?? '') ?></p>
                </div>

                <div class="campo">
                    <label class="label-text" for="senha">Senha</label>
                    <input
                        class="input<?= isset($erros['senha']) ? ' campo-invalido' : '' ?>"
                        type="password"
                        id="senha"
                        name="senha"
                        autocomplete="current-password"
                        required
                        aria-describedby="erro-senha"
                        <?= isset($erros['senha']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="erro-campo" id="erro-senha" role="alert"<?= isset($erros['senha']) ? '' : ' hidden' ?>><?= e($erros['senha'] ?? '') ?></p>
                </div>

                <button class="btn btn-primary btn-bloco" type="submit" data-texto-carregando="Entrando...">
                    Entrar
                </button>
            </form>

            <a class="link link-central" href="cadastro.php">Criar conta</a>
        </div>
    </section>

    <p class="acesso-rodape">Registre acertos e erros por matéria, sem complicação.</p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
